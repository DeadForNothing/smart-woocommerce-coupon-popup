<?php
/**
 * Admin View: Dashboard (پیشخوان)
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$stats         = SCP_Database::get_statistics( 30 );
$recent_claims = SCP_Database::query_claims( array( 'per_page' => 8, 'page' => 1 ) );
$designs       = SCP_Settings::get_designs();
$popular_label = ( ! empty( $stats['popular_design'] ) && isset( $designs[ $stats['popular_design'] ] ) )
	? $designs[ $stats['popular_design'] ]['name']
	: 'هنوز ثبت نشده';
?>
<section class="scp-panel-section">
	<div class="scp-section-head">
		<div>
			<h2>نمای کلی عملکرد کمپین تخفیف</h2>
			<p>تمامی شاخص‌ها مستقیماً از پایگاه داده و سفارش‌های واقعی ووکامرس محاسبه می‌شوند.</p>
		</div>
		<div class="scp-section-actions">
			<a class="scp-btn scp-btn--secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . SCP_Admin::MENU_SLUG . '&tab=design' ) ); ?>">
				طراحی و پیش‌نمایش پاپ‌آپ
			</a>
			<a class="scp-btn scp-btn--primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . SCP_Admin::MENU_SLUG . '&tab=claims' ) ); ?>">
				مدیریت مشتریان
			</a>
		</div>
	</div>

	<div class="scp-kpi-grid">
		<article class="scp-kpi-card scp-kpi-card--featured">
			<span class="scp-kpi-card__label">کل کدهای تولید و دریافت‌شده</span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $stats['total_generated'] ) ) ); ?></strong>
			<span class="scp-kpi-card__sub">نرخ تبدیل ۳۰ روزه: <?php echo esc_html( SCP_Claim_Manager::to_persian_digits( $stats['conversion_rate'] ) ); ?>٪</span>
		</article>

		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label">کوپن‌های استفاده‌شده در سفارش‌ها</span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $stats['used_coupons'] ) ) ); ?></strong>
			<span class="scp-kpi-card__sub">نرخ مصرف: <?php echo esc_html( SCP_Claim_Manager::to_persian_digits( $stats['usage_rate'] ) ); ?>٪</span>
		</article>

		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label">کوپن‌های فعال (استفاده‌نشده)</span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $stats['unused_coupons'] ) ) ); ?></strong>
			<span class="scp-kpi-card__sub">منقضی‌شده: <?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $stats['expired_coupons'] ) ) ); ?></span>
		</article>

		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label">مجموع درصد تخفیف توزیع‌شده</span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( (string) $stats['total_discount_percent'] ) ); ?>٪</strong>
			<span class="scp-kpi-card__sub">میانگین هر کد: <?php echo esc_html( SCP_Claim_Manager::to_persian_digits( (string) $stats['avg_discount_percent'] ) ); ?>٪</span>
		</article>
	</div>

	<div class="scp-two-col-grid">
		<div class="scp-card">
			<div class="scp-card__head">
				<h3>آخرین درخواست‌های کد تخفیف</h3>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . SCP_Admin::MENU_SLUG . '&tab=claims' ) ); ?>">مشاهده همه</a>
			</div>

			<?php if ( empty( $recent_claims['items'] ) ) : ?>
				<div class="scp-empty-state">
					<p>هنوز هیچ درخواستی از سوی بازدیدکنندگان ثبت نشده است.</p>
					<span>پس از فعال‌سازی پاپ‌آپ یا درج کد کوتاه در صفحات سایت، کدهای صادرشده در این جدول نمایش داده می‌شوند.</span>
				</div>
			<?php else : ?>
				<div class="scp-table-wrap">
					<table class="scp-table">
						<thead>
							<tr>
								<th>ایمیل مشتری</th>
								<th>کد کوپن</th>
								<th>تخفیف</th>
								<th>وضعیت</th>
								<th>تاریخ ثبت</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $recent_claims['items'] as $row ) : ?>
								<tr>
									<td dir="ltr"><?php echo esc_html( $row->email ? $row->email : 'مهمان بدون ایمیل' ); ?></td>
									<td><code dir="ltr"><?php echo esc_html( $row->coupon_code ); ?></code></td>
									<td><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( (int) $row->discount_percent ) ); ?>٪</td>
									<td>
										<span class="scp-badge scp-badge--<?php echo esc_attr( $row->status ); ?>">
											<?php echo esc_html( SCP_Admin::translate_status( $row->status ) ); ?>
										</span>
									</td>
									<td dir="ltr"><?php echo esc_html( $row->created_at ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>

		<div class="scp-card">
			<div class="scp-card__head">
				<h3>خلاصه وضعیت طراحی و کد کوتاه</h3>
			</div>
			<dl class="scp-summary-list">
				<div>
					<dt>طراحی فعال کنونی</dt>
					<dd><?php echo esc_html( $designs[ $settings['design']['active_design'] ]['name'] ); ?></dd>
				</div>
				<div>
					<dt>محبوب‌ترین طراحی بر اساس دریافت</dt>
					<dd><?php echo esc_html( $popular_label ); ?></dd>
				</div>
				<div>
					<dt>حالت نمایش رنگ</dt>
					<dd>
						<?php
						$theme_labels = array( 'light' => 'روشن', 'dark' => 'تاریک', 'auto' => 'خودکار (بر اساس سیستم کاربر)' );
						echo esc_html( $theme_labels[ $settings['design']['theme_mode'] ] );
						?>
					</dd>
				</div>
				<div>
					<dt>کد کوتاه آماده استفاده</dt>
					<dd>
						<div class="scp-inline-copy">
							<code dir="ltr">[smart_coupon_popup]</code>
							<button type="button" class="scp-btn scp-btn--sm scp-btn--secondary" data-scp-copy-text="[smart_coupon_popup]">کپی</button>
						</div>
					</dd>
				</div>
			</dl>
		</div>
	</div>
</section>
