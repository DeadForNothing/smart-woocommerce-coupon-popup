<?php
/**
 * Admin View: General Settings
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$g = $settings['general'];
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card">
	<input type="hidden" name="action" value="scp_save_settings" />
	<input type="hidden" name="scp_section" value="general" />
	<?php wp_nonce_field( 'scp_save_settings_nonce' ); ?>

	<div class="scp-card__head">
		<h2><?php esc_html_e( 'General Plugin Settings', 'smart-coupon-popup-for-woocommerce' ); ?></h2>
		<p><?php esc_html_e( 'Control overall activation, guest data collection, and analytics tracking.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
	</div>

	<div class="scp-fields-stack">
		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[enabled]" value="1" <?php checked( ! empty( $g['enabled'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Enable plugin on storefront', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'When disabled, neither automatic popups nor shortcode triggers will run on the frontend.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[auto_popup_enabled]" value="1" <?php checked( ! empty( $g['auto_popup_enabled'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Enable automatic popup on visitor arrival', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Runs according to configured display rules and delay. Shortcode buttons continue to work manually even when this is off.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[require_email]" value="1" <?php checked( ! empty( $g['require_email'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Require email address before issuing coupon', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Recommended so coupons can be linked to the guest shopper email and duplicate claims can be blocked.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[collect_phone]" value="1" <?php checked( ! empty( $g['collect_phone'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Show phone number field', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Optionally collect the visitor phone number alongside email.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[phone_required]" value="1" <?php checked( ! empty( $g['phone_required'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Make phone number required', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Applies only when the phone number field is enabled above.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[show_privacy_check]" value="1" <?php checked( ! empty( $g['show_privacy_check'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Show privacy consent checkbox', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Visitors must check the consent box before submitting their claim.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[track_statistics]" value="1" <?php checked( ! empty( $g['track_statistics'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Track impressions, interactions, and conversions', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Stores daily aggregate counters per design without collecting extra personal data.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>
	</div>

	<div class="scp-form-footer">
		<button type="submit" class="scp-btn scp-btn--primary"><?php esc_html_e( 'Save General Settings', 'smart-coupon-popup-for-woocommerce' ); ?></button>
	</div>
</form>
