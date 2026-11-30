<?php
namespace TLDers\Links;

defined( 'ABSPATH' ) || exit;

/**
 * Click log table. Stores no raw IPs: only a salted daily hash for de-duplication.
 */
final class Clicks {

	private const DB_VERSION = '1';

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'tlders_link_clicks';
	}

	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				link_id bigint(20) unsigned NOT NULL,
				clicked_at datetime NOT NULL,
				referrer_host varchar(191) NOT NULL DEFAULT '',
				visitor char(16) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY link_time (link_id, clicked_at),
				KEY clicked_at (clicked_at)
			) {$charset};"
		);
		update_option( 'tlders_links_db', self::DB_VERSION );
	}

	public static function maybe_upgrade(): void {
		if ( get_option( 'tlders_links_db' ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	public static function record( int $link_id ): void {
		global $wpdb;
		$ref     = isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ), PHP_URL_HOST ) : '';
		$ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$visitor = substr( hash_hmac( 'sha256', $ip . gmdate( 'Y-m-d' ), wp_salt( 'auth' ) ), 0, 16 );

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array(
				'link_id'       => $link_id,
				'clicked_at'    => current_time( 'mysql', true ),
				'referrer_host' => substr( $ref, 0, 191 ),
				'visitor'       => $visitor,
			),
			array( '%d', '%s', '%s', '%s' )
		);
		update_post_meta( $link_id, '_tlders_clicks', (int) get_post_meta( $link_id, '_tlders_clicks', true ) + 1 );
	}

	/** @return array<int, object{link_id:int,clicks:int,uniques:int}> */
	public static function top( int $days = 30, int $limit = 50 ): array {
		global $wpdb;
		$table = self::table(); // The site's table prefix plus a fixed name; values below go through prepare().
		return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->prepare(
				"SELECT link_id, COUNT(*) AS clicks, COUNT(DISTINCT visitor) AS uniques FROM {$table} WHERE clicked_at >= %s GROUP BY link_id ORDER BY clicks DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ),
				$limit
			)
		);
	}

	public static function purge_older_than( int $days ): void {
		global $wpdb;
		$table = self::table();
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE clicked_at < %s", gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore
	}
}
