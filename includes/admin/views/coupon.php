<?php
/**
 * Admin View: Coupon & Claim Restriction Settings (تنظیمات کوپن)
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cp = $settings['coupon'];
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card">
	<input type="hidden" name="action" value="scp_save_settings" />
	<input type="hidden" name="scp_section" value="coupon" />
	<?php wp_nonce_field( 'scp_save_settings_nonce' ); ?>

	<div class="scp-card__head">
		<h2>تنظیمات اعتبار کوپن و جلوگیری از دریافت تکراری</h2>
		<p>مدت اعتبار از زمان واقعی ایجاد کوپن بر اساس منطقه زمانی وردپرس محاسبه می‌شود.</p>
	</div>

	<div class="scp-form-grid">
		<div class="scp-field-group">
			<label for="scp-exp-preset">مدت اعتبار کوپن</label>
			<select id="scp-exp-preset" name="scp[expiration_preset]">
				<option value="1_hour" <?php selected( $cp['expiration_preset'], '1_hour' ); ?>>۱ ساعت</option>
				<option value="6_hours" <?php selected( $cp['expiration_preset'], '6_hours' ); ?>>۶ ساعت</option>
				<option value="12_hours" <?php selected( $cp['expiration_preset'], '12_hours' ); ?>>۱۲ ساعت</option>
				<option value="24_hours" <?php selected( $cp['expiration_preset'], '24_hours' ); ?>>۲۴ ساعت</option>
				<option value="3_days" <?php selected( $cp['expiration_preset'], '3_days' ); ?>>۳ روز</option>
				<option value="7_days" <?php selected( $cp['expiration_preset'], '7_days' ); ?>>۷ روز</option>
				<option value="14_days" <?php selected( $cp['expiration_preset'], '14_days' ); ?>>۱۴ روز</option>
				<option value="30_days" <?php selected( $cp['expiration_preset'], '30_days' ); ?>>۳۰ روز</option>
				<option value="custom" <?php selected( $cp['expiration_preset'], 'custom' ); ?>>مدت سفارشی (ساعت)</option>
			</select>
		</div>

		<div class="scp-field-group">
			<label for="scp-custom-hours">مدت سفارشی به ساعت (برای گزینه سفارشی)</label>
			<input id="scp-custom-hours" type="number" min="1" max="8760" name="scp[custom_hours]" value="<?php echo esc_attr( (int) $cp['custom_hours'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-usage-limit">محدودیت دفعات استفاده هر کد کوپن</label>
			<input id="scp-usage-limit" type="number" min="1" max="1000" name="scp[usage_limit]" value="<?php echo esc_attr( (int) $cp['usage_limit'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-user-limit">محدودیت استفاده برای هر کاربر</label>
			<input id="scp-user-limit" type="number" min="1" max="100" name="scp[usage_limit_per_user]" value="<?php echo esc_attr( (int) $cp['usage_limit_per_user'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-claim-freq">قانون تکرار دریافت کد جدید</label>
			<select id="scp-claim-freq" name="scp[claim_frequency]">
				<option value="once" <?php selected( $cp['claim_frequency'], 'once' ); ?>>فقط یک بار برای همیشه</option>
				<option value="cooldown_days" <?php selected( $cp['claim_frequency'], 'cooldown_days' ); ?>>امکان دریافت مجدد پس از چند روز</option>
			</select>
		</div>

		<div class="scp-field-group">
			<label for="scp-cooldown-days">فاصله مجاز بین دو دریافت (روز)</label>
			<input id="scp-cooldown-days" type="number" min="1" max="365" name="scp[claim_cooldown_days]" value="<?php echo esc_attr( (int) $cp['claim_cooldown_days'] ); ?>" />
		</div>
	</div>

	<div class="scp-fields-stack">
		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[bind_to_email]" value="1" <?php checked( ! empty( $cp['bind_to_email'] ) ); ?> />
			<div>
				<strong>محدود کردن کوپن ووکامرس به ایمیل ثبت‌شده</strong>
				<span>در تسویه‌حساب مهمان، کد تخفیف فقط با همان ایمیل قابل استفاده خواهد بود.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[one_per_email]" value="1" <?php checked( ! empty( $cp['one_per_email'] ) ); ?> />
			<div>
				<strong>جلوگیری از دریافت مجدد با ایمیل تکراری (کنترل سرورساید)</strong>
				<span>بررسی در جدول سوابق پایگاه داده انجام می‌شود و وابسته به مرورگر نیست.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[one_per_browser]" value="1" <?php checked( ! empty( $cp['one_per_browser'] ) ); ?> />
			<div>
				<strong>کنترل تکمیلی بر اساس شناسه مرورگر</strong>
				<span>یک کوکی امن رمزنگاری‌شده به عنوان لایه کمکی برای جلوگیری از ثبت چندباره از یک مرورگر ثبت می‌شود.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[allow_registered]" value="1" <?php checked( ! empty( $cp['allow_registered'] ) ); ?> />
			<div>
				<strong>امکان دریافت توسط ایمیل‌های دارای حساب کاربری</strong>
				<span>در صورت غیرفعال بودن، فقط ایمیل‌های مهمان که هنوز ثبت‌نام نکرده‌اند مجاز به دریافت خواهند بود.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[allow_after_expiry]" value="1" <?php checked( ! empty( $cp['allow_after_expiry'] ) ); ?> />
			<div>
				<strong>امکان دریافت کد جدید پس از انقضای کد استفاده‌نشده قبلی</strong>
				<span>اگر کد قبلی کاربر منقضی شده و استفاده نشده باشد، اجازه دریافت کد جدید داده می‌شود.</span>
			</div>
		</label>
	</div>

	<div class="scp-form-footer">
		<button type="submit" class="scp-btn scp-btn--primary">ذخیره تنظیمات کوپن</button>
	</div>
</form>
