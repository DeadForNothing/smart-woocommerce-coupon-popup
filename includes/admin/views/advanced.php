<?php
/**
 * Admin View: Advanced Settings, Cleanup, Privacy, and Import/Export (تنظیمات پیشرفته)
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$adv          = $settings['advanced'];
$last_cleanup = get_option( 'scp_last_cleanup', 'هنوز اجرا نشده' );
?>
<div class="scp-panel-section">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card">
		<input type="hidden" name="action" value="scp_save_settings" />
		<input type="hidden" name="scp_section" value="advanced" />
		<?php wp_nonce_field( 'scp_save_settings_nonce' ); ?>

		<div class="scp-card__head">
			<h2>تنظیمات پیشرفته، پاکسازی خودکار و امنیت</h2>
			<p>پاکسازی کوپن‌های منقضی‌شده، دوره نگهداری آمار و محدودیت نرخ درخواست ضدسوءاستفاده.</p>
		</div>

		<div class="scp-fields-stack">
			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[auto_cleanup_expired]" value="1" <?php checked( ! empty( $adv['auto_cleanup_expired'] ) ); ?> />
				<div>
					<strong>پاکسازی خودکار کوپن‌های منقضی و استفاده‌نشده</strong>
					<span>فقط کوپن‌هایی که منقضی شده و در هیچ سفارشی استفاده نشده‌اند پس از دوره ارفاق حذف می‌شوند.</span>
				</div>
			</label>

			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[delete_used_coupons]" value="1" <?php checked( ! empty( $adv['delete_used_coupons'] ) ); ?> />
				<div>
					<strong>اجازه حذف کوپن‌های استفاده‌شده (پیش‌فرض خاموش)</strong>
					<span>توصیه می‌شود خاموش بماند تا سوابق سفارش‌های ووکامرس دست‌نخورده باقی بمانند.</span>
				</div>
			</label>

			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[delete_claim_history]" value="1" <?php checked( ! empty( $adv['delete_claim_history'] ) ); ?> />
				<div>
					<strong>حذف ردیف تاریخچه هنگام پاکسازی خودکار (پیش‌فرض خاموش)</strong>
					<span>در صورت خاموش بودن، سابقه دریافت مشتری برای جلوگیری از تکرار و گزارش‌گیری حفظ می‌شود.</span>
				</div>
			</label>

			<label class="scp-toggle-row">
				<input type="checkbox" name="scp[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $adv['delete_data_on_uninstall'] ) ); ?> />
				<div>
					<strong>حذف کامل جداول و تنظیمات هنگام حذف افزونه</strong>
					<span>فقط زمانی فعال کنید که می‌خواهید در زمان حذف کامل افزونه از وردپرس تمام سوابق پاک شوند.</span>
				</div>
			</label>
		</div>

		<div class="scp-form-grid">
			<div class="scp-field-group">
				<label for="scp-grace-days">دوره ارفاق پیش از حذف کوپن منقضی (روز)</label>
				<input id="scp-grace-days" type="number" min="0" max="365" name="scp[cleanup_grace_days]" value="<?php echo esc_attr( (int) $adv['cleanup_grace_days'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-retention-days">مدت نگهداری آمار روزانه (روز)</label>
				<input id="scp-retention-days" type="number" min="7" max="1825" name="scp[stats_retention_days]" value="<?php echo esc_attr( (int) $adv['stats_retention_days'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-rate-max">حداکثر درخواست مجاز از هر IP</label>
				<input id="scp-rate-max" type="number" min="1" max="100" name="scp[rate_limit_max]" value="<?php echo esc_attr( (int) $adv['rate_limit_max'] ); ?>" />
			</div>
			<div class="scp-field-group">
				<label for="scp-rate-window">بازه زمانی محدودیت نرخ (دقیقه)</label>
				<input id="scp-rate-window" type="number" min="1" max="1440" name="scp[rate_limit_window_mins]" value="<?php echo esc_attr( (int) $adv['rate_limit_window_mins'] ); ?>" />
			</div>
		</div>

		<div class="scp-form-footer">
			<button type="submit" class="scp-btn scp-btn--primary">ذخیره تنظیمات پیشرفته</button>
		</div>
	</form>

	<div class="scp-two-col-grid">
		<div class="scp-card">
			<div class="scp-card__head">
				<h3>نگهداری و پاکسازی دستی</h3>
			</div>
			<p class="scp-muted-text">آخرین اجرای زمان‌بندی پاکسازی: <span dir="ltr"><?php echo esc_html( $last_cleanup ); ?></span></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="scp_run_cleanup" />
				<?php wp_nonce_field( 'scp_manual_cleanup_nonce' ); ?>
				<button type="submit" class="scp-btn scp-btn--secondary">اجرای هم‌اکنون پاکسازی و همگام‌سازی انقضا</button>
			</form>

			<hr class="scp-divider" />
			<h4>بازگردانی تنظیمات کارخانه</h4>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-scp-confirm-reset="1">
				<input type="hidden" name="action" value="scp_reset_settings" />
				<?php wp_nonce_field( 'scp_reset_settings_nonce' ); ?>
				<button type="submit" class="scp-btn scp-btn--danger">بازگردانی همه تنظیمات به پیش‌فرض</button>
			</form>
		</div>

		<div class="scp-card">
			<div class="scp-card__head">
				<h3>پشتیبان‌گیری و انتقال تنظیمات</h3>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-stack-gap">
				<input type="hidden" name="action" value="scp_export_settings" />
				<?php wp_nonce_field( 'scp_export_settings_nonce' ); ?>
				<button type="submit" class="scp-btn scp-btn--secondary">دانلود فایل JSON تنظیمات</button>
			</form>

			<hr class="scp-divider" />
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-stack-gap">
				<input type="hidden" name="action" value="scp_import_settings" />
				<?php wp_nonce_field( 'scp_import_settings_nonce' ); ?>
				<div class="scp-field-group">
					<label for="scp-import-json">درون‌ریزی تنظیمات (متن JSON را جای‌گذاری کنید)</label>
					<textarea id="scp-import-json" name="scp_import_json" rows="4" dir="ltr" placeholder='{"general": ...}'></textarea>
				</div>
				<button type="submit" class="scp-btn scp-btn--primary">درون‌ریزی تنظیمات</button>
			</form>
		</div>
	</div>
</div>
