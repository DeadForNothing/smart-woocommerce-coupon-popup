<?php
/**
 * Admin View: Statistics and Reports
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$days    = isset( $_GET['days'] ) ? max( 7, min( 365, (int) $_GET['days'] ) ) : 30; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$stats   = SCP_Database::get_statistics( $days );
$designs = SCP_Settings::get_designs();
$pct_sym = SCP_Claim_Manager::is_persian_locale() ? '٪' : '%';
$ranges  = array(
	7  => __( '7 Days', 'smart-coupon-popup-for-woocommerce' ),
	30 => __( '30 Days', 'smart-coupon-popup-for-woocommerce' ),
	90 => __( '90 Days', 'smart-coupon-popup-for-woocommerce' ),
);
?>
<section class="scp-panel-section">
	<div class="scp-section-head">
		<div>
			<h2><?php esc_html_e( 'Performance Statistics & Design Comparison', 'smart-coupon-popup-for-woocommerce' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: number of days */
					esc_html__( 'Aggregated report from real database records over the last %s days.', 'smart-coupon-popup-for-woocommerce' ),
					esc_html( SCP_Claim_Manager::localize_digits( (string) $days ) )
				);
				?>
			</p>
		</div>
		<div class="scp-section-actions">
			<?php foreach ( $ranges as $d_val => $d_label ) : ?>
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
			<span class="scp-kpi-card__label"><?php esc_html_e( 'Popup Impressions', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $stats['impressions'] ) ) ); ?></strong>
		</article>
		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label"><?php esc_html_e( 'Interactions (Claim Attempts)', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $stats['interactions'] ) ) ); ?></strong>
		</article>
		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label"><?php esc_html_e( 'Successful Claims (Total Coupons)', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $stats['total_claimed'] ) ) ); ?></strong>
		</article>
		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label"><?php esc_html_e( 'Conversion / Redemption Rate', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::localize_digits( $stats['conversion_rate'] ) . $pct_sym ); ?> / <?php echo esc_html( SCP_Claim_Manager::localize_digits( $stats['usage_rate'] ) . $pct_sym ); ?></strong>
		</article>
	</div>

	<div class="scp-two-col-grid">
		<div class="scp-card">
			<div class="scp-card__head">
				<h3>
					<?php
					printf(
						/* translators: %s: number of days */
						esc_html__( 'Daily Impressions & Claims (Last %s Days)', 'smart-coupon-popup-for-woocommerce' ),
						esc_html( SCP_Claim_Manager::localize_digits( (string) $days ) )
					);
					?>
				</h3>
			</div>
			<?php if ( empty( $stats['daily_series'] ) ) : ?>
				<div class="scp-empty-state">
					<p><?php esc_html_e( 'No daily events have been recorded in this range yet.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
					<span><?php esc_html_e( 'The chart will populate automatically after the first impression or claim.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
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
					<svg class="scp-bar-chart" viewBox="0 0 <?php echo esc_attr( $svg_w ); ?> <?php echo esc_attr( $svg_h ); ?>" role="img" aria-label="<?php echo esc_attr__( 'Daily impressions and claims bar chart', 'smart-coupon-popup-for-woocommerce' ); ?>">
						<?php
						$x = 20;
						foreach ( $stats['daily_series'] as $pt ) :
							$imp_h = (int) round( ( (int) $pt->impressions / $max_val ) * 150 );
							$clm_h = (int) round( ( (int) $pt->claims / $max_val ) * 150 );
							$tip   = sprintf(
								/* translators: 1: date, 2: impressions count, 3: claims count */
								__( '%1$s | Impressions: %2$d | Claims: %3$d', 'smart-coupon-popup-for-woocommerce' ),
								$pt->event_date,
								(int) $pt->impressions,
								(int) $pt->claims
							);
							?>
							<g>
								<title><?php echo esc_attr( $tip ); ?></title>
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
					<span><i class="scp-legend-swatch scp-legend-swatch--imp"></i> <?php esc_html_e( 'Impressions', 'smart-coupon-popup-for-woocommerce' ); ?></span>
					<span><i class="scp-legend-swatch scp-legend-swatch--clm"></i> <?php esc_html_e( 'Claims', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				</div>
			<?php endif; ?>
		</div>

		<div class="scp-card">
			<div class="scp-card__head">
				<h3><?php esc_html_e( 'Monthly Coupon Performance', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
			</div>
			<?php if ( empty( $stats['monthly_series'] ) ) : ?>
				<div class="scp-empty-state">
					<p><?php esc_html_e( 'No monthly data recorded yet.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
				</div>
			<?php else : ?>
				<div class="scp-table-wrap">
					<table class="scp-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Month', 'smart-coupon-popup-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Total Claims', 'smart-coupon-popup-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Used', 'smart-coupon-popup-for-woocommerce' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $stats['monthly_series'] as $m ) : ?>
								<tr>
									<td dir="ltr"><?php echo esc_html( $m->month_key ); ?></td>
									<td><?php echo esc_html( SCP_Claim_Manager::localize_digits( (int) $m->total_claims ) ); ?></td>
									<td><?php echo esc_html( SCP_Claim_Manager::localize_digits( (int) $m->used_claims ) ); ?></td>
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
			<h3><?php esc_html_e( 'Comparison of All 8 Popup Designs', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
		</div>
		<div class="scp-table-wrap">
			<table class="scp-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Popup Design', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Impressions', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Interactions', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Claims', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Conversion Rate', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Used in Orders', 'smart-coupon-popup-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $stats['designs'] as $slug => $d_row ) : ?>
						<tr>
							<td><strong><?php echo esc_html( isset( $designs[ $slug ]['name'] ) ? $designs[ $slug ]['name'] : $slug ); ?></strong></td>
							<td><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $d_row['impressions'] ) ) ); ?></td>
							<td><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $d_row['interactions'] ) ) ); ?></td>
							<td><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $d_row['claims'] ) ) ); ?></td>
							<td><?php echo esc_html( SCP_Claim_Manager::localize_digits( $d_row['conversion_rate'] ) . $pct_sym ); ?></td>
							<td><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $d_row['used_claims'] ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</section>
