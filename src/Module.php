<?php
namespace TLDers\Links;

use TLDers\Core\Features;
use TLDers\Core\Module as Base;
use TLDers\Core\Plugin;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class Module extends Base {

	public const CPT       = 'tlders_link';
	public const QUERY_VAR = 'tlders_go';

	public function slug(): string {
		return 'links';
	}

	public function name(): string {
		return 'TLDers Affiliate Link Manager';
	}

	public function version(): string {
		return '0.2.1';
	}

	public function description(): string {
		return __( 'Cloaked affiliate links with click tracking.', 'tlders-affiliate-links' );
	}

	public function shortcodes(): array {
		return array( 'tlders_link' );
	}

	protected function menu_title(): string {
		return __( 'Link Settings', 'tlders-affiliate-links' );
	}

	public function free_features(): array {
		return array(
			__( 'Cloaked /go/ links with 301, 302 or 307 redirects', 'tlders-affiliate-links' ),
			__( 'nofollow, sponsored and new-tab defaults per link', 'tlders-affiliate-links' ),
			__( 'Click tracking with bot filtering, top links report', 'tlders-affiliate-links' ),
			__( 'Shortcode and tracked links for every TLDers plugin', 'tlders-affiliate-links' ),
		);
	}

	public function pro_features(): array {
		return array(
			'links.geo'     => array( 'label' => __( 'Geo-targeted redirects', 'tlders-affiliate-links' ), 'description' => __( 'Send visitors from chosen countries to a different destination, such as a local store or program.', 'tlders-affiliate-links' ) ),
			'links.split'   => array( 'label' => __( 'A/B split testing', 'tlders-affiliate-links' ), 'description' => __( 'Rotate several destination URLs on one link, with weights, and compare their clicks.', 'tlders-affiliate-links' ) ),
			'links.reports' => array( 'label' => __( 'Click reports and CSV export', 'tlders-affiliate-links' ), 'description' => __( 'Clicks per day, top links, top referring sites and A/B results for 7 to 365 days, with CSV export.', 'tlders-affiliate-links' ) ),
		);
	}

	public function settings_fields(): array {
		return array(
			'prefix'         => array( 'type' => 'text', 'label' => __( 'Link prefix', 'tlders-affiliate-links' ), 'default' => 'go', 'description' => __( 'Links look like /go/bluehost. Changing this breaks links already shared.', 'tlders-affiliate-links' ) ),
			'redirect'       => array( 'type' => 'select', 'label' => __( 'Default redirect', 'tlders-affiliate-links' ), 'default' => '307', 'options' => array( '301' => '301 Permanent', '302' => '302 Found', '307' => '307 Temporary (recommended)' ) ),
			'nofollow'       => array( 'type' => 'checkbox', 'label' => 'rel="nofollow"', 'default' => true, 'description' => __( 'Add by default to new links.', 'tlders-affiliate-links' ) ),
			'sponsored'      => array( 'type' => 'checkbox', 'label' => 'rel="sponsored"', 'default' => true, 'description' => __( 'Add by default to new links (Google recommends this for paid links).', 'tlders-affiliate-links' ) ),
			'newtab'         => array( 'type' => 'checkbox', 'label' => __( 'Open in new tab', 'tlders-affiliate-links' ), 'default' => true ),
			'skip_bots'      => array( 'type' => 'checkbox', 'label' => __( 'Ignore bots', 'tlders-affiliate-links' ), 'default' => true, 'description' => __( 'Do not count clicks from crawlers and link previewers.', 'tlders-affiliate-links' ) ),
			'retention_days' => array( 'type' => 'number', 'label' => __( 'Keep click log (days)', 'tlders-affiliate-links' ), 'default' => 365, 'min' => 7 ),
		);
	}

	protected function after_sanitize( array $clean ): array {
		$clean['prefix'] = sanitize_title( $clean['prefix'] ) ?: 'go';
		if ( $clean['prefix'] !== $this->setting( 'prefix' ) ) {
			update_option( 'tlders_links_flush', 1 );
		}
		return $clean;
	}

	protected function hooks(): void {
		add_filter( 'query_vars', static fn( $vars ) => array_merge( $vars, array( self::QUERY_VAR ) ) );
		add_action( 'template_redirect', array( $this, 'maybe_redirect' ), 1 );
		add_action( 'add_meta_boxes_' . self::CPT, array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . self::CPT, array( $this, 'save_meta' ), 10, 2 );
		add_filter( 'manage_' . self::CPT . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_filter( 'manage_edit-' . self::CPT . '_sortable_columns', static fn( $c ) => $c + array( 'clicks' => 'clicks' ) );
		add_action( 'pre_get_posts', array( $this, 'sort_by_clicks' ) );
		add_action( 'admin_init', array( Clicks::class, 'maybe_upgrade' ) );
		add_action( 'tlders_links_purge', fn() => Clicks::purge_older_than( (int) $this->setting( 'retention_days' ) ) );
	}

	public function init(): void {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'          => __( 'Affiliate Links', 'tlders-affiliate-links' ),
					'singular_name' => __( 'Affiliate Link', 'tlders-affiliate-links' ),
					'add_new_item'  => __( 'Add Affiliate Link', 'tlders-affiliate-links' ),
					'edit_item'     => __( 'Edit Affiliate Link', 'tlders-affiliate-links' ),
					'menu_name'     => __( 'Affiliate Links', 'tlders-affiliate-links' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => Plugin::MENU_SLUG,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'rewrite'         => false,
			)
		);

		add_rewrite_rule( '^' . preg_quote( $this->prefix(), '/' ) . '/([^/]+)/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top' );
		if ( get_option( 'tlders_links_flush' ) ) {
			flush_rewrite_rules( false );
			delete_option( 'tlders_links_flush' );
		}

		if ( ! wp_next_scheduled( 'tlders_links_purge' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'tlders_links_purge' );
		}

		add_shortcode( 'tlders_link', array( $this, 'shortcode' ) );
	}

	public function prefix(): string {
		return (string) ( $this->setting( 'prefix' ) ?: 'go' );
	}

	/** Public helper: the cloaked URL for a link post. */
	public function short_url( WP_Post $post ): string {
		return home_url( user_trailingslashit( $this->prefix() . '/' . $post->post_name ) );
	}

	/* ------------------------------------------------------------- Redirect */

	public function maybe_redirect(): void {
		$slug = get_query_var( self::QUERY_VAR );
		if ( ! $slug ) {
			return;
		}
		$post = get_page_by_path( sanitize_title( $slug ), OBJECT, self::CPT );
		$url  = $post && 'publish' === $post->post_status ? (string) get_post_meta( $post->ID, '_tlders_url', true ) : '';

		if ( ! $url ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			return;
		}

		$ua      = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$counted = ! ( $this->setting( 'skip_bots' ) && self::is_bot( $ua ) ) && ! ( is_user_logged_in() && current_user_can( 'edit_posts' ) );
		if ( $counted ) {
			Clicks::record( $post->ID );
		}

		$status = (int) ( get_post_meta( $post->ID, '_tlders_redirect', true ) ?: $this->setting( 'redirect' ) );
		/**
		 * Change where a link sends this visitor (TLDers Pro uses it for geo-targeting and A/B splits).
		 *
		 * @param string  $url     Destination.
		 * @param WP_Post $post    Link.
		 * @param bool    $counted Whether this click was counted (not a bot, not an editor).
		 */
		$url = (string) apply_filters( 'tlders_link_destination', $url, $post, $counted );
		if ( ! in_array( strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ), array( 'http', 'https' ), true ) ) {
			$url = (string) get_post_meta( $post->ID, '_tlders_url', true ); // A filter can never turn a link into javascript: or data:.
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		wp_redirect( $url, in_array( $status, array( 301, 302, 307 ), true ) ? $status : 307, 'TLDers' ); // phpcs:ignore WordPress.Security.SafeRedirect -- external by design.
		exit;
	}

	public static function is_bot( string $ua ): bool {
		return '' === $ua || (bool) preg_match( '/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|curl|wget|python|headless|lighthouse/i', $ua );
	}

	/* ------------------------------------------------------------- Admin UI */

	public function add_meta_box(): void {
		add_meta_box( 'tlders_link', __( 'Link details', 'tlders-affiliate-links' ), array( $this, 'render_meta_box' ), self::CPT, 'normal', 'high' );
	}

	public function render_meta_box( WP_Post $post ): void {
		$is_new = 'auto-draft' === $post->post_status;
		$meta   = static fn( $k ) => get_post_meta( $post->ID, $k, true );
		$flag   = fn( $k, $setting ) => $is_new ? (bool) $this->setting( $setting ) : (bool) $meta( $k );

		wp_nonce_field( 'tlders_link_save', 'tlders_link_nonce' );
		?>
		<table class="form-table" role="presentation">
			<tr><th><label for="tlders_url"><?php esc_html_e( 'Destination URL', 'tlders-affiliate-links' ); ?></label></th>
				<td><input type="url" id="tlders_url" name="tlders_url" class="large-text" required value="<?php echo esc_attr( $meta( '_tlders_url' ) ); ?>" placeholder="https://partner.example.com/?ref=you"></td></tr>
			<tr><th><label for="tlders_slug"><?php esc_html_e( 'Short slug', 'tlders-affiliate-links' ); ?></label></th>
				<td><code><?php echo esc_html( home_url( '/' . $this->prefix() . '/' ) ); ?></code><input type="text" id="tlders_slug" name="tlders_slug" value="<?php echo esc_attr( $is_new ? '' : $post->post_name ); ?>" placeholder="<?php esc_attr_e( 'auto from title', 'tlders-affiliate-links' ); ?>">
				<?php if ( ! $is_new && 'publish' === $post->post_status ) : ?>
					<p><input type="text" readonly class="large-text code" value="<?php echo esc_attr( $this->short_url( $post ) ); ?>" onclick="this.select()"></p>
				<?php endif; ?></td></tr>
			<tr><th><label for="tlders_redirect"><?php esc_html_e( 'Redirect type', 'tlders-affiliate-links' ); ?></label></th>
				<td><select id="tlders_redirect" name="tlders_redirect">
					<option value=""><?php esc_html_e( 'Default', 'tlders-affiliate-links' ); ?></option>
					<?php foreach ( array( '301', '302', '307' ) as $code ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $meta( '_tlders_redirect' ), $code ); ?>><?php echo esc_html( $code ); ?></option>
					<?php endforeach; ?>
				</select></td></tr>
			<tr><th><?php esc_html_e( 'Link attributes', 'tlders-affiliate-links' ); ?></th>
				<td>
					<label><input type="checkbox" name="tlders_nofollow" value="1" <?php checked( $flag( '_tlders_nofollow', 'nofollow' ) ); ?>> nofollow</label>&nbsp;&nbsp;
					<label><input type="checkbox" name="tlders_sponsored" value="1" <?php checked( $flag( '_tlders_sponsored', 'sponsored' ) ); ?>> sponsored</label>&nbsp;&nbsp;
					<label><input type="checkbox" name="tlders_newtab" value="1" <?php checked( $flag( '_tlders_newtab', 'newtab' ) ); ?>> <?php esc_html_e( 'new tab', 'tlders-affiliate-links' ); ?></label>
				</td></tr>
			<?php if ( ! $is_new ) : ?>
			<tr><th><?php esc_html_e( 'Shortcode', 'tlders-affiliate-links' ); ?></th>
				<td><code>[tlders_link slug="<?php echo esc_html( $post->post_name ); ?>"]<?php echo esc_html( $post->post_title ); ?>[/tlders_link]</code></td></tr>
			<?php endif; ?>
			<?php
			/** Extra rows for the link editor (TLDers Pro adds geo-targeting and A/B rows here). */
			do_action( 'tlders_link_meta_box_rows', $post );
			?>
		</table>
		<?php
		if ( ! Features::can_use( 'links.geo' ) && ! Features::can_use( 'links.split' ) ) {
			echo '<p class="description">' . Features::badge() . ' ' . esc_html__( 'Geo-targeted redirects and A/B split testing are available with TLDers Pro.', 'tlders-affiliate-links' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=tlders-free-vs-pro' ) ) . '">' . esc_html__( 'View Pro features', 'tlders-affiliate-links' ) . '</a></p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- badge() is static markup.
		}
	}

	public function save_meta( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST['tlders_link_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tlders_link_nonce'] ), 'tlders_link_save' ) ) {
			return;
		}
		if ( wp_is_post_autosave( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$url = esc_url_raw( wp_unslash( $_POST['tlders_url'] ?? '' ), array( 'http', 'https' ) );
		update_post_meta( $post_id, '_tlders_url', $url );
		$redirect = sanitize_text_field( wp_unslash( $_POST['tlders_redirect'] ?? '' ) );
		update_post_meta( $post_id, '_tlders_redirect', in_array( $redirect, array( '301', '302', '307' ), true ) ? $redirect : '' );
		foreach ( array( 'nofollow', 'sponsored', 'newtab' ) as $f ) {
			update_post_meta( $post_id, '_tlders_' . $f, empty( $_POST[ 'tlders_' . $f ] ) ? 0 : 1 );
		}

		$slug = sanitize_title( wp_unslash( $_POST['tlders_slug'] ?? '' ) );
		if ( $slug && $slug !== $post->post_name ) {
			remove_action( 'save_post_' . self::CPT, array( $this, 'save_meta' ), 10 );
			wp_update_post( array( 'ID' => $post_id, 'post_name' => wp_unique_post_slug( $slug, $post_id, $post->post_status, self::CPT, 0 ) ) );
			add_action( 'save_post_' . self::CPT, array( $this, 'save_meta' ), 10, 2 );
		}

		/** After a link's fields are saved (nonce and capability already checked). */
		do_action( 'tlders_link_saved', $post_id );
	}

	public function columns( array $cols ): array {
		return array(
			'cb'          => $cols['cb'],
			'title'       => $cols['title'],
			'short_url'   => __( 'Short link', 'tlders-affiliate-links' ),
			'destination' => __( 'Destination', 'tlders-affiliate-links' ),
			'clicks'      => __( 'Clicks', 'tlders-affiliate-links' ),
			'date'        => $cols['date'],
		);
	}

	public function column( string $col, int $post_id ): void {
		$post = get_post( $post_id );
		switch ( $col ) {
			case 'short_url':
				echo '<code>' . esc_html( '/' . $this->prefix() . '/' . $post->post_name ) . '</code>';
				break;
			case 'destination':
				$url = (string) get_post_meta( $post_id, '_tlders_url', true );
				echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( (string) wp_parse_url( $url, PHP_URL_HOST ) ) . '</a>';
				break;
			case 'clicks':
				echo (int) get_post_meta( $post_id, '_tlders_clicks', true );
				break;
		}
	}

	public function sort_by_clicks( \WP_Query $q ): void {
		if ( is_admin() && $q->is_main_query() && self::CPT === $q->get( 'post_type' ) && 'clicks' === $q->get( 'orderby' ) ) {
			$q->set( 'meta_key', '_tlders_clicks' );
			$q->set( 'orderby', 'meta_value_num' );
		}
	}

	protected function render_settings_extra(): void {
		if ( Features::can_use( 'links.reports' ) ) {
			echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=tlders-link-reports' ) ) . '">' . esc_html__( 'Open click reports', 'tlders-affiliate-links' ) . '</a></p>';
		}
		echo '<h2>' . esc_html__( 'Top links — last 30 days', 'tlders-affiliate-links' ) . '</h2>';
		$rows = Clicks::top( 30 );
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No clicks recorded yet.', 'tlders-affiliate-links' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Link', 'tlders-affiliate-links' ) . '</th><th>' . esc_html__( 'Clicks', 'tlders-affiliate-links' ) . '</th><th>' . esc_html__( 'Unique visitors / day', 'tlders-affiliate-links' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$post = get_post( (int) $row->link_id );
			if ( ! $post ) {
				continue;
			}
			printf( '<tr><td><a href="%s">%s</a></td><td>%d</td><td>%d</td></tr>', esc_url( get_edit_post_link( $post ) ), esc_html( $post->post_title ), (int) $row->clicks, (int) $row->uniques );
		}
		echo '</tbody></table>';
		if ( ! Features::can_use( 'links.reports' ) ) {
			echo Features::locked( 'links.reports' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in locked().
		}
	}

	/* ------------------------------------------------------------ Shortcode */

	public function shortcode( $atts, ?string $content = null ): string {
		$atts = shortcode_atts( array( 'slug' => '', 'id' => 0, 'class' => '' ), $atts, 'tlders_link' );
		$post = $atts['id'] ? get_post( (int) $atts['id'] ) : get_page_by_path( sanitize_title( $atts['slug'] ), OBJECT, self::CPT );

		if ( ! $post || self::CPT !== $post->post_type || 'publish' !== $post->post_status ) {
			return $content ? do_shortcode( $content ) : '';
		}

		$rel = array();
		if ( get_post_meta( $post->ID, '_tlders_nofollow', true ) ) {
			$rel[] = 'nofollow';
		}
		if ( get_post_meta( $post->ID, '_tlders_sponsored', true ) ) {
			$rel[] = 'sponsored';
		}
		$target = '';
		if ( get_post_meta( $post->ID, '_tlders_newtab', true ) ) {
			$target = ' target="_blank"';
			$rel[]  = 'noopener';
		}

		return sprintf(
			'<a href="%s" class="%s"%s%s data-tlders-link="%d">%s</a>',
			esc_url( $this->short_url( $post ) ),
			esc_attr( trim( 'tlders-aff-link ' . $atts['class'] ) ),
			$rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '',
			$target,
			(int) $post->ID,
			$content ? do_shortcode( $content ) : esc_html( $post->post_title )
		);
	}
}
