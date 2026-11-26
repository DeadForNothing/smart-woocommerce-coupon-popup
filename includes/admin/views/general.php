<?php
/**
 * Admin View: General Settings (تنظیمات عمومی)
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
		<h2>تنظیمات عمومی افزونه</h2>
		<p>کنترل وضعیت کلی، رفتار جمع‌آوری اطلاعات مهمان و ثبت آمار عملکرد.</p>
	</div>

	<div class="scp-fields-stack">
		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[enabled]" value="1" <?php checked( ! empty( $g['enabled'] ) ); ?> />
			<div>
				<strong>فعال‌سازی افزونه در سایت</strong>
				<span>در صورت غیرفعال بودن، هیچ پاپ‌آپ خودکار یا دکمه کد کوتاه در بخش کاربری اجرا نمی‌شود.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[auto_popup_enabled]" value="1" <?php checked( ! empty( $g['auto_popup_enabled'] ) ); ?> />
			<div>
				<strong>نمایش خودکار پاپ‌آپ هنگام ورود بازدیدکننده</strong>
				<span>بر اساس قوانین نمایش و تاخیر تعیین‌شده اجرا می‌شود. کد کوتاه حتی در صورت خاموش بودن این گزینه به صورت دستی کار می‌کند.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[require_email]" value="1" <?php checked( ! empty( $g['require_email'] ) ); ?> />
			<div>
				<strong>الزام وارد کردن ایمیل پیش از دریافت کد تخفیف</strong>
				<span>توصیه می‌شود فعال بماند تا کد تخفیف به ایمیل خریدار مهمان متصل شده و از دریافت تکراری جلوگیری شود.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[collect_phone]" value="1" <?php checked( ! empty( $g['collect_phone'] ) ); ?> />
			<div>
				<strong>نمایش فیلد شماره موبایل</strong>
				<span>در صورت نیاز می‌توانید شماره موبایل بازدیدکننده را همراه ایمیل دریافت کنید.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[phone_required]" value="1" <?php checked( ! empty( $g['phone_required'] ) ); ?> />
			<div>
				<strong>اجباری بودن شماره موبایل</strong>
				<span>فقط زمانی اعمال می‌شود که گزینه نمایش شماره موبایل فعال باشد.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[show_privacy_check]" value="1" <?php checked( ! empty( $g['show_privacy_check'] ) ); ?> />
			<div>
				<strong>نمایش چک‌باکس تایید حریم خصوصی</strong>
				<span>بازدیدکننده پیش از ثبت درخواست باید تیک پذیرش شرایط را فعال کند.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[track_statistics]" value="1" <?php checked( ! empty( $g['track_statistics'] ) ); ?> />
			<div>
				<strong>ثبت آمار نمایش، تعامل و تبدیل</strong>
				<span>تنها شمارنده تجمیعی روزانه برای هر طراحی ذخیره می‌شود و اطلاعات اضافی کاربر ثبت نمی‌گردد.</span>
			</div>
		</label>
	</div>

	<div class="scp-form-footer">
		<button type="submit" class="scp-btn scp-btn--primary">ذخیره تنظیمات عمومی</button>
	</div>
</form>
