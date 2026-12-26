<?php
/**
 * Scheduled maintenance for coupon expiration sync and optional cleanup.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles WP-Cron scheduling, expiration synchronization, and retention cleanup.
 */
class SCP_Cron {

	const HOOK_NAME = 'scp_hourly_maintenance';

	/**
	 * Register cron execution callback.
	 */
	public static function init() {
		add_action( self::HOOK_NAME, array( __CLASS__, 'run_maintenance' ) );
	}

	/**
	 * Schedule hourly maintenance event on activation.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::HOOK_NAME ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::HOOK_NAME );
		}
	}

	/**
	 * Clear scheduled events on deactivation.
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK_NAME );
	}

	/**
	 * Run hourly synchronization and retention cleanup respecting admin rules.
	 */
	public static function run_maintenance() {
		global $wpdb;

		SCP_Database::sync_expired_statuses();

		$settings = SCP_Settings::get_all();
		$adv      = $settings['advanced'];

		// Optional automated cleanup of expired and unused coupons only.
		if ( ! empty( $adv['auto_cleanup_expired'] ) ) {
			$grace_days  = max( 0, (int) $adv['cleanup_grace_days'] );
			$cutoff_date = wp_date( 'Y-m-d H:i:s', SCP_Visitor_Tracker::now() - ( $grace_days * DAY_IN_SECONDS ) );
			$table       = SCP_Database::claims_table();

			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, coupon_id, is_used FROM {$table}
					WHERE status = 'expired'
					AND is_used = 0
					AND coupon_id > 0
					AND expires_at IS NOT NULL
					AND expires_at < %s
					LIMIT 100",
					$cutoff_date
				)
			);

			if ( is_array( $rows ) ) {
				foreach ( $rows as $row ) {
					// Never delete used coupons unless explicitly configured.
					if ( (int) $row->is_used === 1 && empty( $adv['delete_used_coupons'] ) ) {
						continue;
					}

					if ( (int) $row->coupon_id > 0 ) {
						wp_delete_post( (int) $row->coupon_id, true );
					}

					if ( ! empty( $adv['delete_claim_history'] ) ) {
						$wpdb->delete( $table, array( 'id' => (int) $row->id ), array( '%d' ) );
					} else {
						SCP_Database::update_claim( (int) $row->id, array( 'status' => 'expired' ) );
					}
				}
			}
		}

		// Prune old aggregated event stats according to retention setting.
		$retention_days = max( 7, (int) $adv['stats_retention_days'] );
		$stats_cutoff   = wp_date( 'Y-m-d', SCP_Visitor_Tracker::now() - ( $retention_days * DAY_IN_SECONDS ) );
		$events_table   = SCP_Database::events_table();

		$wpdb->query(
			$wpdb->prepare( "DELETE FROM {$events_table} WHERE event_date < %s", $stats_cutoff )
		);

		update_option( 'scp_last_cleanup', current_time( 'mysql' ) );
	}
}
