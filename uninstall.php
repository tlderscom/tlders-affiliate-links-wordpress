<?php
/**
 * TLDers Affiliate Link Manager uninstall.
 *
 * Data is kept unless "Delete a TLDers plugin's data when the plugin is deleted" is ticked on the
 * TLDers dashboard. Then links, click log and settings are removed. Shared links appearing in posts
 * stop redirecting once their link posts are gone.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'tlders_links_purge' );

if ( ! get_option( 'tlders_delete_data' ) ) {
	return;
}

global $wpdb;
$tlders_ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'tlders_link' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
foreach ( $tlders_ids as $tlders_id ) {
	wp_delete_post( (int) $tlders_id, true );
}
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}tlders_link_clicks" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
delete_option( 'tlders_links' );
delete_option( 'tlders_links_db' );
delete_option( 'tlders_links_flush' );
