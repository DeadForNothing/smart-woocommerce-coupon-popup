<?php
/**
 * Admin View: Popup Design, Global Customization, Content Inheritance & Fullscreen Live Preview
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$d             = $settings['design'];
$c             = $d['content'];
$def_app       = SCP_Settings::get_default_appearance();
$app           = isset( $d['appearance'] ) && is_array( $d['appearance'] ) ? array_merge( $def_app, $d['appearance'] ) : $def_app;
$designs       = SCP_Settings::get_designs();
$fonts         = SCP_Fonts::get_families();
$per_schema    = SCP_Settings::get_per_design_field_schema();
$active_design = $d['active_design'];
$dir           = is_rtl() ? 'rtl' : 'ltr';
$lang_attr     = function_exists( 'get_bloginfo' ) ? get_bloginfo( 'language' ) : ( SCP_Claim_Manager::is_persian_locale() ? 'fa-IR' : 'en-US' );
$mystery_q     = SCP_Claim_Manager::is_persian_locale() ? '؟' : '?';

$thumbnails = array(
	'lucky_wheel'     => '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true"><circle cx="24" cy="24" r="19" fill="#F3ECE0" stroke="#18181B" stroke-width="2.5"/><path d="M24 5 L24 24 L43 24 A19 19 0 0 0 24 5 Z" fill="#1F4E5F"/><path d="M24 43 L24 24 L5 24 A19 19 0 0 0 24 43 Z" fill="#B93822"/><circle cx="24" cy="24" r="4.5" fill="#FFFFFF" stroke="#18181B" stroke-width="2"/></svg>',
	'mystery_reveal'  => '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true"><rect x="6" y="10" width="36" height="28" rx="5" fill="#FFFFFF" stroke="#18181B" stroke-width="2.5"/><circle cx="24" cy="24" r="9" fill="#B93822"/><text x="24" y="28" text-anchor="middle" fill="#FFFFFF" font-size="11" font-weight="700">' . esc_html( $mystery_q ) . '</text></svg>',
	'scratch_card'    => '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true"><rect x="5" y="11" width="38" height="26" rx="5" fill="#FAF8F5" stroke="#B93822" stroke-width="2" stroke-dasharray="4 2"/><rect x="10" y="16" width="28" height="16" rx="3" fill="#C9A24D"/><path d="M14 28 L22 20 L27 25 L34 18" stroke="#FFFFFF" stroke-width="2.5" fill="none" stroke-linecap="round"/></svg>',
	'gift_box'        => '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true"><rect x="10" y="20" width="28" height="20" rx="3" fill="#B93822" stroke="#18181B" stroke-width="2"/><rect x="8" y="14" width="32" height="7" rx="2" fill="#B93822" stroke="#18181B" stroke-width="2"/><rect x="21" y="14" width="6" height="26" fill="#E8A838"/></svg>',
	'pick_gift'       => '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true"><rect x="5" y="11" width="11" height="26" rx="3" fill="#1F4E5F"/><rect x="18.5" y="11" width="11" height="26" rx="3" fill="#8C2D19"/><rect x="32" y="11" width="11" height="26" rx="3" fill="#9A6715"/></svg>',
	'mystery_vault'   => '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true"><rect x="7" y="7" width="34" height="34" rx="5" fill="#1E222A" stroke="#4A5262" stroke-width="2.5"/><circle cx="24" cy="24" r="10" fill="none" stroke="#F0C36D" stroke-width="2.5"/><circle cx="24" cy="24" r="3" fill="#F0C36D"/></svg>',
	'lucky_envelope'  => '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true"><rect x="6" y="12" width="36" height="24" rx="4" fill="#1F4E5F"/><path d="M6 12 L24 26 L42 12" fill="none" stroke="#F0C36D" stroke-width="2.5"/><circle cx="24" cy="25" r="4" fill="#F0C36D"/></svg>',
	'discount_puzzle' => '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true"><rect x="7" y="7" width="15" height="15" rx="3" fill="#1F4E5F"/><rect x="26" y="7" width="15" height="15" rx="3" fill="#B93822"/><rect x="7" y="26" width="15" height="15" rx="3" fill="#E8A838"/><rect x="26" y="26" width="15" height="15" rx="3" fill="#52525B"/></svg>',
);
?>
<div class="scp-panel-section">
	<div class="scp-design-topbar">
		<div>
			<h2><?php esc_html_e( 'Popup Design, Appearance, Fonts & Content', 'smart-coupon-popup-for-woocommerce' ); ?></h2>
			<p><?php esc_html_e( 'Pick from eight interactive styles, customize global appearance, and preview live changes against a storefront mockup.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
		</div>
		<div class="scp-design-topbar__actions">
			<button type="button" class="scp-btn scp-btn--preview-cta" id="scp-open-full-preview">
				<?php esc_html_e( 'Preview Popup', 'smart-coupon-popup-for-woocommerce' ); ?>
			</button>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-scp-confirm-appearance-reset="1">
				<input type="hidden" name="action" value="scp_reset_appearance" />
				<?php wp_nonce_field( 'scp_reset_appearance_nonce' ); ?>
				<button type="submit" class="scp-btn scp-btn--secondary"><?php esc_html_e( 'Reset Default Appearance', 'smart-coupon-popup-for-woocommerce' ); ?></button>
			</form>
		</div>
	</div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card" id="scp-design-form">
		<input type="hidden" name="action" value="scp_save_settings" />
		<input type="hidden" name="scp_section" value="design" />
		<?php wp_nonce_field( 'scp_save_settings_nonce' ); ?>

		<h3><?php esc_html_e( '1. Choose Popup Style (8 Interactive Designs)', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
		<div class="scp-design-selector scp-design-selector--8">
			<?php foreach ( $designs as $slug => $info ) : ?>
				<label class="scp-design-option">
					<input
						type="radio"
						name="scp[active_design]"
						value="<?php echo esc_attr( $slug ); ?>"
						<?php checked( $active_design, $slug ); ?>
						data-scp-design-radio="1"
					/>
					<span class="scp-design-option__thumb">
						<?php echo isset( $thumbnails[ $slug ] ) ? $thumbnails[ $slug ] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
					<div class="scp-design-option__body">
						<strong><?php echo esc_html( $info['name'] ); ?></strong>
						<span><?php echo esc_html( $info['description'] ); ?></span>
					</div>
				</label>
			<?php endforeach; ?>
		</div>

		<hr class="scp-divider" />
		<h3><?php esc_html_e( '2. Global Appearance Settings (Optional)', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
		<p class="scp-muted-text"><?php esc_html_e( 'Leave custom color fields empty to use the built-in Light or Dark theme defaults automatically.', 'smart-coupon-popup-for-woocommerce' ); ?></p>

		<details class="scp-accordion" open>
			<summary><?php esc_html_e( 'A) Colors, Background & Backdrop Overlay', 'smart-coupon-popup-for-woocommerce' ); ?></summary>
			<div class="scp-form-grid scp-accordion__body">
				<div class="scp-field-group">
					<label for="scp-theme-mode"><?php esc_html_e( 'Default color mode', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<select id="scp-theme-mode" name="scp[theme_mode]">
						<option value="light" <?php selected( $d['theme_mode'], 'light' ); ?>><?php esc_html_e( 'Light Mode', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="dark" <?php selected( $d['theme_mode'], 'dark' ); ?>><?php esc_html_e( 'Dark Mode', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="auto" <?php selected( $d['theme_mode'], 'auto' ); ?>><?php esc_html_e( 'Auto (follow system preference)', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-accent-color"><?php esc_html_e( 'Primary accent color', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-accent-color" type="color" name="scp[accent_color]" value="<?php echo esc_attr( $d['accent_color'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-bg-type"><?php esc_html_e( 'Popup background type', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<select id="scp-bg-type" name="scp[appearance][bg_type]">
						<option value="solid" <?php selected( $app['bg_type'], 'solid' ); ?>><?php esc_html_e( 'Solid color or theme default', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="gradient" <?php selected( $app['bg_type'], 'gradient' ); ?>><?php esc_html_e( 'Linear gradient', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-bg-color"><?php esc_html_e( 'Custom background color (optional Hex)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-bg-color" type="text" dir="ltr" name="scp[appearance][bg_color]" value="<?php echo esc_attr( $app['bg_color'] ); ?>" placeholder="<?php echo esc_attr__( 'Empty = theme default (e.g. #FAF8F5)', 'smart-coupon-popup-for-woocommerce' ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-grad-start"><?php esc_html_e( 'Gradient start color', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-grad-start" type="color" name="scp[appearance][bg_gradient_start]" value="<?php echo esc_attr( $app['bg_gradient_start'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-grad-end"><?php esc_html_e( 'Gradient end color', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-grad-end" type="color" name="scp[appearance][bg_gradient_end]" value="<?php echo esc_attr( $app['bg_gradient_end'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-grad-angle"><?php esc_html_e( 'Gradient angle (0 to 360 deg)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-grad-angle" type="number" min="0" max="360" name="scp[appearance][bg_gradient_angle]" value="<?php echo esc_attr( (int) $app['bg_gradient_angle'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-bg-image"><?php esc_html_e( 'Background image URL (optional)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-bg-image" type="text" dir="ltr" name="scp[appearance][bg_image_url]" value="<?php echo esc_attr( $app['bg_image_url'] ); ?>" placeholder="https://example.com/bg.jpg" />
				</div>

				<div class="scp-field-group">
					<label for="scp-text-color"><?php esc_html_e( 'Primary text color (optional Hex)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-text-color" type="text" dir="ltr" name="scp[appearance][text_color]" value="<?php echo esc_attr( $app['text_color'] ); ?>" placeholder="<?php echo esc_attr__( 'Empty = theme default', 'smart-coupon-popup-for-woocommerce' ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-sec-text-color"><?php esc_html_e( 'Secondary text color (optional Hex)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-sec-text-color" type="text" dir="ltr" name="scp[appearance][secondary_text_color]" value="<?php echo esc_attr( $app['secondary_text_color'] ); ?>" placeholder="<?php echo esc_attr__( 'Empty = theme default', 'smart-coupon-popup-for-woocommerce' ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-bd-color"><?php esc_html_e( 'Backdrop overlay color', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-bd-color" type="color" name="scp[appearance][backdrop_color]" value="<?php echo esc_attr( $app['backdrop_color'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-bd-opacity"><?php esc_html_e( 'Backdrop opacity (0 to 95%)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-bd-opacity" type="number" min="0" max="95" name="scp[appearance][backdrop_opacity]" value="<?php echo esc_attr( (int) $app['backdrop_opacity'] ); ?>" />
				</div>
			</div>
		</details>

		<details class="scp-accordion">
			<summary><?php esc_html_e( 'B) Buttons & Close Button Style (Isolated from Theme CSS)', 'smart-coupon-popup-for-woocommerce' ); ?></summary>
			<div class="scp-form-grid scp-accordion__body">
				<div class="scp-field-group">
					<label for="scp-pbtn-bg"><?php esc_html_e( 'Primary button background (empty = accent color)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-pbtn-bg" type="text" dir="ltr" name="scp[appearance][primary_btn_bg]" value="<?php echo esc_attr( $app['primary_btn_bg'] ); ?>" placeholder="#B93822" />
				</div>

				<div class="scp-field-group">
					<label for="scp-pbtn-fg"><?php esc_html_e( 'Primary button text color', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-pbtn-fg" type="color" name="scp[appearance][primary_btn_text]" value="<?php echo esc_attr( $app['primary_btn_text'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-pbtn-hover"><?php esc_html_e( 'Primary button hover background (optional Hex)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-pbtn-hover" type="text" dir="ltr" name="scp[appearance][primary_btn_hover_bg]" value="<?php echo esc_attr( $app['primary_btn_hover_bg'] ); ?>" placeholder="<?php echo esc_attr__( 'Empty = auto', 'smart-coupon-popup-for-woocommerce' ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-sbtn-bg"><?php esc_html_e( 'Secondary button background (transparent or Hex)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-sbtn-bg" type="text" dir="ltr" name="scp[appearance][secondary_btn_bg]" value="<?php echo esc_attr( $app['secondary_btn_bg'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-sbtn-fg"><?php esc_html_e( 'Secondary button text color (optional Hex)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-sbtn-fg" type="text" dir="ltr" name="scp[appearance][secondary_btn_text]" value="<?php echo esc_attr( $app['secondary_btn_text'] ); ?>" placeholder="<?php echo esc_attr__( 'Empty = theme default', 'smart-coupon-popup-for-woocommerce' ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-btn-border"><?php esc_html_e( 'Button border color (optional Hex)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-btn-border" type="text" dir="ltr" name="scp[appearance][btn_border_color]" value="<?php echo esc_attr( $app['btn_border_color'] ); ?>" placeholder="<?php echo esc_attr__( 'Empty = no border', 'smart-coupon-popup-for-woocommerce' ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-btn-radius"><?php esc_html_e( 'Button border radius (0 to 32px)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-btn-radius" type="number" min="0" max="32" name="scp[appearance][btn_border_radius]" value="<?php echo esc_attr( (int) $app['btn_border_radius'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-btn-size"><?php esc_html_e( 'Button size', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<select id="scp-btn-size" name="scp[appearance][btn_size]">
						<option value="sm" <?php selected( $app['btn_size'], 'sm' ); ?>><?php esc_html_e( 'Small', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="md" <?php selected( $app['btn_size'], 'md' ); ?>><?php esc_html_e( 'Medium (standard)', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="lg" <?php selected( $app['btn_size'], 'lg' ); ?>><?php esc_html_e( 'Large', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-btn-weight"><?php esc_html_e( 'Button font weight', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<select id="scp-btn-weight" name="scp[appearance][btn_font_weight]">
						<?php
						$btn_weights = array(
							400 => __( 'Regular (400)', 'smart-coupon-popup-for-woocommerce' ),
							500 => __( 'Medium (500)', 'smart-coupon-popup-for-woocommerce' ),
							600 => __( 'SemiBold (600)', 'smart-coupon-popup-for-woocommerce' ),
							700 => __( 'Bold (700)', 'smart-coupon-popup-for-woocommerce' ),
							800 => __( 'ExtraBold (800)', 'smart-coupon-popup-for-woocommerce' ),
						);
						foreach ( $btn_weights as $w => $wl ) :
							?>
							<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (int) $app['btn_font_weight'], $w ); ?>><?php echo esc_html( $wl ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-close-style"><?php esc_html_e( 'Close button style (×)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<select id="scp-close-style" name="scp[appearance][close_btn_style]">
						<option value="outlined" <?php selected( $app['close_btn_style'], 'outlined' ); ?>><?php esc_html_e( 'Outlined with light surface', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="filled" <?php selected( $app['close_btn_style'], 'filled' ); ?>><?php esc_html_e( 'Filled high contrast', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="minimal" <?php selected( $app['close_btn_style'], 'minimal' ); ?>><?php esc_html_e( 'Minimal borderless', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-close-size"><?php esc_html_e( 'Close button size (36 to 52px)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-close-size" type="number" min="36" max="52" name="scp[appearance][close_btn_size]" value="<?php echo esc_attr( (int) $app['close_btn_size'] ); ?>" />
				</div>
			</div>
		</details>

		<details class="scp-accordion">
			<summary><?php esc_html_e( 'C) Typography, Container Dimensions, Shadow & Animation', 'smart-coupon-popup-for-woocommerce' ); ?></summary>
			<div class="scp-form-grid scp-accordion__body">
				<div class="scp-field-group">
					<label for="scp-font-family">
						<?php esc_html_e( 'Popup font family', 'smart-coupon-popup-for-woocommerce' ); ?>
						(<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . SCP_Admin::MENU_SLUG . '&tab=fonts' ) ); ?>"><?php esc_html_e( 'Manage Custom Fonts', 'smart-coupon-popup-for-woocommerce' ); ?></a>)
					</label>
					<select id="scp-font-family" name="scp[font_family]">
						<option value="default" <?php selected( $d['font_family'], 'default' ); ?>>
							<?php esc_html_e( 'Auto (Vazirmatn for Persian / System for English)', 'smart-coupon-popup-for-woocommerce' ); ?>
						</option>
						<?php foreach ( $fonts as $f_slug => $f_info ) : ?>
							<option value="<?php echo esc_attr( $f_slug ); ?>" <?php selected( $d['font_family'], $f_slug ); ?>>
								<?php echo esc_html( $f_info['label'] ); ?>
								<?php if ( ! empty( $f_info['formats'] ) ) : ?>
									(<?php echo esc_html( implode( ' / ', array_map( 'strtoupper', $f_info['formats'] ) ) ); ?>)
								<?php endif; ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-body-weight"><?php esc_html_e( 'Body font weight', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<select id="scp-body-weight" name="scp[font_body_weight]">
						<?php
						$body_weights = array(
							300 => __( 'Light (300)', 'smart-coupon-popup-for-woocommerce' ),
							400 => __( 'Regular (400)', 'smart-coupon-popup-for-woocommerce' ),
							500 => __( 'Medium (500)', 'smart-coupon-popup-for-woocommerce' ),
							600 => __( 'SemiBold (600)', 'smart-coupon-popup-for-woocommerce' ),
						);
						foreach ( $body_weights as $w => $w_label ) :
							?>
							<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (int) $d['font_body_weight'], $w ); ?>><?php echo esc_html( $w_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-heading-weight"><?php esc_html_e( 'Heading font weight', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<select id="scp-heading-weight" name="scp[font_heading_weight]">
						<?php
						$heading_weights = array(
							600 => __( 'SemiBold (600)', 'smart-coupon-popup-for-woocommerce' ),
							700 => __( 'Bold (700)', 'smart-coupon-popup-for-woocommerce' ),
							800 => __( 'ExtraBold (800)', 'smart-coupon-popup-for-woocommerce' ),
							900 => __( 'Black (900)', 'smart-coupon-popup-for-woocommerce' ),
						);
						foreach ( $heading_weights as $w => $w_label ) :
							?>
							<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (int) $d['font_heading_weight'], $w ); ?>><?php echo esc_html( $w_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-heading-size"><?php esc_html_e( 'Heading font size (16 to 34px)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-heading-size" type="number" min="16" max="34" name="scp[appearance][heading_size]" value="<?php echo esc_attr( (int) $app['heading_size'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-body-size"><?php esc_html_e( 'Body font size (12 to 20px)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-body-size" type="number" min="12" max="20" name="scp[appearance][body_size]" value="<?php echo esc_attr( (int) $app['body_size'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-max-width"><?php esc_html_e( 'Popup max width (360 to 1100px)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-max-width" type="number" min="360" max="1100" name="scp[appearance][max_width]" value="<?php echo esc_attr( (int) $app['max_width'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-padding"><?php esc_html_e( 'Inner padding (14 to 48px)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-padding" type="number" min="14" max="48" name="scp[appearance][padding]" value="<?php echo esc_attr( (int) $app['padding'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-spacing"><?php esc_html_e( 'Section spacing density', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<select id="scp-spacing" name="scp[appearance][spacing]">
						<option value="compact" <?php selected( $app['spacing'], 'compact' ); ?>><?php esc_html_e( 'Compact', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="normal" <?php selected( $app['spacing'], 'normal' ); ?>><?php esc_html_e( 'Normal', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="relaxed" <?php selected( $app['spacing'], 'relaxed' ); ?>><?php esc_html_e( 'Relaxed', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-border-radius"><?php esc_html_e( 'Dialog border radius (0 to 36px)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-border-radius" type="number" min="0" max="36" name="scp[appearance][border_radius]" value="<?php echo esc_attr( (int) $app['border_radius'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-border-color"><?php esc_html_e( 'Dialog border color (optional Hex)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-border-color" type="text" dir="ltr" name="scp[appearance][border_color]" value="<?php echo esc_attr( $app['border_color'] ); ?>" placeholder="<?php echo esc_attr__( 'Empty = theme default', 'smart-coupon-popup-for-woocommerce' ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-shadow-preset"><?php esc_html_e( 'Dialog shadow', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<select id="scp-shadow-preset" name="scp[appearance][shadow_preset]">
						<option value="none" <?php selected( $app['shadow_preset'], 'none' ); ?>><?php esc_html_e( 'None', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="subtle" <?php selected( $app['shadow_preset'], 'subtle' ); ?>><?php esc_html_e( 'Subtle', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="medium" <?php selected( $app['shadow_preset'], 'medium' ); ?>><?php esc_html_e( 'Medium (default)', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="strong" <?php selected( $app['shadow_preset'], 'strong' ); ?>><?php esc_html_e( 'Strong', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-anim-style"><?php esc_html_e( 'Opening animation', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<select id="scp-anim-style" name="scp[appearance][animation_style]">
						<option value="scale" <?php selected( $app['animation_style'], 'scale' ); ?>><?php esc_html_e( 'Soft scale', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="fade" <?php selected( $app['animation_style'], 'fade' ); ?>><?php esc_html_e( 'Fade', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="slide_up" <?php selected( $app['animation_style'], 'slide_up' ); ?>><?php esc_html_e( 'Slide up', 'smart-coupon-popup-for-woocommerce' ); ?></option>
						<option value="none" <?php selected( $app['animation_style'], 'none' ); ?>><?php esc_html_e( 'No animation', 'smart-coupon-popup-for-woocommerce' ); ?></option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-anim-duration"><?php esc_html_e( 'Animation duration (100 to 600ms)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-anim-duration" type="number" min="100" max="600" step="20" name="scp[appearance][animation_duration]" value="<?php echo esc_attr( (int) $app['animation_duration'] ); ?>" />
				</div>
			</div>
		</details>

		<hr class="scp-divider" />
		<h3><?php esc_html_e( '3. Global & Per-Design Content Management', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
		<p class="scp-muted-text"><?php esc_html_e( 'Global values act as defaults across every style. Any empty per-design field automatically inherits from the global value.', 'smart-coupon-popup-for-woocommerce' ); ?></p>

		<details class="scp-accordion" open>
			<summary><?php esc_html_e( 'Global Popup Content (Shared Default)', 'smart-coupon-popup-for-woocommerce' ); ?></summary>
			<div class="scp-form-grid scp-accordion__body">
				<div class="scp-field-group">
					<label for="scp-c-title"><?php esc_html_e( 'Global main title', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-title" type="text" name="scp[content][title]" value="<?php echo esc_attr( $c['title'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-subtitle"><?php esc_html_e( 'Global subtitle', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-subtitle" type="text" name="scp[content][subtitle]" value="<?php echo esc_attr( $c['subtitle'] ); ?>" />
				</div>
				<div class="scp-field-group scp-span-2">
					<label for="scp-c-desc"><?php esc_html_e( 'Global description', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<textarea id="scp-c-desc" name="scp[content][description]" rows="2"><?php echo esc_textarea( $c['description'] ); ?></textarea>
				</div>
				<div class="scp-field-group">
					<label for="scp-c-promo"><?php esc_html_e( 'Promo line above title', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-promo" type="text" name="scp[content][promo_text]" value="<?php echo esc_attr( $c['promo_text'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-btn"><?php esc_html_e( 'Primary action button text', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-btn" type="text" name="scp[content][action_button]" value="<?php echo esc_attr( $c['action_button'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-btn2"><?php esc_html_e( 'Secondary button (dismiss)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-btn2" type="text" name="scp[content][secondary_button]" value="<?php echo esc_attr( $c['secondary_button'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-email-label"><?php esc_html_e( 'Email field label', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-email-label" type="text" name="scp[content][email_label]" value="<?php echo esc_attr( $c['email_label'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-email-ph"><?php esc_html_e( 'Email placeholder', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-email-ph" type="text" dir="ltr" name="scp[content][email_placeholder]" value="<?php echo esc_attr( $c['email_placeholder'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-phone-label"><?php esc_html_e( 'Phone field label', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-phone-label" type="text" name="scp[content][phone_label]" value="<?php echo esc_attr( $c['phone_label'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-phone-ph"><?php esc_html_e( 'Phone placeholder', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-phone-ph" type="text" dir="ltr" name="scp[content][phone_placeholder]" value="<?php echo esc_attr( $c['phone_placeholder'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-suc-title"><?php esc_html_e( 'Success heading', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-suc-title" type="text" name="scp[content][success_title]" value="<?php echo esc_attr( $c['success_title'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-suc-desc"><?php esc_html_e( 'Success description', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-suc-desc" type="text" name="scp[content][success_description]" value="<?php echo esc_attr( $c['success_description'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-coupon-msg"><?php esc_html_e( 'Coupon message (variable {percent})', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-coupon-msg" type="text" name="scp[content][coupon_message]" value="<?php echo esc_attr( $c['coupon_message'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-copy-btn"><?php esc_html_e( 'Copy button text', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-copy-btn" type="text" name="scp[content][copy_button]" value="<?php echo esc_attr( $c['copy_button'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-copied"><?php esc_html_e( 'Copied confirmation message', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-copied" type="text" name="scp[content][copied_message]" value="<?php echo esc_attr( $c['copied_message'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-exp-msg"><?php esc_html_e( 'Expiration message (variable {expires})', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-exp-msg" type="text" name="scp[content][expiration_message]" value="<?php echo esc_attr( $c['expiration_message'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-loading"><?php esc_html_e( 'Loading / processing message', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-loading" type="text" name="scp[content][loading_message]" value="<?php echo esc_attr( isset( $c['loading_message'] ) ? $c['loading_message'] : '' ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-retry"><?php esc_html_e( 'Retry message', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-retry" type="text" name="scp[content][retry_message]" value="<?php echo esc_attr( isset( $c['retry_message'] ) ? $c['retry_message'] : '' ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-claimed"><?php esc_html_e( 'Duplicate claim message', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-claimed" type="text" name="scp[content][already_claimed_msg]" value="<?php echo esc_attr( $c['already_claimed_msg'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-inv-email"><?php esc_html_e( 'Invalid email message', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-inv-email" type="text" name="scp[content][invalid_email_msg]" value="<?php echo esc_attr( $c['invalid_email_msg'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-inv-phone"><?php esc_html_e( 'Invalid phone message', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-inv-phone" type="text" name="scp[content][invalid_phone_msg]" value="<?php echo esc_attr( $c['invalid_phone_msg'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-rate"><?php esc_html_e( 'Rate limit message', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-rate" type="text" name="scp[content][rate_limit_msg]" value="<?php echo esc_attr( $c['rate_limit_msg'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-err"><?php esc_html_e( 'Generic error message', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-err" type="text" name="scp[content][generic_error_msg]" value="<?php echo esc_attr( $c['generic_error_msg'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-close"><?php esc_html_e( 'Close button aria-label', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-close" type="text" name="scp[content][close_label]" value="<?php echo esc_attr( $c['close_label'] ); ?>" />
				</div>
				<div class="scp-field-group scp-span-2">
					<label for="scp-c-privacy"><?php esc_html_e( 'Privacy notice', 'smart-coupon-popup-for-woocommerce' ); ?></label>
					<input id="scp-c-privacy" type="text" name="scp[content][privacy_notice]" value="<?php echo esc_attr( $c['privacy_notice'] ); ?>" />
				</div>
			</div>
		</details>

		<div class="scp-fields-stack">
			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[content][use_per_design]" value="1" <?php checked( ! empty( $c['use_per_design'] ) ); ?> />
				<div>
					<strong><?php esc_html_e( 'Enable per-design text overrides for the active style', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
					<span><?php esc_html_e( 'When enabled, filled fields for the active design override the global defaults while empty fields keep inheriting automatically.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				</div>
			</label>
		</div>

		<!-- Style-specific dynamic content panels: only the active style is shown; others stay intact in DOM so switching never erases saved values -->
		<div class="scp-per-design-dynamic">
			<?php foreach ( $designs as $d_slug => $d_info ) : ?>
				<?php
				$pd     = isset( $c['per_design'][ $d_slug ] ) && is_array( $c['per_design'][ $d_slug ] ) ? $c['per_design'][ $d_slug ] : array();
				$fields = isset( $per_schema[ $d_slug ] ) ? $per_schema[ $d_slug ] : array();
				?>
				<div
					class="scp-style-content-panel"
					data-scp-content-panel="<?php echo esc_attr( $d_slug ); ?>"
					<?php echo $active_design !== $d_slug ? 'hidden' : ''; ?>
				>
					<div class="scp-style-content-panel__head">
						<h4>
							<?php
							printf(
								/* translators: %s: popup design name */
								esc_html__( 'Custom text for: %s', 'smart-coupon-popup-for-woocommerce' ),
								esc_html( $d_info['name'] )
							);
							?>
						</h4>
						<label class="scp-inline-check">
							<input
								type="checkbox"
								name="scp[content][per_design][<?php echo esc_attr( $d_slug ); ?>][independent_mode]"
								value="1"
								<?php checked( ! empty( $pd['independent_mode'] ) ); ?>
							/>
							<?php esc_html_e( 'Use independent text only for this style (even if global override is off)', 'smart-coupon-popup-for-woocommerce' ); ?>
						</label>
					</div>

					<div class="scp-form-grid">
						<?php foreach ( $fields as $f_key => $f_meta ) : ?>
							<?php
							$val         = isset( $pd[ $f_key ] ) ? $pd[ $f_key ] : '';
							$global_hint = isset( $c[ $f_key ] ) && is_string( $c[ $f_key ] ) && '' !== $c[ $f_key ]
								? sprintf(
									/* translators: %s: truncated global text value */
									__( 'Empty = inherit global (%s...)', 'smart-coupon-popup-for-woocommerce' ),
									mb_substr( $c[ $f_key ], 0, 36 )
								)
								: __( 'Optional', 'smart-coupon-popup-for-woocommerce' );
							$is_textarea = 'textarea' === $f_meta['type'];
							?>
							<div class="scp-field-group <?php echo $is_textarea ? 'scp-span-2' : ''; ?>">
								<label><?php echo esc_html( $f_meta['label'] ); ?></label>
								<?php if ( $is_textarea ) : ?>
									<textarea
										name="scp[content][per_design][<?php echo esc_attr( $d_slug ); ?>][<?php echo esc_attr( $f_key ); ?>]"
										rows="2"
										placeholder="<?php echo esc_attr( $global_hint ); ?>"
									><?php echo esc_textarea( $val ); ?></textarea>
								<?php else : ?>
									<input
										type="text"
										name="scp[content][per_design][<?php echo esc_attr( $d_slug ); ?>][<?php echo esc_attr( $f_key ); ?>]"
										value="<?php echo esc_attr( $val ); ?>"
										placeholder="<?php echo esc_attr( $global_hint ); ?>"
									/>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="scp-form-footer scp-form-footer--split">
			<button type="submit" class="scp-btn scp-btn--primary"><?php esc_html_e( 'Save Design & Content Settings', 'smart-coupon-popup-for-woocommerce' ); ?></button>
			<button type="button" class="scp-btn scp-btn--secondary" data-scp-open-preview="1"><?php esc_html_e( 'Preview Popup', 'smart-coupon-popup-for-woocommerce' ); ?></button>
		</div>
	</form>
