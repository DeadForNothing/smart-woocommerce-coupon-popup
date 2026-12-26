<?php
/**
 * WordPress Personal Data Exporter and Eraser integration for privacy compliance.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Integrates claim records with WordPress privacy export and erasure tools.
 */
class SCP_Privacy {

	/**
	 * Register privacy hooks.
	 */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	/**
	 * Register personal data exporter.
	 *
	 * @param array $exporters Registered exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['smart-coupon-popup-for-woocommerce'] = array(
			'exporter_friendly_name' => __( 'Smart Coupon Popup for WooCommerce', 'smart-coupon-popup-for-woocommerce' ),
			'callback'               => array( __CLASS__, 'export_personal_data' ),
		);
		return $exporters;
	}

	/**
	 * Register personal data eraser.
	 *
	 * @param array $erasers Registered erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['smart-coupon-popup-for-woocommerce'] = array(
			'eraser_friendly_name' => __( 'Smart Coupon Popup for WooCommerce', 'smart-coupon-popup-for-woocommerce' ),
			'callback'             => array( __CLASS__, 'erase_personal_data' ),
		);
		return $erasers;
	}

	/**
	 * Export claim records associated with an email address.
	 *
	 * @param string $email_address User email.
	 * @param int    $page          Page number.
	 * @return array
	 */
	public static function export_personal_data( $email_address, $page = 1 ) {
		$claims       = SCP_Database::get_claims_by_email( $email_address );
		$export_items = array();

		foreach ( $claims as $claim ) {
			$export_items[] = array(
				'group_id'    => 'scp-coupon-claims',
				'group_label' => __( 'Discount Coupon Claims', 'smart-coupon-popup-for-woocommerce' ),
				'item_id'     => 'scp-claim-' . $claim->id,
				'data'        => array(
					array( 'name' => __( 'Email', 'smart-coupon-popup-for-woocommerce' ), 'value' => $claim->email ),
					array( 'name' => __( 'Phone', 'smart-coupon-popup-for-woocommerce' ), 'value' => $claim->phone ),
					array( 'name' => __( 'Coupon Code', 'smart-coupon-popup-for-woocommerce' ), 'value' => $claim->coupon_code ),
					array( 'name' => __( 'Discount Percentage', 'smart-coupon-popup-for-woocommerce' ), 'value' => $claim->discount_percent . '%' ),
					array( 'name' => __( 'Claimed At', 'smart-coupon-popup-for-woocommerce' ), 'value' => $claim->created_at ),
					array( 'name' => __( 'Expires At', 'smart-coupon-popup-for-woocommerce' ), 'value' => (string) $claim->expires_at ),
					array( 'name' => __( 'Status', 'smart-coupon-popup-for-woocommerce' ), 'value' => $claim->status ),
				),
			);
		}

		return array(
			'data' => $export_items,
			'done' => true,
		);
	}

	/**
	 * Anonymize personal data on claim records matching an email address.
	 *
	 * @param string $email_address User email.
	 * @param int    $page          Page number.
	 * @return array
	 */
	public static function erase_personal_data( $email_address, $page = 1 ) {
		$anonymized = SCP_Database::anonymize_claims_by_email( $email_address );

		return array(
			'items_removed'  => $anonymized > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}
