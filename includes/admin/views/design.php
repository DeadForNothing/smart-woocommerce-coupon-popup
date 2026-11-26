<?php
/**
 * Admin View: Popup Design, Global Customization, Content Inheritance & Fullscreen Live Preview
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$d              = $settings['design'];
$c              = $d['content'];
$def_app        = SCP_Settings::get_default_appearance();
$app            = isset( $d['appearance'] ) && is_array( $d['appearance'] ) ? array_merge( $def_app, $d['appearance'] ) : $def_app;
$designs        = SCP_Settings::get_designs();
$fonts          = SCP_Fonts::get_families();
$per_schema     = SCP_Settings::get_per_design_field_schema();
$active_design  = $d['active_design'];

$thumbnails = array(
	'lucky_wheel'     => '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true"><circle cx="24" cy="24" r="19" fill="#F3ECE0" stroke="#18181B" stroke-width="2.5"/><path d="M24 5 L24 24 L43 24 A19 19 0 0 0 24 5 Z" fill="#1F4E5F"/><path d="M24 43 L24 24 L5 24 A19 19 0 0 0 24 43 Z" fill="#B93822"/><circle cx="24" cy="24" r="4.5" fill="#FFFFFF" stroke="#18181B" stroke-width="2"/></svg>',
	'mystery_reveal'  => '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true"><rect x="6" y="10" width="36" height="28" rx="5" fill="#FFFFFF" stroke="#18181B" stroke-width="2.5"/><circle cx="24" cy="24" r="9" fill="#B93822"/><text x="24" y="28" text-anchor="middle" fill="#FFFFFF" font-size="11" font-weight="700">؟</text></svg>',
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
			<h2>طراحی، ظاهر، فونت و مدیریت محتوای پاپ‌آپ</h2>
			<p>از میان هشت طراحی تعاملی انتخاب کنید، ظاهر کلی را شخصی‌سازی کنید و پیش‌نمایش واقعی را روی نمای فروشگاه ببینید.</p>
		</div>
		<div class="scp-design-topbar__actions">
			<button type="button" class="scp-btn scp-btn--preview-cta" id="scp-open-full-preview">
				پیشنمایش پاپآپ
			</button>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-scp-confirm-appearance-reset="1">
				<input type="hidden" name="action" value="scp_reset_appearance" />
				<?php wp_nonce_field( 'scp_reset_appearance_nonce' ); ?>
				<button type="submit" class="scp-btn scp-btn--secondary">بازگردانی ظاهر پیش‌فرض</button>
			</form>
		</div>
	</div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card" id="scp-design-form">
		<input type="hidden" name="action" value="scp_save_settings" />
		<input type="hidden" name="scp_section" value="design" />
		<?php wp_nonce_field( 'scp_save_settings_nonce' ); ?>

		<h3>۱. انتخاب سبک پاپ‌آپ (۸ طراحی تعاملی)</h3>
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
		<h3>۲. تنظیمات کلی ظاهر پاپ‌آپ (اختیاری)</h3>
		<p class="scp-muted-text">در صورت خالی گذاشتن فیلدهای رنگ سفارشی، رنگ‌های استاندارد حالت روشن یا تاریک به صورت خودکار اعمال می‌شوند.</p>

		<details class="scp-accordion" open>
			<summary>الف) رنگ‌ها، پس‌زمینه و لایه محو (Backdrop)</summary>
			<div class="scp-form-grid scp-accordion__body">
				<div class="scp-field-group">
					<label for="scp-theme-mode">حالت رنگ پیش‌فرض</label>
					<select id="scp-theme-mode" name="scp[theme_mode]">
						<option value="light" <?php selected( $d['theme_mode'], 'light' ); ?>>حالت روشن (Light Mode)</option>
						<option value="dark" <?php selected( $d['theme_mode'], 'dark' ); ?>>حالت تاریک (Dark Mode)</option>
						<option value="auto" <?php selected( $d['theme_mode'], 'auto' ); ?>>خودکار (هماهنگ با سیستم کاربر)</option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-accent-color">رنگ تاکیدی اصلی</label>
					<input id="scp-accent-color" type="color" name="scp[accent_color]" value="<?php echo esc_attr( $d['accent_color'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-bg-type">نوع پس‌زمینه پاپ‌آپ</label>
					<select id="scp-bg-type" name="scp[appearance][bg_type]">
						<option value="solid" <?php selected( $app['bg_type'], 'solid' ); ?>>رنگ ساده یا پیش‌فرض تم</option>
						<option value="gradient" <?php selected( $app['bg_type'], 'gradient' ); ?>>گرادیانت خطی (Gradient)</option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-bg-color">رنگ پس‌زمینه سفارشی (اختیاری، کد Hex)</label>
					<input id="scp-bg-color" type="text" dir="ltr" name="scp[appearance][bg_color]" value="<?php echo esc_attr( $app['bg_color'] ); ?>" placeholder="خالی = پیش‌فرض تم (مثلاً #FAF8F5)" />
				</div>

				<div class="scp-field-group">
					<label for="scp-grad-start">رنگ شروع گرادیانت</label>
					<input id="scp-grad-start" type="color" name="scp[appearance][bg_gradient_start]" value="<?php echo esc_attr( $app['bg_gradient_start'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-grad-end">رنگ پایان گرادیانت</label>
					<input id="scp-grad-end" type="color" name="scp[appearance][bg_gradient_end]" value="<?php echo esc_attr( $app['bg_gradient_end'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-grad-angle">زاویه گرادیانت (۰ تا ۳۶۰ درجه)</label>
					<input id="scp-grad-angle" type="number" min="0" max="360" name="scp[appearance][bg_gradient_angle]" value="<?php echo esc_attr( (int) $app['bg_gradient_angle'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-bg-image">نشانی تصویر پس‌زمینه پاپ‌آپ (اختیاری)</label>
					<input id="scp-bg-image" type="text" dir="ltr" name="scp[appearance][bg_image_url]" value="<?php echo esc_attr( $app['bg_image_url'] ); ?>" placeholder="https://example.com/bg.jpg" />
				</div>

				<div class="scp-field-group">
					<label for="scp-text-color">رنگ متن اصلی (اختیاری، Hex)</label>
					<input id="scp-text-color" type="text" dir="ltr" name="scp[appearance][text_color]" value="<?php echo esc_attr( $app['text_color'] ); ?>" placeholder="خالی = پیش‌فرض تم" />
				</div>

				<div class="scp-field-group">
					<label for="scp-sec-text-color">رنگ متن فرعی (اختیاری، Hex)</label>
					<input id="scp-sec-text-color" type="text" dir="ltr" name="scp[appearance][secondary_text_color]" value="<?php echo esc_attr( $app['secondary_text_color'] ); ?>" placeholder="خالی = پیش‌فرض تم" />
				</div>

				<div class="scp-field-group">
					<label for="scp-bd-color">رنگ پس‌زمینه محو پشت پاپ‌آپ (Backdrop)</label>
					<input id="scp-bd-color" type="color" name="scp[appearance][backdrop_color]" value="<?php echo esc_attr( $app['backdrop_color'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-bd-opacity">شفافیت پس‌زمینه محو (۰ تا ۹۵ درصد)</label>
					<input id="scp-bd-opacity" type="number" min="0" max="95" name="scp[appearance][backdrop_opacity]" value="<?php echo esc_attr( (int) $app['backdrop_opacity'] ); ?>" />
				</div>
			</div>
		</details>

		<details class="scp-accordion">
			<summary>ب) استایل دکمه‌ها و دکمه بستن (ایزوله در برابر تداخل قالب)</summary>
			<div class="scp-form-grid scp-accordion__body">
				<div class="scp-field-group">
					<label for="scp-pbtn-bg">رنگ پس‌زمینه دکمه اصلی (خالی = رنگ تاکیدی)</label>
					<input id="scp-pbtn-bg" type="text" dir="ltr" name="scp[appearance][primary_btn_bg]" value="<?php echo esc_attr( $app['primary_btn_bg'] ); ?>" placeholder="#B93822" />
				</div>

				<div class="scp-field-group">
					<label for="scp-pbtn-fg">رنگ متن دکمه اصلی</label>
					<input id="scp-pbtn-fg" type="color" name="scp[appearance][primary_btn_text]" value="<?php echo esc_attr( $app['primary_btn_text'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-pbtn-hover">رنگ پس‌زمینه دکمه اصلی در هاور (اختیاری، Hex)</label>
					<input id="scp-pbtn-hover" type="text" dir="ltr" name="scp[appearance][primary_btn_hover_bg]" value="<?php echo esc_attr( $app['primary_btn_hover_bg'] ); ?>" placeholder="خالی = خودکار" />
				</div>

				<div class="scp-field-group">
					<label for="scp-sbtn-bg">پس‌زمینه دکمه ثانویه (transparent یا Hex)</label>
					<input id="scp-sbtn-bg" type="text" dir="ltr" name="scp[appearance][secondary_btn_bg]" value="<?php echo esc_attr( $app['secondary_btn_bg'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-sbtn-fg">رنگ متن دکمه ثانویه (اختیاری، Hex)</label>
					<input id="scp-sbtn-fg" type="text" dir="ltr" name="scp[appearance][secondary_btn_text]" value="<?php echo esc_attr( $app['secondary_btn_text'] ); ?>" placeholder="خالی = پیش‌فرض تم" />
				</div>

				<div class="scp-field-group">
					<label for="scp-btn-border">رنگ کادر دکمه‌ها (اختیاری، Hex)</label>
					<input id="scp-btn-border" type="text" dir="ltr" name="scp[appearance][btn_border_color]" value="<?php echo esc_attr( $app['btn_border_color'] ); ?>" placeholder="خالی = بدون کادر" />
				</div>

				<div class="scp-field-group">
					<label for="scp-btn-radius">گردی گوشه دکمه‌ها (۰ تا ۳۲ پیکسل)</label>
					<input id="scp-btn-radius" type="number" min="0" max="32" name="scp[appearance][btn_border_radius]" value="<?php echo esc_attr( (int) $app['btn_border_radius'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-btn-size">اندازه دکمه‌ها</label>
					<select id="scp-btn-size" name="scp[appearance][btn_size]">
						<option value="sm" <?php selected( $app['btn_size'], 'sm' ); ?>>کوچک</option>
						<option value="md" <?php selected( $app['btn_size'], 'md' ); ?>>متوسط (استاندارد)</option>
						<option value="lg" <?php selected( $app['btn_size'], 'lg' ); ?>>بزرگ</option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-btn-weight">وزن فونت دکمه‌ها</label>
					<select id="scp-btn-weight" name="scp[appearance][btn_font_weight]">
						<?php foreach ( array( 400 => 'معمولی (400)', 500 => 'متوسط (500)', 600 => 'نیمه‌ضخیم (600)', 700 => 'ضخیم (700)', 800 => 'خیلی ضخیم (800)' ) as $w => $wl ) : ?>
							<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (int) $app['btn_font_weight'], $w ); ?>><?php echo esc_html( $wl ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-close-style">ظاهر دکمه بستن (×)</label>
					<select id="scp-close-style" name="scp[appearance][close_btn_style]">
						<option value="outlined" <?php selected( $app['close_btn_style'], 'outlined' ); ?>>حاشیه‌دار با پس‌زمینه روشن</option>
						<option value="filled" <?php selected( $app['close_btn_style'], 'filled' ); ?>>توپر با کنتراست بالا</option>
						<option value="minimal" <?php selected( $app['close_btn_style'], 'minimal' ); ?>>مینیمال بدون کادر</option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-close-size">اندازه دکمه بستن (۳۶ تا ۵۲ پیکسل)</label>
					<input id="scp-close-size" type="number" min="36" max="52" name="scp[appearance][close_btn_size]" value="<?php echo esc_attr( (int) $app['close_btn_size'] ); ?>" />
				</div>
			</div>
		</details>

		<details class="scp-accordion">
			<summary>ج) تایپوگرافی، ابعاد کادر، سایه و انیمیشن</summary>
			<div class="scp-form-grid scp-accordion__body">
				<div class="scp-field-group">
					<label for="scp-font-family">فونت فارسی پاپ‌آپ (بارگذاری محلی)</label>
					<select id="scp-font-family" name="scp[font_family]">
						<?php foreach ( $fonts as $f_slug => $f_info ) : ?>
							<option value="<?php echo esc_attr( $f_slug ); ?>" <?php selected( $d['font_family'], $f_slug ); ?>>
								<?php echo esc_html( $f_info['label'] ); ?> (<?php echo esc_html( implode( ' / ', array_map( 'strtoupper', $f_info['formats'] ) ) ); ?>)
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-body-weight">وزن متن بدنه</label>
					<select id="scp-body-weight" name="scp[font_body_weight]">
						<?php foreach ( array( 300 => 'سبک (300)', 400 => 'معمولی (400)', 500 => 'متوسط (500)', 600 => 'نیمه‌ضخیم (600)' ) as $w => $w_label ) : ?>
							<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (int) $d['font_body_weight'], $w ); ?>><?php echo esc_html( $w_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-heading-weight">وزن تیترها</label>
					<select id="scp-heading-weight" name="scp[font_heading_weight]">
						<?php foreach ( array( 600 => 'نیمه‌ضخیم (600)', 700 => 'ضخیم (700)', 800 => 'خیلی ضخیم (800)', 900 => 'سیاه (900)' ) as $w => $w_label ) : ?>
							<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (int) $d['font_heading_weight'], $w ); ?>><?php echo esc_html( $w_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-heading-size">اندازه فونت تیتر (۱۶ تا ۳۴ پیکسل)</label>
					<input id="scp-heading-size" type="number" min="16" max="34" name="scp[appearance][heading_size]" value="<?php echo esc_attr( (int) $app['heading_size'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-body-size">اندازه فونت متن (۱۲ تا ۲۰ پیکسل)</label>
					<input id="scp-body-size" type="number" min="12" max="20" name="scp[appearance][body_size]" value="<?php echo esc_attr( (int) $app['body_size'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-max-width">حداکثر عرض پاپ‌آپ (۳۶۰ تا ۱۱۰۰ پیکسل)</label>
					<input id="scp-max-width" type="number" min="360" max="1100" name="scp[appearance][max_width]" value="<?php echo esc_attr( (int) $app['max_width'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-padding">فاصله داخلی لبه‌ها (۱۴ تا ۴۸ پیکسل)</label>
					<input id="scp-padding" type="number" min="14" max="48" name="scp[appearance][padding]" value="<?php echo esc_attr( (int) $app['padding'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-spacing">تراکم فاصله بین بخش‌ها</label>
					<select id="scp-spacing" name="scp[appearance][spacing]">
						<option value="compact" <?php selected( $app['spacing'], 'compact' ); ?>>فشرده</option>
						<option value="normal" <?php selected( $app['spacing'], 'normal' ); ?>>متعادل</option>
						<option value="relaxed" <?php selected( $app['spacing'], 'relaxed' ); ?>>باز و جادار</option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-border-radius">گردی گوشه پنجره پاپ‌آپ (۰ تا ۳۶ پیکسل)</label>
					<input id="scp-border-radius" type="number" min="0" max="36" name="scp[appearance][border_radius]" value="<?php echo esc_attr( (int) $app['border_radius'] ); ?>" />
				</div>

				<div class="scp-field-group">
					<label for="scp-border-color">رنگ کادر پنجره (اختیاری، Hex)</label>
					<input id="scp-border-color" type="text" dir="ltr" name="scp[appearance][border_color]" value="<?php echo esc_attr( $app['border_color'] ); ?>" placeholder="خالی = پیش‌فرض تم" />
				</div>

				<div class="scp-field-group">
					<label for="scp-shadow-preset">سایه پنجره پاپ‌آپ</label>
					<select id="scp-shadow-preset" name="scp[appearance][shadow_preset]">
						<option value="none" <?php selected( $app['shadow_preset'], 'none' ); ?>>بدون سایه</option>
						<option value="subtle" <?php selected( $app['shadow_preset'], 'subtle' ); ?>>ملایم</option>
						<option value="medium" <?php selected( $app['shadow_preset'], 'medium' ); ?>>متوسط (پیش‌فرض)</option>
						<option value="strong" <?php selected( $app['shadow_preset'], 'strong' ); ?>>عمیق و برجسته</option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-anim-style">انیمیشن باز شدن پاپ‌آپ</label>
					<select id="scp-anim-style" name="scp[appearance][animation_style]">
						<option value="scale" <?php selected( $app['animation_style'], 'scale' ); ?>>بزرگ‌نمایی نرم (Scale)</option>
						<option value="fade" <?php selected( $app['animation_style'], 'fade' ); ?>>محو شدن ساده (Fade)</option>
						<option value="slide_up" <?php selected( $app['animation_style'], 'slide_up' ); ?>>حرکت از پایین (Slide Up)</option>
						<option value="none" <?php selected( $app['animation_style'], 'none' ); ?>>بدون انیمیشن</option>
					</select>
				</div>

				<div class="scp-field-group">
					<label for="scp-anim-duration">مدت انیمیشن (۱۰۰ تا ۶۰۰ میلی‌ثانیه)</label>
					<input id="scp-anim-duration" type="number" min="100" max="600" step="20" name="scp[appearance][animation_duration]" value="<?php echo esc_attr( (int) $app['animation_duration'] ); ?>" />
				</div>
			</div>
		</details>

		<hr class="scp-divider" />
		<h3>۳. مدیریت محتوای سراسری و اختصاصی</h3>
		<p class="scp-muted-text">مقادیر سراسری به عنوان پیش‌فرض در تمام سبک‌ها استفاده می‌شوند. در بخش اختصاصی هر طراحی، هر فیلدی را خالی بگذارید به صورت خودکار از مقدار سراسری ارث‌بری می‌کند.</p>

		<details class="scp-accordion" open>
			<summary>محتوای سراسری پاپ‌آپ (پیش‌فرض مشترک همه طراحی‌ها)</summary>
			<div class="scp-form-grid scp-accordion__body">
				<div class="scp-field-group">
					<label for="scp-c-title">عنوان اصلی سراسری</label>
					<input id="scp-c-title" type="text" name="scp[content][title]" value="<?php echo esc_attr( $c['title'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-subtitle">زیرعنوان سراسری</label>
					<input id="scp-c-subtitle" type="text" name="scp[content][subtitle]" value="<?php echo esc_attr( $c['subtitle'] ); ?>" />
				</div>
				<div class="scp-field-group scp-span-2">
					<label for="scp-c-desc">توضیحات سراسری</label>
					<textarea id="scp-c-desc" name="scp[content][description]" rows="2"><?php echo esc_textarea( $c['description'] ); ?></textarea>
				</div>
				<div class="scp-field-group">
					<label for="scp-c-promo">متن معرفی / تبلیغاتی بالای تیتر</label>
					<input id="scp-c-promo" type="text" name="scp[content][promo_text]" value="<?php echo esc_attr( $c['promo_text'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-btn">متن دکمه اقدام اصلی</label>
					<input id="scp-c-btn" type="text" name="scp[content][action_button]" value="<?php echo esc_attr( $c['action_button'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-btn2">متن دکمه ثانویه (انصراف)</label>
					<input id="scp-c-btn2" type="text" name="scp[content][secondary_button]" value="<?php echo esc_attr( $c['secondary_button'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-email-label">برچسب فیلد ایمیل</label>
					<input id="scp-c-email-label" type="text" name="scp[content][email_label]" value="<?php echo esc_attr( $c['email_label'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-email-ph">متن راهنمای فیلد ایمیل</label>
					<input id="scp-c-email-ph" type="text" dir="ltr" name="scp[content][email_placeholder]" value="<?php echo esc_attr( $c['email_placeholder'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-phone-label">برچسب فیلد موبایل</label>
					<input id="scp-c-phone-label" type="text" name="scp[content][phone_label]" value="<?php echo esc_attr( $c['phone_label'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-phone-ph">متن راهنمای موبایل</label>
					<input id="scp-c-phone-ph" type="text" dir="ltr" name="scp[content][phone_placeholder]" value="<?php echo esc_attr( $c['phone_placeholder'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-suc-title">عنوان پیام موفقیت</label>
					<input id="scp-c-suc-title" type="text" name="scp[content][success_title]" value="<?php echo esc_attr( $c['success_title'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-suc-desc">توضیح پیام موفقیت</label>
					<input id="scp-c-suc-desc" type="text" name="scp[content][success_description]" value="<?php echo esc_attr( $c['success_description'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-coupon-msg">پیام معرفی کد تخفیف (متغیر <code>{percent}</code>)</label>
					<input id="scp-c-coupon-msg" type="text" name="scp[content][coupon_message]" value="<?php echo esc_attr( $c['coupon_message'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-copy-btn">متن دکمه کپی کد</label>
					<input id="scp-c-copy-btn" type="text" name="scp[content][copy_button]" value="<?php echo esc_attr( $c['copy_button'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-copied">پیام پس از کپی شدن</label>
					<input id="scp-c-copied" type="text" name="scp[content][copied_message]" value="<?php echo esc_attr( $c['copied_message'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-exp-msg">پیام انقضا (متغیر <code>{expires}</code>)</label>
					<input id="scp-c-exp-msg" type="text" name="scp[content][expiration_message]" value="<?php echo esc_attr( $c['expiration_message'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-loading">پیام در حال پردازش / بارگذاری</label>
					<input id="scp-c-loading" type="text" name="scp[content][loading_message]" value="<?php echo esc_attr( isset( $c['loading_message'] ) ? $c['loading_message'] : '' ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-retry">پیام تلاش مجدد</label>
					<input id="scp-c-retry" type="text" name="scp[content][retry_message]" value="<?php echo esc_attr( isset( $c['retry_message'] ) ? $c['retry_message'] : '' ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-claimed">پیام دریافت تکراری</label>
					<input id="scp-c-claimed" type="text" name="scp[content][already_claimed_msg]" value="<?php echo esc_attr( $c['already_claimed_msg'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-inv-email">پیام خطای ایمیل نامعتبر</label>
					<input id="scp-c-inv-email" type="text" name="scp[content][invalid_email_msg]" value="<?php echo esc_attr( $c['invalid_email_msg'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-inv-phone">پیام خطای موبایل نامعتبر</label>
					<input id="scp-c-inv-phone" type="text" name="scp[content][invalid_phone_msg]" value="<?php echo esc_attr( $c['invalid_phone_msg'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-rate">پیام محدودیت نرخ درخواست</label>
					<input id="scp-c-rate" type="text" name="scp[content][rate_limit_msg]" value="<?php echo esc_attr( $c['rate_limit_msg'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-err">پیام خطای عمومی</label>
					<input id="scp-c-err" type="text" name="scp[content][generic_error_msg]" value="<?php echo esc_attr( $c['generic_error_msg'] ); ?>" />
				</div>
				<div class="scp-field-group">
					<label for="scp-c-close">برچسب دسترس‌پذیری دکمه بستن</label>
					<input id="scp-c-close" type="text" name="scp[content][close_label]" value="<?php echo esc_attr( $c['close_label'] ); ?>" />
				</div>
				<div class="scp-field-group scp-span-2">
					<label for="scp-c-privacy">اعلان حریم خصوصی</label>
					<input id="scp-c-privacy" type="text" name="scp[content][privacy_notice]" value="<?php echo esc_attr( $c['privacy_notice'] ); ?>" />
				</div>
			</div>
		</details>

		<div class="scp-fields-stack">
			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[content][use_per_design]" value="1" <?php checked( ! empty( $c['use_per_design'] ) ); ?> />
				<div>
					<strong>فعال‌سازی بازنویسی اختصاصی متن برای طراحی انتخاب‌شده</strong>
					<span>هنگام فعال بودن، فیلدهای پرشده برای طراحی فعال جایگزین متن سراسری می‌شوند و فیلدهای خالی همچنان از محتوای سراسری ارث‌بری می‌کنند.</span>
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
						<h4>متن اختصاصی سبک: <?php echo esc_html( $d_info['name'] ); ?></h4>
						<label class="scp-inline-check">
							<input
								type="checkbox"
								name="scp[content][per_design][<?php echo esc_attr( $d_slug ); ?>][independent_mode]"
								value="1"
								<?php checked( ! empty( $pd['independent_mode'] ) ); ?>
							/>
							استفاده مستقل فقط برای این طراحی (حتی در صورت خاموش بودن گزینه سراسری)
						</label>
					</div>

					<div class="scp-form-grid">
						<?php foreach ( $fields as $f_key => $f_meta ) : ?>
							<?php
							$val         = isset( $pd[ $f_key ] ) ? $pd[ $f_key ] : '';
							$global_hint = isset( $c[ $f_key ] ) && is_string( $c[ $f_key ] ) && '' !== $c[ $f_key ]
								? 'خالی = ارث‌بری از سراسری (' . mb_substr( $c[ $f_key ], 0, 36 ) . '...)'
								: 'اختیاری';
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
			<button type="submit" class="scp-btn scp-btn--primary">ذخیره تنظیمات طراحی و محتوا</button>
			<button type="button" class="scp-btn scp-btn--secondary" data-scp-open-preview="1">پیشنمایش پاپآپ</button>
		</div>
	</form>
</div>

<!-- Fullscreen Realistic Website Preview Overlay -->
<div
	id="scp-admin-preview-overlay"
	class="scp-admin-preview-overlay"
	dir="rtl"
	lang="fa"
	role="dialog"
	aria-modal="true"
	aria-label="پیشنمایش زنده پاپ‌آپ روی نمای فروشگاه"
	hidden
>
	<div class="scp-preview-toolbar">
		<div class="scp-preview-toolbar__info">
			<strong id="scp-preview-design-badge">پیش‌نمایش پاپ‌آپ</strong>
			<span class="scp-preview-safe-note">حالت آزمایشی ایمن: هیچ کوپن یا سابقه واقعی ایجاد نمی‌شود</span>
		</div>
		<div class="scp-preview-toolbar__devices" role="group" aria-label="تغییر اندازه نمایشگر پیش‌نمایش">
			<button type="button" class="scp-device-btn is-active" data-scp-preview-device="desktop" aria-pressed="true">دسکتاپ</button>
			<button type="button" class="scp-device-btn" data-scp-preview-device="tablet" aria-pressed="false">تبلت (768px)</button>
			<button type="button" class="scp-device-btn" data-scp-preview-device="mobile" aria-pressed="false">موبایل (375px)</button>
		</div>
		<button type="button" class="scp-btn scp-btn--secondary scp-btn--sm" id="scp-close-full-preview">بستن پیش‌نمایش</button>
	</div>

	<div class="scp-preview-viewport scp-preview-viewport--desktop" id="scp-preview-viewport">
		<!-- Realistic Storefront Background Mock -->
		<div class="scp-mock-storefront" aria-hidden="true">
			<div class="scp-mock-nav">
				<span class="scp-mock-brand">فروشگاه نمونه ووکامرس (نمای شبیه‌سازی‌شده برای پیش‌نمایش)</span>
				<div class="scp-mock-links">
					<span>صفحه اصلی</span>
					<span>فروشگاه</span>
					<span>سبد خرید</span>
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
			<div class="scp-loading-state">در حال آماده‌سازی پیش‌نمایش...</div>
		</div>
	</div>
</div>