</div>

<!-- Fullscreen Realistic Website Preview Overlay -->
<div
	id="scp-admin-preview-overlay"
	class="scp-admin-preview-overlay"
	dir="<?php echo esc_attr( $dir ); ?>"
	lang="<?php echo esc_attr( $lang_attr ); ?>"
	role="dialog"
	aria-modal="true"
	aria-label="<?php echo esc_attr__( 'Live popup preview on storefront mockup', 'smart-coupon-popup-for-woocommerce' ); ?>"
	hidden
>
	<div class="scp-preview-toolbar">
		<div class="scp-preview-toolbar__info">
			<strong id="scp-preview-design-badge"><?php esc_html_e( 'Popup Preview', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
			<span class="scp-preview-safe-note"><?php esc_html_e( 'Safe sandbox mode: no real coupons or claim records are created', 'smart-coupon-popup-for-woocommerce' ); ?></span>
		</div>
		<div class="scp-preview-toolbar__devices" role="group" aria-label="<?php echo esc_attr__( 'Switch preview viewport size', 'smart-coupon-popup-for-woocommerce' ); ?>">
			<button type="button" class="scp-device-btn is-active" data-scp-preview-device="desktop" aria-pressed="true"><?php esc_html_e( 'Desktop', 'smart-coupon-popup-for-woocommerce' ); ?></button>
			<button type="button" class="scp-device-btn" data-scp-preview-device="tablet" aria-pressed="false"><?php esc_html_e( 'Tablet (768px)', 'smart-coupon-popup-for-woocommerce' ); ?></button>
			<button type="button" class="scp-device-btn" data-scp-preview-device="mobile" aria-pressed="false"><?php esc_html_e( 'Mobile (375px)', 'smart-coupon-popup-for-woocommerce' ); ?></button>
		</div>
		<button type="button" class="scp-btn scp-btn--secondary scp-btn--sm" id="scp-close-full-preview"><?php esc_html_e( 'Close Preview', 'smart-coupon-popup-for-woocommerce' ); ?></button>
	</div>

	<div class="scp-preview-viewport scp-preview-viewport--desktop" id="scp-preview-viewport">
		<!-- Realistic Storefront Background Mock -->
		<div class="scp-mock-storefront" aria-hidden="true">
			<div class="scp-mock-nav">
				<span class="scp-mock-brand"><?php esc_html_e( 'Sample WooCommerce Store (Simulated Preview Background)', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				<div class="scp-mock-links">
					<span><?php esc_html_e( 'Home', 'smart-coupon-popup-for-woocommerce' ); ?></span>
					<span><?php esc_html_e( 'Shop', 'smart-coupon-popup-for-woocommerce' ); ?></span>
					<span><?php esc_html_e( 'Cart', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				</div>
			</div>
			<div class="scp-mock-hero">
				<div class="scp-mock-line scp-mock-line--lg"></div>
				<div class="scp-mock-line scp-mock-line--md"></div>
			</div>
			<div class="scp-mock-grid">
				<div class="scp-mock-product"></div>
				<div class="scp-mock-product"></div>
				<div class="scp-mock-product"></div>
			</div>
		</div>

		<!-- Real Popup Stage Inside Preview Viewport -->
		<div id="scp-preview-stage" class="scp-preview-overlay-stage">
			<div class="scp-loading-state"><?php esc_html_e( 'Preparing preview...', 'smart-coupon-popup-for-woocommerce' ); ?></div>
		</div>
	</div>
</div>
