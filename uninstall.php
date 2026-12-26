<?php
/**
 * Uninstall cleanup for Smart Coupon Popup.
 *
 * Removes plugin data only when explicitly enabled in advanced settings.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$settings = get_option( 'scp_settings', array() );
$delete_on_uninstall = ! empty( $settings['advanced']['delete_data_on_uninstall'] );

if ( ! $delete_on_uninstall ) {
	return;
}

global $wpdb;

$claims_table   = $wpdb->prefix . 'scp_claims';
$events_table   = $wpdb->prefix . 'scp_events';
$visitors_table = $wpdb->prefix . 'scp_visitors';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( "DROP TABLE IF EXISTS {$claims_table}" );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( "DROP TABLE IF EXISTS {$events_table}" );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( "DROP TABLE IF EXISTS {$visitors_table}" );

delete_option( 'scp_settings' );
delete_option( 'scp_db_version' );
delete_option( 'scp_last_cleanup' );
delete_option( 'scp_display_reset_at' );

if ( function_exists( 'delete_metadata' ) ) {
	delete_metadata( 'user', 0, '_scp_last_displayed_at', '', true );
	delete_metadata( 'user', 0, '_scp_page_displayed_map', '', true );
}

wp_clear_scheduled_hook( 'scp_hourly_maintenance' );
