<?php
/**
 * Admin View: Display Rules, Smart Frequency Scheduling & Shortcode Generator
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dp             = $settings['display'];
$gen            = $settings['general'];
$sc             = $dp['shortcode'];
$wc             = $dp['wc_pages'];
$auto_enabled   = ! empty( $gen['auto_popup_enabled'] );
$cooldown_hours = isset( $dp['cooldown_hours'] ) ? max( 1, (int) $dp['cooldown_hours'] ) : 24;
$tracker_stats  = SCP_Visitor_Tracker::get_tracking_summary();
$last_reset_ts  = (int) get_option( 'scp_display_reset_at', 0 );
?>
<div class="scp-panel-section">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card">
		<input type="hidden" name="action" value="scp_save_settings" />
		<input type="hidden" name="scp_section" value="display" />
		<?php wp_nonce_field( 'scp_save_settings_nonce' ); ?>

		<div class="scp-card__head">
			<h2><?php esc_html_e( 'Smart Display Scheduling, Targeting Rules & Shortcode', 'smart-coupon-popup-for-woocommerce' ); ?></h2>
			<p><?php esc_html_e( 'Control exact redisplay cooldowns for both guests and logged-in users based on real elapsed hours.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
		</div>

		<div class="scp-shortcode-banner">
			<div>
				<strong><?php esc_html_e( 'Shortcode for Gutenberg, Elementor, and pages:', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<p><?php esc_html_e( 'Place this shortcode on any page or widget to render a trigger button without interfering with automatic popups.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
			</div>
			<div class="scp-inline-copy">
				<code id="scp-generated-shortcode" dir="ltr">[smart_coupon_popup]</code>
				<button type="button" class="scp-btn scp-btn--secondary" data-scp-copy-text="[smart_coupon_popup]"><?php esc_html_e( 'Copy Shortcode', 'smart-coupon-popup-for-woocommerce' ); ?></button>
			</div>
		</div>

		<h3><?php esc_html_e( '1. Smart Scheduling & Display Frequency', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
		<div class="scp-fields-stack">
			<div class="scp-toggle-row">
				<div>
					<strong><?php esc_html_e( 'Automatically show popup on site arrival', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
					<span><?php esc_html_e( 'When enabled, the popup appears on the first eligible page and stays suppressed until the cooldown window ends.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
					<div class="scp-checkbox-grid">
						<label class="scp-inline-check">
							<input type="radio" name="scp[auto_popup_enabled]" value="1" <?php checked( $auto_enabled, true ); ?> />
							<?php esc_html_e( 'Enabled', 'smart-coupon-popup-for-woocommerce' ); ?>
						</label>
						<label class="scp-inline-check">
							<input type="radio" name="scp[auto_popup_enabled]" value="0" <?php checked( $auto_enabled, false ); ?> />
							<?php esc_html_e( 'Disabled', 'smart-coupon-popup-for-woocommerce' ); ?>
						</label>
					</div>
				</div>
			</div>
		</div>

		<div class="scp-form-grid">
			<div class="scp-field-group">
				<label for="scp-freq"><?php esc_html_e( 'Auto display frequency', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<select id="scp-freq" name="scp[frequency]">
					<option value="cooldown_hours" <?php selected( $dp['frequency'], 'cooldown_hours' ); ?>><?php esc_html_e( 'Smart hourly cooldown (recommended)', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="once_per_session" <?php selected( $dp['frequency'], 'once_per_session' ); ?>><?php esc_html_e( 'Once per browser session', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="once_per_browser" <?php selected( $dp['frequency'], 'once_per_browser' ); ?>><?php esc_html_e( 'Once per browser ever', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="days" <?php selected( $dp['frequency'], 'days' ); ?>><?php esc_html_e( 'Redisplay after configured days', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="always" <?php selected( $dp['frequency'], 'always' ); ?>><?php esc_html_e( 'Every page load', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				</select>
			</div>

			<div class="scp-field-group">
				<label for="scp-cooldown-hours"><?php esc_html_e( 'Cooldown duration (hours from actual popup view)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-cooldown-hours" type="number" min="1" max="8760" name="scp[cooldown_hours]" value="<?php echo esc_attr( $cooldown_hours ); ?>" />
				<small class="scp-muted-text"><?php esc_html_e( 'Common values: 6, 12, 24, 48, 72, or 168 hours (any positive integer).', 'smart-coupon-popup-for-woocommerce' ); ?></small>
			</div>

			<div class="scp-field-group">
				<label for="scp-delay"><?php esc_html_e( 'Delay after page load (seconds)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-delay" type="number" min="0" max="120" name="scp[delay_seconds]" value="<?php echo esc_attr( (int) $dp['delay_seconds'] ); ?>" />
			</div>

			<div class="scp-field-group">
				<label for="scp-redisplay"><?php esc_html_e( 'Days before redisplay (for daily mode)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-redisplay" type="number" min="1" max="365" name="scp[redisplay_days]" value="<?php echo esc_attr( (int) $dp['redisplay_days'] ); ?>" />
			</div>

			<div class="scp-field-group">
				<label for="scp-target-mode"><?php esc_html_e( 'Page targeting mode', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<select id="scp-target-mode" name="scp[targeting_mode]">
					<option value="all" <?php selected( $dp['targeting_mode'], 'all' ); ?>><?php esc_html_e( 'All site pages', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="include" <?php selected( $dp['targeting_mode'], 'include' ); ?>><?php esc_html_e( 'Only specific page IDs', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="exclude" <?php selected( $dp['targeting_mode'], 'exclude' ); ?>><?php esc_html_e( 'All pages except specific IDs', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				</select>
			</div>

			<div class="scp-field-group">
				<label for="scp-target-ids"><?php esc_html_e( 'Page or post IDs (comma separated)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-target-ids" type="text" dir="ltr" name="scp[target_page_ids]" value="<?php echo esc_attr( implode( ', ', (array) $dp['target_page_ids'] ) ); ?>" placeholder="2, 15, 48" />
			</div>
		</div>

		<div class="scp-fields-stack">
			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[apply_cooldown_all_pages]" value="1" <?php checked( ! empty( $dp['apply_cooldown_all_pages'] ) ); ?> />
				<div>
					<strong><?php esc_html_e( 'Apply cooldown globally across all pages', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
					<span><?php esc_html_e( 'Once shown on any page, the popup stays suppressed across other pages and refreshes until the cooldown expires.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				</div>
			</label>

			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[shortcode_respect_cooldown]" value="1" <?php checked( ! empty( $dp['shortcode_respect_cooldown'] ) ); ?> />
				<div>
					<strong><?php esc_html_e( 'Apply cooldown to manual shortcode buttons ([smart_coupon_popup])', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
					<span><?php esc_html_e( 'When disabled, clicking the shortcode button always opens the popup. When enabled, it also respects the hourly cooldown.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				</div>
			</label>

			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[first_visit_only]" value="1" <?php checked( ! empty( $dp['first_visit_only'] ) ); ?> />
				<div>
					<strong><?php esc_html_e( 'Show only on first visit', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
					<span><?php esc_html_e( 'Will not reopen automatically on subsequent browser visits.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				</div>
			</label>

			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[hide_if_claimed]" value="1" <?php checked( ! empty( $dp['hide_if_claimed'] ) ); ?> />
				<div>
					<strong><?php esc_html_e( 'Permanently hide auto popup after a successful claim', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
					<span><?php esc_html_e( 'Regardless of cooldown expiry, visitors who claimed a coupon will not see the automatic popup again.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				</div>
			</label>

			<div class="scp-checkbox-grid">
				<label class="scp-inline-check"><input type="checkbox" name="scp[enable_desktop]" value="1" <?php checked( ! empty( $dp['enable_desktop'] ) ); ?> /> <?php esc_html_e( 'Show on desktop', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<label class="scp-inline-check"><input type="checkbox" name="scp[enable_mobile]" value="1" <?php checked( ! empty( $dp['enable_mobile'] ) ); ?> /> <?php esc_html_e( 'Show on mobile', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			</div>

			<h4><?php esc_html_e( 'WooCommerce Pages', 'smart-coupon-popup-for-woocommerce' ); ?></h4>
			<div class="scp-checkbox-grid">
				<label class="scp-inline-check"><input type="checkbox" name="scp[wc_pages][shop]" value="1" <?php checked( ! empty( $wc['shop'] ) ); ?> /> <?php esc_html_e( 'Shop page', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<label class="scp-inline-check"><input type="checkbox" name="scp[wc_pages][product]" value="1" <?php checked( ! empty( $wc['product'] ) ); ?> /> <?php esc_html_e( 'Product page', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<label class="scp-inline-check"><input type="checkbox" name="scp[wc_pages][cart]" value="1" <?php checked( ! empty( $wc['cart'] ) ); ?> /> <?php esc_html_e( 'Cart page', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<label class="scp-inline-check"><input type="checkbox" name="scp[wc_pages][checkout]" value="1" <?php checked( ! empty( $wc['checkout'] ) ); ?> /> <?php esc_html_e( 'Checkout page', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<label class="scp-inline-check"><input type="checkbox" name="scp[wc_pages][account]" value="1" <?php checked( ! empty( $wc['account'] ) ); ?> /> <?php esc_html_e( 'My Account page', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			</div>
		</div>

		<hr class="scp-divider" />
		<h3><?php esc_html_e( '2. Shortcode Button Settings', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
		<div class="scp-form-grid">
			<div class="scp-field-group">
				<label for="scp-sc-text"><?php esc_html_e( 'Button text', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-sc-text" type="text" name="scp[shortcode][button_text]" value="<?php echo esc_attr( $sc['button_text'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-style"><?php esc_html_e( 'Button style', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<select id="scp-sc-style" name="scp[shortcode][button_style]">
					<option value="solid" <?php selected( $sc['button_style'], 'solid' ); ?>><?php esc_html_e( 'Solid', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="outline" <?php selected( $sc['button_style'], 'outline' ); ?>><?php esc_html_e( 'Outline', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="soft" <?php selected( $sc['button_style'], 'soft' ); ?>><?php esc_html_e( 'Soft', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				</select>
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-size"><?php esc_html_e( 'Button size', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<select id="scp-sc-size" name="scp[shortcode][button_size]">
					<option value="sm" <?php selected( $sc['button_size'], 'sm' ); ?>><?php esc_html_e( 'Small', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="md" <?php selected( $sc['button_size'], 'md' ); ?>><?php esc_html_e( 'Medium', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="lg" <?php selected( $sc['button_size'], 'lg' ); ?>><?php esc_html_e( 'Large', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				</select>
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-align"><?php esc_html_e( 'Alignment', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<select id="scp-sc-align" name="scp[shortcode][alignment]">
					<option value="right" <?php selected( $sc['alignment'], 'right' ); ?>><?php esc_html_e( 'Right', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="center" <?php selected( $sc['alignment'], 'center' ); ?>><?php esc_html_e( 'Center', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="left" <?php selected( $sc['alignment'], 'left' ); ?>><?php esc_html_e( 'Left', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				</select>
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-icon"><?php esc_html_e( 'Button icon', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<select id="scp-sc-icon" name="scp[shortcode][icon]">
					<option value="gift" <?php selected( $sc['icon'], 'gift' ); ?>><?php esc_html_e( 'Gift box', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="ticket" <?php selected( $sc['icon'], 'ticket' ); ?>><?php esc_html_e( 'Coupon ticket', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="wheel" <?php selected( $sc['icon'], 'wheel' ); ?>><?php esc_html_e( 'Wheel', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="percent" <?php selected( $sc['icon'], 'percent' ); ?>><?php esc_html_e( 'Percent', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					<option value="none" <?php selected( $sc['icon'], 'none' ); ?>><?php esc_html_e( 'No icon', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				</select>
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-class"><?php esc_html_e( 'Custom CSS class', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-sc-class" type="text" dir="ltr" name="scp[shortcode][custom_class]" value="<?php echo esc_attr( $sc['custom_class'] ); ?>" placeholder="my-promo-btn" />
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-bg"><?php esc_html_e( 'Button background / border color', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-sc-bg" type="color" name="scp[shortcode][bg_color]" value="<?php echo esc_attr( $sc['bg_color'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-sc-fg"><?php esc_html_e( 'Button text color', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-sc-fg" type="color" name="scp[shortcode][text_color]" value="<?php echo esc_attr( $sc['text_color'] ); ?>" />
			</div>
		</div>

		<div class="scp-form-footer">
			<button type="submit" class="scp-btn scp-btn--primary"><?php esc_html_e( 'Save Display Rules & Schedule', 'smart-coupon-popup-for-woocommerce' ); ?></button>
		</div>
	</form>

	<div class="scp-card">
		<div class="scp-card__head">
			<div>
				<h3><?php esc_html_e( 'Visitor Cooldown Tracking Status', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Tracks visitors via random hashed tokens and account sync without affecting customer coupon history.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
			</div>
		</div>

		<dl class="scp-summary-list">
			<div>
				<dt><?php esc_html_e( 'Total tracked visitors', 'smart-coupon-popup-for-woocommerce' ); ?></dt>
				<dd><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $tracker_stats['total_visitors'] ) ) ); ?></dd>
			</div>
			<div>
				<dt>
					<?php
					printf(
						/* translators: %s: cooldown duration in hours */
						esc_html__( 'Visitors currently in cooldown (%sh)', 'smart-coupon-popup-for-woocommerce' ),
						esc_html( SCP_Claim_Manager::localize_digits( (string) $cooldown_hours ) )
					);
					?>
				</dt>
				<dd><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $tracker_stats['in_cooldown'] ) ) ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Total recorded popup displays', 'smart-coupon-popup-for-woocommerce' ); ?></dt>
				<dd><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $tracker_stats['total_displays'] ) ) ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Last manual display reset', 'smart-coupon-popup-for-woocommerce' ); ?></dt>
				<dd><?php echo $last_reset_ts > 0 ? esc_html( SCP_Claim_Manager::format_expiry( $last_reset_ts ) ) : esc_html__( 'Never reset', 'smart-coupon-popup-for-woocommerce' ); ?></dd>
			</div>
		</dl>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-footer" data-scp-confirm-visitors-reset="1">
			<input type="hidden" name="action" value="scp_reset_visitors" />
			<?php wp_nonce_field( 'scp_reset_visitors_nonce' ); ?>
			<button type="submit" class="scp-btn scp-btn--secondary"><?php esc_html_e( 'Reset Visitor Display Records (Show Again to Everyone)', 'smart-coupon-popup-for-woocommerce' ); ?></button>
		</form>
	</div>
</div>
