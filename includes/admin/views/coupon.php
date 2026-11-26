<?php
/**
 * Admin View: Coupon & Claim Restriction Settings (تنظیمات کوپن و محدودیت‌ها)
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
		<h2>محدودیت‌های استفاده از کوپن، ایمیل و اعتبار زمانی</h2>
		<p>هر یک از گزینه‌های ایمیل، محدودیت استفاده و جلوگیری از دریافت تکراری کاملاً مستقل از یکدیگر عمل می‌کنند.</p>
	</div>

	<h3>۱. کنترل مستقل ایمیل و تکرار دریافت</h3>
	<div class="scp-fields-stack">
		<div class="scp-toggle-row">
			<div>
				<strong>آیا دریافت ایمیل مشتری پیش از نمایش تخفیف الزامی باشد؟</strong>
				<span>در حالت «بله»، بازدیدکننده ابتدا باید ایمیل معتبر وارد کند. در حالت «خیر»، بدون وارد کردن ایمیل کد تخفیف صادر می‌شود و محدودیت ایمیل روی کوپن قرار نمی‌گیرد.</span>
				<div class="scp-checkbox-grid">
					<label class="scp-inline-check">
						<input type="radio" name="scp[require_email]" value="1" <?php checked( $require_email, true ); ?> />
						بله (دریافت ایمیل الزامی است)
					</label>
					<label class="scp-inline-check">
						<input type="radio" name="scp[require_email]" value="0" <?php checked( $require_email, false ); ?> />
						خیر (بدون نیاز به ایمیل)
					</label>
				</div>
			</div>
		</div>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[bind_to_email]" value="1" <?php checked( ! empty( $cp['bind_to_email'] ) ); ?> />
			<div>
				<strong>محدود کردن هر کوپن به ایمیل واردشده هنگام دریافت (email_restrictions)</strong>
				<span>اگر فعال باشد و کاربر ایمیل وارد کند، ووکامرس در تسویه‌حساب فقط به همان ایمیل اجازه استفاده می‌دهد. در صورت غیرفعال بودن، کوپن برای سایر مشتریان نیز قابل استفاده است.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[one_per_email]" value="1" <?php checked( ! empty( $cp['one_per_email'] ) ); ?> />
			<div>
				<strong>جلوگیری از دریافت چندباره تخفیف با یک ایمیل تکراری</strong>
				<span>بررسی به صورت سرورساید روی ایمیل نرمال‌سازی‌شده در تمام مرورگرها و دستگاه‌ها انجام می‌شود. در صورت غیرفعال بودن، یک ایمیل می‌تواند چندین بار کد بگیرد.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[one_per_browser]" value="1" <?php checked( ! empty( $cp['one_per_browser'] ) ); ?> />
			<div>
				<strong>جلوگیری از دریافت مجدد بر اساس شناسه مرورگر</strong>
				<span>لایه تکمیلی مستقل بر پایه کوکی امن مرورگر برای محدود کردن دریافت‌های پیاپی از یک مرورگر.</span>
			</div>
		</label>
	</div>

	<hr class="scp-divider" />
	<h3>۲. محدودیت دفعات استفاده ووکامرس</h3>
	<div class="scp-form-grid">
		<div class="scp-field-group">
			<label for="scp-usage-limit-mode">حداکثر دفعات مجاز استفاده از هر کوپن (usage_limit)</label>
			<select id="scp-usage-limit-mode" name="scp[usage_limit_mode]" data-scp-limit-mode="usage">
				<option value="unlimited" <?php selected( $usage_mode, 'unlimited' ); ?>>نامحدود (بدون سقف استفاده کلی)</option>
				<option value="once" <?php selected( $usage_mode, 'once' ); ?>>فقط ۱ بار قابل استفاده</option>
				<option value="custom" <?php selected( $usage_mode, 'custom' ); ?>>تعداد دلخواه (عدد صحیح مثبت)</option>
			</select>
		</div>

		<div class="scp-field-group" data-scp-limit-custom="usage">
			<label for="scp-usage-limit">تعداد دلخواه استفاده کلی کوپن</label>
			<input id="scp-usage-limit" type="number" min="1" max="1000000" name="scp[usage_limit]" value="<?php echo esc_attr( $usage_custom ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-per-user-mode">محدودیت استفاده برای هر کاربر در ووکامرس (usage_limit_per_user)</label>
			<select id="scp-per-user-mode" name="scp[usage_limit_per_user_mode]" data-scp-limit-mode="per_user">
				<option value="unlimited" <?php selected( $per_user_mode, 'unlimited' ); ?>>نامحدود برای هر کاربر</option>
				<option value="once" <?php selected( $per_user_mode, 'once' ); ?>>۱ بار برای هر کاربر</option>
				<option value="custom" <?php selected( $per_user_mode, 'custom' ); ?>>تعداد دلخواه برای هر کاربر</option>
			</select>
		</div>

		<div class="scp-field-group" data-scp-limit-custom="per_user">
			<label for="scp-user-limit">تعداد دلخواه استفاده هر کاربر</label>
			<input id="scp-user-limit" type="number" min="1" max="100000" name="scp[usage_limit_per_user]" value="<?php echo esc_attr( $per_user_custom ); ?>" />
		</div>
	</div>

	<hr class="scp-divider" />
	<h3>۳. مدت اعتبار کوپن و قوانین تکرار</h3>
	<div class="scp-form-grid">
		<div class="scp-field-group">
			<label for="scp-exp-preset">مدت اعتبار کوپن از لحظه صدور</label>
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
			<label for="scp-custom-hours">مدت سفارشی به ساعت</label>
			<input id="scp-custom-hours" type="number" min="1" max="8760" name="scp[custom_hours]" value="<?php echo esc_attr( (int) $cp['custom_hours'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-claim-freq">قانون تکرار زمانی (در صورت فعال بودن محدودیت ایمیل/مرورگر)</label>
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
		<button type="submit" class="scp-btn scp-btn--primary">ذخیره تنظیمات کوپن و محدودیت‌ها</button>
	</div>
</form>
