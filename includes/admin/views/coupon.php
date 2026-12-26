<?php
/**
 * Admin View: Coupon & Claim Restriction Settings
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cp            = $settings['coupon'];
$gen           = $settings['general'];
$require_email = ! empty( $gen['require_email'] );

$usage_mode = isset( $cp['usage_limit_mode'] ) ? $cp['usage_limit_mode'] : '';
if ( '' === $usage_mode ) {
	$u_val      = (int) $cp['usage_limit'];
	$usage_mode = ( 0 === $u_val ) ? 'unlimited' : ( ( 1 === $u_val ) ? 'once' : 'custom' );
}
$usage_custom = max( 1, (int) $cp['usage_limit'] );

$per_user_mode = isset( $cp['usage_limit_per_user_mode'] ) ? $cp['usage_limit_per_user_mode'] : '';
if ( '' === $per_user_mode ) {
	$pu_val        = (int) $cp['usage_limit_per_user'];
	$per_user_mode = ( 0 === $pu_val ) ? 'unlimited' : ( ( 1 === $pu_val ) ? 'once' : 'custom' );
}
$per_user_custom = max( 1, (int) $cp['usage_limit_per_user'] );
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card">
	<input type="hidden" name="action" value="scp_save_settings" />
	<input type="hidden" name="scp_section" value="coupon" />
	<?php wp_nonce_field( 'scp_save_settings_nonce' ); ?>

	<div class="scp-card__head">
		<h2><?php esc_html_e( 'Coupon Usage Limits, Email & Expiry Rules', 'smart-coupon-popup-for-woocommerce' ); ?></h2>
		<p><?php esc_html_e( 'Email requirement, coupon email restriction, duplicate claim prevention, and usage limits operate completely independently.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
	</div>

	<h3><?php esc_html_e( '1. Independent Email & Duplicate Claim Controls', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
	<div class="scp-fields-stack">
		<div class="scp-toggle-row">
			<div>
				<strong><?php esc_html_e( 'Require customer email before revealing the discount?', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'When set to Yes, visitors must provide a valid email first. When set to No, coupons are issued without email and no email restriction is attached.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				<div class="scp-checkbox-grid">
					<label class="scp-inline-check">
						<input type="radio" name="scp[require_email]" value="1" <?php checked( $require_email, true ); ?> />
						<?php esc_html_e( 'Yes (email required)', 'smart-coupon-popup-for-woocommerce' ); ?>
					</label>
					<label class="scp-inline-check">
						<input type="radio" name="scp[require_email]" value="0" <?php checked( $require_email, false ); ?> />
						<?php esc_html_e( 'No (no email required)', 'smart-coupon-popup-for-woocommerce' ); ?>
					</label>
				</div>
			</div>
		</div>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[bind_to_email]" value="1" <?php checked( ! empty( $cp['bind_to_email'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Restrict each coupon to the claiming email (email_restrictions)', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'When enabled and an email is provided, WooCommerce allows redemption only for that email at checkout. When disabled, other shoppers can also use the code.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[one_per_email]" value="1" <?php checked( ! empty( $cp['one_per_email'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Prevent duplicate claims from the same email', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Verified server-side using a normalized email hash across all browsers and devices. When disabled, the same email can claim multiple codes.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[one_per_browser]" value="1" <?php checked( ! empty( $cp['one_per_browser'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Prevent duplicate claims per browser token', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Optional additional layer using a secure cookie to limit repeated claims from the same browser.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>
	</div>

	<hr class="scp-divider" />
	<h3><?php esc_html_e( '2. WooCommerce Usage Limits', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
	<div class="scp-form-grid">
		<div class="scp-field-group">
			<label for="scp-usage-limit-mode"><?php esc_html_e( 'Usage limit per coupon (usage_limit)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<select id="scp-usage-limit-mode" name="scp[usage_limit_mode]" data-scp-limit-mode="usage">
				<option value="unlimited" <?php selected( $usage_mode, 'unlimited' ); ?>><?php esc_html_e( 'Unlimited', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="once" <?php selected( $usage_mode, 'once' ); ?>><?php esc_html_e( '1 time only', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="custom" <?php selected( $usage_mode, 'custom' ); ?>><?php esc_html_e( 'Custom count', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			</select>
		</div>

		<div class="scp-field-group" data-scp-limit-custom="usage">
			<label for="scp-usage-limit"><?php esc_html_e( 'Custom total usage limit', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-usage-limit" type="number" min="1" max="1000000" name="scp[usage_limit]" value="<?php echo esc_attr( $usage_custom ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-per-user-mode"><?php esc_html_e( 'Usage limit per user (usage_limit_per_user)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<select id="scp-per-user-mode" name="scp[usage_limit_per_user_mode]" data-scp-limit-mode="per_user">
				<option value="unlimited" <?php selected( $per_user_mode, 'unlimited' ); ?>><?php esc_html_e( 'Unlimited per user', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="once" <?php selected( $per_user_mode, 'once' ); ?>><?php esc_html_e( '1 time per user', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="custom" <?php selected( $per_user_mode, 'custom' ); ?>><?php esc_html_e( 'Custom count per user', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			</select>
		</div>

		<div class="scp-field-group" data-scp-limit-custom="per_user">
			<label for="scp-user-limit"><?php esc_html_e( 'Custom per-user usage limit', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-user-limit" type="number" min="1" max="100000" name="scp[usage_limit_per_user]" value="<?php echo esc_attr( $per_user_custom ); ?>" />
		</div>
	</div>

	<hr class="scp-divider" />
	<h3><?php esc_html_e( '3. Coupon Validity & Repeat Claim Rules', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
	<div class="scp-form-grid">
		<div class="scp-field-group">
			<label for="scp-exp-preset"><?php esc_html_e( 'Coupon expiration after issue', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<select id="scp-exp-preset" name="scp[expiration_preset]">
				<option value="1_hour" <?php selected( $cp['expiration_preset'], '1_hour' ); ?>><?php esc_html_e( '1 hour', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="6_hours" <?php selected( $cp['expiration_preset'], '6_hours' ); ?>><?php esc_html_e( '6 hours', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="12_hours" <?php selected( $cp['expiration_preset'], '12_hours' ); ?>><?php esc_html_e( '12 hours', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="24_hours" <?php selected( $cp['expiration_preset'], '24_hours' ); ?>><?php esc_html_e( '24 hours', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="3_days" <?php selected( $cp['expiration_preset'], '3_days' ); ?>><?php esc_html_e( '3 days', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="7_days" <?php selected( $cp['expiration_preset'], '7_days' ); ?>><?php esc_html_e( '7 days', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="14_days" <?php selected( $cp['expiration_preset'], '14_days' ); ?>><?php esc_html_e( '14 days', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="30_days" <?php selected( $cp['expiration_preset'], '30_days' ); ?>><?php esc_html_e( '30 days', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="custom" <?php selected( $cp['expiration_preset'], 'custom' ); ?>><?php esc_html_e( 'Custom duration (hours)', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			</select>
		</div>

		<div class="scp-field-group">
			<label for="scp-custom-hours"><?php esc_html_e( 'Custom duration (hours)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-custom-hours" type="number" min="1" max="8760" name="scp[custom_hours]" value="<?php echo esc_attr( (int) $cp['custom_hours'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-claim-freq"><?php esc_html_e( 'Repeat claim policy (when email/browser limit is active)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<select id="scp-claim-freq" name="scp[claim_frequency]">
				<option value="once" <?php selected( $cp['claim_frequency'], 'once' ); ?>><?php esc_html_e( 'Once ever', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="cooldown_days" <?php selected( $cp['claim_frequency'], 'cooldown_days' ); ?>><?php esc_html_e( 'Allow again after cooldown days', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			</select>
		</div>

		<div class="scp-field-group">
			<label for="scp-cooldown-days"><?php esc_html_e( 'Cooldown between claims (days)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-cooldown-days" type="number" min="1" max="365" name="scp[claim_cooldown_days]" value="<?php echo esc_attr( (int) $cp['claim_cooldown_days'] ); ?>" />
		</div>
	</div>

	<div class="scp-fields-stack">
		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[allow_registered]" value="1" <?php checked( ! empty( $cp['allow_registered'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Allow registered account emails to claim', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'When disabled, only guest emails without an existing WordPress account can claim.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[allow_after_expiry]" value="1" <?php checked( ! empty( $cp['allow_after_expiry'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Allow a new code after an unused coupon expires', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'If a customer’s previous coupon expired without being used, let them claim a fresh one.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>
	</div>

	<div class="scp-form-footer">
		<button type="submit" class="scp-btn scp-btn--primary"><?php esc_html_e( 'Save Coupon & Limit Settings', 'smart-coupon-popup-for-woocommerce' ); ?></button>
	</div>
</form>
