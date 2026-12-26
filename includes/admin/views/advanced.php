<?php
/**
 * Admin View: Advanced Settings, Cleanup, Privacy, and Import/Export
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$adv          = $settings['advanced'];
$last_cleanup = get_option( 'scp_last_cleanup', __( 'Not run yet', 'smart-coupon-popup-for-woocommerce' ) );
?>
<div class="scp-panel-section">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card">
		<input type="hidden" name="action" value="scp_save_settings" />
		<input type="hidden" name="scp_section" value="advanced" />
		<?php wp_nonce_field( 'scp_save_settings_nonce' ); ?>

		<div class="scp-card__head">
			<h2><?php esc_html_e( 'Advanced Settings, Auto Cleanup & Security', 'smart-coupon-popup-for-woocommerce' ); ?></h2>
			<p><?php esc_html_e( 'Configure expired coupon cleanup, stats retention, and anti-abuse rate limiting.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
		</div>

		<div class="scp-fields-stack">
			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[auto_cleanup_expired]" value="1" <?php checked( ! empty( $adv['auto_cleanup_expired'] ) ); ?> />
				<div>
					<strong><?php esc_html_e( 'Automatically delete expired unused coupons', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
					<span><?php esc_html_e( 'Only expired coupons that have never been used in an order are removed after the grace period.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				</div>
			</label>

			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[delete_used_coupons]" value="1" <?php checked( ! empty( $adv['delete_used_coupons'] ) ); ?> />
				<div>
					<strong><?php esc_html_e( 'Allow deleting used coupons (off by default)', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
					<span><?php esc_html_e( 'Recommended to keep off so WooCommerce order records remain untouched.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				</div>
			</label>

			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[delete_claim_history]" value="1" <?php checked( ! empty( $adv['delete_claim_history'] ) ); ?> />
				<div>
					<strong><?php esc_html_e( 'Delete claim history rows during auto cleanup (off by default)', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
					<span><?php esc_html_e( 'When disabled, claim logs are retained for reporting and duplicate prevention.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				</div>
			</label>

			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $adv['delete_data_on_uninstall'] ) ); ?> />
				<div>
					<strong><?php esc_html_e( 'Delete all plugin tables and settings on uninstall', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
					<span><?php esc_html_e( 'Enable only if you want all plugin records wiped when deleting the plugin from WordPress.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				</div>
			</label>
		</div>

		<div class="scp-form-grid">
			<div class="scp-field-group">
				<label for="scp-grace-days"><?php esc_html_e( 'Grace period before deleting expired coupons (days)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-grace-days" type="number" min="0" max="365" name="scp[cleanup_grace_days]" value="<?php echo esc_attr( (int) $adv['cleanup_grace_days'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-retention-days"><?php esc_html_e( 'Daily analytics retention (days)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-retention-days" type="number" min="7" max="1825" name="scp[stats_retention_days]" value="<?php echo esc_attr( (int) $adv['stats_retention_days'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-rate-max"><?php esc_html_e( 'Max requests per IP', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-rate-max" type="number" min="1" max="100" name="scp[rate_limit_max]" value="<?php echo esc_attr( (int) $adv['rate_limit_max'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-rate-window"><?php esc_html_e( 'Rate limit window (minutes)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-rate-window" type="number" min="1" max="1440" name="scp[rate_limit_window_mins]" value="<?php echo esc_attr( (int) $adv['rate_limit_window_mins'] ); ?>" />
			</div>
		</div>

		<div class="scp-form-footer">
			<button type="submit" class="scp-btn scp-btn--primary"><?php esc_html_e( 'Save Advanced Settings', 'smart-coupon-popup-for-woocommerce' ); ?></button>
		</div>
	</form>

	<div class="scp-two-col-grid">
		<div class="scp-card">
			<div class="scp-card__head">
				<h3><?php esc_html_e( 'Maintenance & Manual Cleanup', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
			</div>
			<p class="scp-muted-text">
				<?php esc_html_e( 'Last scheduled cleanup run:', 'smart-coupon-popup-for-woocommerce' ); ?>
				<span dir="ltr"><?php echo esc_html( $last_cleanup ); ?></span>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="scp_run_cleanup" />
				<?php wp_nonce_field( 'scp_manual_cleanup_nonce' ); ?>
				<button type="submit" class="scp-btn scp-btn--secondary"><?php esc_html_e( 'Run Cleanup & Expiry Sync Now', 'smart-coupon-popup-for-woocommerce' ); ?></button>
			</form>

			<hr class="scp-divider" />
			<h4><?php esc_html_e( 'Factory Reset', 'smart-coupon-popup-for-woocommerce' ); ?></h4>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-scp-confirm-reset="1">
				<input type="hidden" name="action" value="scp_reset_settings" />
				<?php wp_nonce_field( 'scp_reset_settings_nonce' ); ?>
				<button type="submit" class="scp-btn scp-btn--danger"><?php esc_html_e( 'Reset All Settings to Defaults', 'smart-coupon-popup-for-woocommerce' ); ?></button>
			</form>
		</div>

		<div class="scp-card">
			<div class="scp-card__head">
				<h3><?php esc_html_e( 'Backup & Transfer Settings', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-stack-gap">
				<input type="hidden" name="action" value="scp_export_settings" />
				<?php wp_nonce_field( 'scp_export_settings_nonce' ); ?>
				<button type="submit" class="scp-btn scp-btn--secondary"><?php esc_html_e( 'Download Settings JSON', 'smart-coupon-popup-for-woocommerce' ); ?></button>
			</form>

			<hr class="scp-divider" />
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-stack-gap">
				<input type="hidden" name="action" value="scp_import_settings" />
				<?php wp_nonce_field( 'scp_import_settings_nonce' ); ?>
				<div class="scp-field-group">
					<label for="scp-import-json"><?php esc_html_e( 'Import settings (paste JSON below)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<textarea id="scp-import-json" name="scp_import_json" rows="4" dir="ltr" placeholder='{"general": ...}'></textarea>
				</div>
				<button type="submit" class="scp-btn scp-btn--primary"><?php esc_html_e( 'Import Settings', 'smart-coupon-popup-for-woocommerce' ); ?></button>
			</form>
		</div>
	</div>
</div>
