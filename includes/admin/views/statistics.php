<?php
/**
 * Admin View: Statistics and Reports (آمار و گزارش‌ها)
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$days    = isset( $_GET['days'] ) ? max( 7, min( 365, (int) $_GET['days'] ) ) : 30; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$stats   = SCP_Database::get_statistics( $days );
$designs = SCP_Settings::get_designs();
?>
<section class="scp-panel-section">
	<div class="scp-section-head">
		<div>
			<h2>آمار عملکرد و مقایسه طراحی‌ها</h2>
			<p>گزارش تجمیعی بر اساس داده‌های واقعی ثبت‌شده در بازه <?php echo esc_html( SCP_Claim_Manager::to_persian_digits( (string) $days ) ); ?> روز اخیر.</p>
		</div>
		<div class="scp-section-actions">
			<?php foreach ( array( 7 => '۷ روزه', 30 => '۳۰ روزه', 90 => '۹۰ روزه' ) as $d_val => $d_label ) : ?>
				<a
					href="<?php echo esc_url( admin_url( 'admin.php?page=' . SCP_Admin::MENU_SLUG . '&tab=statistics&days=' . $d_val ) ); ?>"
					class="scp-btn <?php echo $days === $d_val ? 'scp-btn--primary' : 'scp-btn--secondary'; ?>"
				>
					<?php echo esc_html( $d_label ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="scp-kpi-grid">
		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label">تعداد نمایش پاپ‌آپ</span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $stats['impressions'] ) ) ); ?></strong>
		</article>
		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label">تعامل با پاپ‌آپ (تلاش برای دریافت)</span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $stats['interactions'] ) ) ); ?></strong>
		</article>
		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label">درخواست‌های موفق (کل کوپن‌ها)</span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $stats['total_claimed'] ) ) ); ?></strong>
		</article>
		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label">نرخ تبدیل / نرخ مصرف کوپن</span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( $stats['conversion_rate'] ) ); ?>٪ / <?php echo esc_html( SCP_Claim_Manager::to_persian_digits( $stats['usage_rate'] ) ); ?>٪</strong>
		</article>
	</div>

	<div class="scp-two-col-grid">
		<div class="scp-card">
			<div class="scp-card__head">
				<h3>روند روزانه نمایش و دریافت کد (<?php echo esc_html( SCP_Claim_Manager::to_persian_digits( (string) $days ) ); ?> روز اخیر)</h3>
			</div>
			<?php if ( empty( $stats['daily_series'] ) ) : ?>
				<div class="scp-empty-state">
					<p>هنوز رویداد روزانه‌ای در این بازه ثبت نشده است.</p>
					<span>نمودار بلافاصله پس از اولین نمایش یا ثبت درخواست در سایت ترسیم می‌شود.</span>
				</div>
			<?php else : ?>
				<?php
				$max_val = 1;
				foreach ( $stats['daily_series'] as $pt ) {
					$max_val = max( $max_val, (int) $pt->impressions, (int) $pt->claims );
				}
				$count = count( $stats['daily_series'] );
				$svg_w = max( 420, $count * 26 );
				$svg_h = 200;
				$bar_w = max( 8, min( 18, floor( ( $svg_w - 40 ) / max( 1, $count * 2 ) ) ) );
				?>
				<div class="scp-chart-scroll">
					<svg class="scp-bar-chart" viewBox="0 0 <?php echo esc_attr( $svg_w ); ?> <?php echo esc_attr( $svg_h ); ?>" role="img" aria-label="نمودار روند روزانه نمایش و دریافت کد">
						<?php
						$x = 20;
						foreach ( $stats['daily_series'] as $pt ) :
							$imp_h = (int) round( ( (int) $pt->impressions / $max_val ) * 150 );
							$clm_h = (int) round( ( (int) $pt->claims / $max_val ) * 150 );
							?>
							<g>
								<title><?php echo esc_attr( $pt->event_date . ' | نمایش: ' . $pt->impressions . ' | دریافت: ' . $pt->claims ); ?></title>
								<rect x="<?php echo esc_attr( $x ); ?>" y="<?php echo esc_attr( 170 - $imp_h ); ?>" width="<?php echo esc_attr( $bar_w ); ?>" height="<?php echo esc_attr( max( 2, $imp_h ) ); ?>" rx="2" fill="#1F4E5F" />
								<rect x="<?php echo esc_attr( $x + $bar_w + 2 ); ?>" y="<?php echo esc_attr( 170 - $clm_h ); ?>" width="<?php echo esc_attr( $bar_w ); ?>" height="<?php echo esc_attr( max( 2, $clm_h ) ); ?>" rx="2" fill="#B93822" />
							</g>
							<?php
							$x += ( $bar_w * 2 ) + 8;
						endforeach;
						?>
					</svg>
				</div>
				<div class="scp-chart-legend">
					<span><i class="scp-legend-swatch scp-legend-swatch--imp"></i> نمایش پاپ‌آپ</span>
					<span><i class="scp-legend-swatch scp-legend-swatch--clm"></i> دریافت موفق کد</span>
				</div>
			<?php endif; ?>
		</div>

		<div class="scp-card">
			<div class="scp-card__head">
				<h3>عملکرد ماهانه کدهای تخفیف</h3>
			</div>
			<?php if ( empty( $stats['monthly_series'] ) ) : ?>
				<div class="scp-empty-state">
					<p>داده ماهانه‌ای هنوز ثبت نشده است.</p>
				</div>
			<?php else : ?>
				<div class="scp-table-wrap">
					<table class="scp-table">
						<thead>
							<tr>
								<th>ماه</th>
								<th>کل دریافت‌ها</th>
								<th>استفاده‌شده</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $stats['monthly_series'] as $m ) : ?>
								<tr>
									<td dir="ltr"><?php echo esc_html( $m->month_key ); ?></td>
									<td><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( (int) $m->total_claims ) ); ?></td>
									<td><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( (int) $m->used_claims ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="scp-card">
		<div class="scp-card__head">
			<h3>مقایسه عملکرد پنج طراحی پاپ‌آپ</h3>
		</div>
		<div class="scp-table-wrap">
			<table class="scp-table">
				<thead>
					<tr>
						<th>طراحی پاپ‌آپ</th>
						<th>نمایش</th>
						<th>تعامل</th>
						<th>دریافت موفق</th>
						<th>نرخ تبدیل</th>
						<th>استفاده‌شده در سفارش</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $stats['designs'] as $slug => $d_row ) : ?>
						<tr>
							<td><strong><?php echo esc_html( isset( $designs[ $slug ]['name'] ) ? $designs[ $slug ]['name'] : $slug ); ?></strong></td>
							<td><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $d_row['impressions'] ) ) ); ?></td>
							<td><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $d_row['interactions'] ) ) ); ?></td>
							<td><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $d_row['claims'] ) ) ); ?></td>
							<td><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( $d_row['conversion_rate'] ) ); ?>٪</td>
							<td><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $d_row['used_claims'] ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</section>
