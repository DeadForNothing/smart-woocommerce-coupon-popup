<?php
/**
 * Admin View: Popup Design, Theme, Fonts, Content Customization, and Live Preview
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$d       = $settings['design'];
$c       = $d['content'];
$designs = SCP_Settings::get_designs();
$fonts   = SCP_Fonts::get_families();
?>
<div class="scp-design-workspace">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card">
		<input type="hidden" name="action" value="scp_save_settings" />
		<input type="hidden" name="scp_section" value="design" />
		<?php wp_nonce_field( 'scp_save_settings_nonce' ); ?>

		<div class="scp-card__head">
			<h2>طراحی، ظاهر، فونت و متن‌های پاپ‌آپ</h2>
			<p>یکی از پنج تجربه تعاملی متمایز را انتخاب کرده و پیش‌نمایش زنده را بدون صدور کوپن واقعی بررسی کنید.</p>
		</div>

		<h3>۱. انتخاب طراحی پاپ‌آپ</h3>
		<div class="scp-design-selector">
			<?php foreach ( $designs as $slug => $info ) : ?>
				<label class="scp-design-option">
					<input
						type="radio"
						name="scp[active_design]"
						value="<?php echo esc_attr( $slug ); ?>"
						<?php checked( $d['active_design'], $slug ); ?>
						data-scp-preview-trigger="design"
					/>
					<div class="scp-design-option__body">
						<strong><?php echo esc_html( $info['name'] ); ?></strong>
						<span><?php echo esc_html( $info['description'] ); ?></span>
					</div>
				</label>
			<?php endforeach; ?>
		</div>

		<div class="scp-form-grid">
			<div class="scp-field-group">
				<label for="scp-theme-mode">حالت رنگ پیش‌فرض</label>
				<select id="scp-theme-mode" name="scp[theme_mode]" data-scp-preview-trigger="theme">
					<option value="light" <?php selected( $d['theme_mode'], 'light' ); ?>>حالت روشن (Light Mode)</option>
					<option value="dark" <?php selected( $d['theme_mode'], 'dark' ); ?>>حالت تاریک (Dark Mode)</option>
					<option value="auto" <?php selected( $d['theme_mode'], 'auto' ); ?>>خودکار (هماهنگ با سیستم کاربر)</option>
				</select>
			</div>

			<div class="scp-field-group">
				<label for="scp-accent-color">رنگ تاکیدی اصلی</label>
				<input id="scp-accent-color" type="color" name="scp[accent_color]" value="<?php echo esc_attr( $d['accent_color'] ); ?>" data-scp-preview-trigger="accent" />
			</div>

			<div class="scp-field-group">
				<label for="scp-font-family">فونت فارسی پاپ‌آپ (بارگذاری محلی)</label>
				<select id="scp-font-family" name="scp[font_family]" data-scp-preview-trigger="font">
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
		</div>

		<hr class="scp-divider" />
		<h3>۲. مدیریت کامل محتوای متنی پاپ‌آپ</h3>

		<div class="scp-form-grid">
			<div class="scp-field-group">
				<label for="scp-c-title">عنوان اصلی پاپ‌آپ (عمومی)</label>
				<input id="scp-c-title" type="text" name="scp[content][title]" value="<?php echo esc_attr( $c['title'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-c-subtitle">زیرعنوان</label>
				<input id="scp-c-subtitle" type="text" name="scp[content][subtitle]" value="<?php echo esc_attr( $c['subtitle'] ); ?>" />
			</div>
			<div class="scp-field-group scp-span-2">
				<label for="scp-c-desc">توضیحات</label>
				<textarea id="scp-c-desc" name="scp[content][description]" rows="2"><?php echo esc_textarea( $c['description'] ); ?></textarea>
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
				<label for="scp-c-btn">متن دکمه اصلی</label>
				<input id="scp-c-btn" type="text" name="scp[content][action_button]" value="<?php echo esc_attr( $c['action_button'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-c-btn2">متن دکمه ثانویه (انصراف)</label>
				<input id="scp-c-btn2" type="text" name="scp[content][secondary_button]" value="<?php echo esc_attr( $c['secondary_button'] ); ?>" />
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
				<label for="scp-c-coupon-msg">پیام نمایش کد (متغیر <code>{percent}</code>)</label>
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
				<label for="scp-c-close">متن دسترس‌پذیر دکمه بستن</label>
				<input id="scp-c-close" type="text" name="scp[content][close_label]" value="<?php echo esc_attr( $c['close_label'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-c-promo">متن تبلیغاتی بالای تیتر (اختیاری)</label>
				<input id="scp-c-promo" type="text" name="scp[content][promo_text]" value="<?php echo esc_attr( $c['promo_text'] ); ?>" />
			</div>
			<div class="scp-field-group scp-span-2">
				<label for="scp-c-privacy">اعلان حریم خصوصی</label>
				<input id="scp-c-privacy" type="text" name="scp[content][privacy_notice]" value="<?php echo esc_attr( $c['privacy_notice'] ); ?>" />
			</div>
		</div>

		<hr class="scp-divider" />
		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[content][use_per_design]" value="1" <?php checked( ! empty( $c['use_per_design'] ) ); ?> />
			<div>
				<strong>استفاده از متن اختصاصی برای هر طراحی پاپ‌آپ</strong>
				<span>هنگام فعال بودن، عنوان و دکمه متناسب با طراحی انتخاب‌شده (مثلاً چرخاندن گردونه یا خراشیدن کارت) جایگزین متن عمومی می‌شود.</span>
			</div>
		</label>

		<div class="scp-per-design-list">
			<?php foreach ( $designs as $d_slug => $d_info ) : ?>
				<?php $pd = isset( $c['per_design'][ $d_slug ] ) ? $c['per_design'][ $d_slug ] : array(); ?>
				<details class="scp-accordion">
					<summary>متن اختصاصی طراحی: <?php echo esc_html( $d_info['name'] ); ?></summary>
					<div class="scp-form-grid scp-accordion__body">
						<div class="scp-field-group">
							<label>عنوان</label>
							<input type="text" name="scp[content][per_design][<?php echo esc_attr( $d_slug ); ?>][title]" value="<?php echo esc_attr( isset( $pd['title'] ) ? $pd['title'] : '' ); ?>" />
						</div>
						<div class="scp-field-group">
							<label>زیرعنوان</label>
							<input type="text" name="scp[content][per_design][<?php echo esc_attr( $d_slug ); ?>][subtitle]" value="<?php echo esc_attr( isset( $pd['subtitle'] ) ? $pd['subtitle'] : '' ); ?>" />
						</div>
						<div class="scp-field-group scp-span-2">
							<label>توضیحات</label>
							<input type="text" name="scp[content][per_design][<?php echo esc_attr( $d_slug ); ?>][description]" value="<?php echo esc_attr( isset( $pd['description'] ) ? $pd['description'] : '' ); ?>" />
						</div>
						<div class="scp-field-group">
							<label>متن دکمه اصلی</label>
							<input type="text" name="scp[content][per_design][<?php echo esc_attr( $d_slug ); ?>][action_button]" value="<?php echo esc_attr( isset( $pd['action_button'] ) ? $pd['action_button'] : '' ); ?>" />
						</div>
						<div class="scp-field-group">
							<label>متن تبلیغاتی</label>
							<input type="text" name="scp[content][per_design][<?php echo esc_attr( $d_slug ); ?>][promo_text]" value="<?php echo esc_attr( isset( $pd['promo_text'] ) ? $pd['promo_text'] : '' ); ?>" />
						</div>
					</div>
				</details>
			<?php endforeach; ?>
		</div>

		<div class="scp-form-footer">
			<button type="submit" class="scp-btn scp-btn--primary">ذخیره طراحی و محتوا</button>
		</div>
	</form>

	<!-- Live Interactive Preview Box -->
	<div class="scp-card scp-preview-card">
		<div class="scp-card__head">
			<div>
				<h3>پیش‌نمایش زنده و تعاملی پاپ‌آپ (بدون ساخت کوپن واقعی)</h3>
				<p>تغییر طراحی، تم روشن/تاریک و فونت را بلافاصله آزمایش کنید و تعامل هر طراحی را تست نمایید.</p>
			</div>
			<button type="button" class="scp-btn scp-btn--secondary" id="scp-refresh-preview">بروزرسانی پیش‌نمایش</button>
		</div>
		<div id="scp-preview-stage" class="scp-preview-stage">
			<div class="scp-loading-state">در حال آماده‌سازی پیش‌نمایش...</div>
		</div>
	</div>
</div>
