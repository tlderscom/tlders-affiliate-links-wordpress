<?php
/**
 * Plugin Name:       TLDers Affiliate Link Manager
 * Plugin URI:        https://tlders.com/
 * Description:       Cloaked affiliate links (/go/slug), redirect types, rel attributes and click tracking. Shortcode: [tlders_link slug="..."]text[/tlders_link]
 * Version:           0.2.1
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  tlders-core
 * Author:            TLDers
 * License:           GPL-2.0-or-later
 * Text Domain:       tlders-affiliate-links
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/src/Clicks.php';

add_action(
	'tlders_core_loaded',
	static function (): void {
		if ( version_compare( TLDERS_CORE_VERSION, '0.3.0', '<' ) ) {
			add_action( 'admin_notices', static fn() => print '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Affiliate Link Manager needs TLDers Core 0.3.0 or newer. Please update TLDers Core.', 'tlders-affiliate-links' ) . '</p></div>' );
			return;
		}
		require_once __DIR__ . '/src/Module.php';
		( new TLDers\Links\Module( __FILE__ ) )->boot();
	}
);

register_activation_hook(
	__FILE__,
	static function (): void {
		TLDers\Links\Clicks::install();
		update_option( 'tlders_links_flush', 1 ); // Rewrite rules are flushed on the next init, once they are registered.
	}
);

register_deactivation_hook(
	__FILE__,
	static function (): void {
		wp_clear_scheduled_hook( 'tlders_links_purge' );
		flush_rewrite_rules();
	}
);

add_action(
	'admin_notices',
	static function (): void {
		if ( ! did_action( 'tlders_core_loaded' ) && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Affiliate Link Manager requires the TLDers Core plugin.', 'tlders-affiliate-links' ) . '</p></div>';
		}
	}
);
