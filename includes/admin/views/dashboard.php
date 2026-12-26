<?php
/**
 * Admin View: Dashboard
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
	: __( 'Not recorded yet', 'smart-coupon-popup-for-woocommerce' );
$pct_sym       = SCP_Claim_Manager::is_persian_locale() ? '٪' : '%';
?>
<section class="scp-panel-section">
	<div class="scp-section-head">
		<div>
			<h2><?php esc_html_e( 'Campaign Performance Overview', 'smart-coupon-popup-for-woocommerce' ); ?></h2>
			<p><?php esc_html_e( 'All metrics are calculated directly from the database and real WooCommerce orders.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
		</div>
		<div class="scp-section-actions">
			<a class="scp-btn scp-btn--secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . SCP_Admin::MENU_SLUG . '&tab=design' ) ); ?>">
				<?php esc_html_e( 'Design & Preview Popup', 'smart-coupon-popup-for-woocommerce' ); ?>
			</a>
			<a class="scp-btn scp-btn--primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . SCP_Admin::MENU_SLUG . '&tab=claims' ) ); ?>">
				<?php esc_html_e( 'Manage Customers', 'smart-coupon-popup-for-woocommerce' ); ?>
			</a>
		</div>
	</div>

	<div class="scp-kpi-grid">
		<article class="scp-kpi-card scp-kpi-card--featured">
			<span class="scp-kpi-card__label"><?php esc_html_e( 'Total Coupons Issued', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $stats['total_generated'] ) ) ); ?></strong>
			<span class="scp-kpi-card__sub">
				<?php
				printf(
					/* translators: %s: conversion rate value */
					esc_html__( '30-day conversion rate: %s', 'smart-coupon-popup-for-woocommerce' ),
					esc_html( SCP_Claim_Manager::localize_digits( $stats['conversion_rate'] ) . $pct_sym )
				);
				?>
			</span>
		</article>

		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label"><?php esc_html_e( 'Coupons Used in Orders', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $stats['used_coupons'] ) ) ); ?></strong>
			<span class="scp-kpi-card__sub">
				<?php
				printf(
					/* translators: %s: usage rate value */
					esc_html__( 'Redemption rate: %s', 'smart-coupon-popup-for-woocommerce' ),
					esc_html( SCP_Claim_Manager::localize_digits( $stats['usage_rate'] ) . $pct_sym )
				);
				?>
			</span>
		</article>

		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label"><?php esc_html_e( 'Active Coupons (Unused)', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $stats['unused_coupons'] ) ) ); ?></strong>
			<span class="scp-kpi-card__sub">
				<?php
				printf(
					/* translators: %s: expired coupons count */
					esc_html__( 'Expired: %s', 'smart-coupon-popup-for-woocommerce' ),
					esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $stats['expired_coupons'] ) ) )
				);
				?>
			</span>
		</article>

		<article class="scp-kpi-card">
			<span class="scp-kpi-card__label"><?php esc_html_e( 'Total Discount % Distributed', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			<strong class="scp-kpi-card__value"><?php echo esc_html( SCP_Claim_Manager::localize_digits( (string) $stats['total_discount_percent'] ) . $pct_sym ); ?></strong>
			<span class="scp-kpi-card__sub">
				<?php
				printf(
					/* translators: %s: average discount percentage */
					esc_html__( 'Average per code: %s', 'smart-coupon-popup-for-woocommerce' ),
					esc_html( SCP_Claim_Manager::localize_digits( (string) $stats['avg_discount_percent'] ) . $pct_sym )
				);
				?>
			</span>
		</article>
	</div>

	<div class="scp-two-col-grid">
		<div class="scp-card">
			<div class="scp-card__head">
				<h3><?php esc_html_e( 'Recent Coupon Claims', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . SCP_Admin::MENU_SLUG . '&tab=claims' ) ); ?>"><?php esc_html_e( 'View All', 'smart-coupon-popup-for-woocommerce' ); ?></a>
			</div>

			<?php if ( empty( $recent_claims['items'] ) ) : ?>
				<div class="scp-empty-state">
					<p><?php esc_html_e( 'No claims have been submitted by visitors yet.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
					<span><?php esc_html_e( 'Once the popup is enabled or the shortcode is placed on a page, issued codes will appear here.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				</div>
			<?php else : ?>
				<div class="scp-table-wrap">
					<table class="scp-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Customer Email', 'smart-coupon-popup-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Coupon Code', 'smart-coupon-popup-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Discount', 'smart-coupon-popup-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Status', 'smart-coupon-popup-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Created At', 'smart-coupon-popup-for-woocommerce' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $recent_claims['items'] as $row ) : ?>
								<tr>
									<td dir="ltr"><?php echo esc_html( $row->email ? $row->email : __( 'Guest (no email)', 'smart-coupon-popup-for-woocommerce' ) ); ?></td>
									<td><code dir="ltr"><?php echo esc_html( $row->coupon_code ); ?></code></td>
									<td><?php echo esc_html( SCP_Claim_Manager::localize_digits( (int) $row->discount_percent ) . $pct_sym ); ?></td>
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
				<h3><?php esc_html_e( 'Design & Shortcode Summary', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
			</div>
			<dl class="scp-summary-list">
				<div>
					<dt><?php esc_html_e( 'Active design', 'smart-coupon-popup-for-woocommerce' ); ?></dt>
					<dd><?php echo esc_html( $designs[ $settings['design']['active_design'] ]['name'] ); ?></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Top design by claims', 'smart-coupon-popup-for-woocommerce' ); ?></dt>
					<dd><?php echo esc_html( $popular_label ); ?></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Color mode', 'smart-coupon-popup-for-woocommerce' ); ?></dt>
					<dd>
						<?php
						$theme_labels = array(
							'light' => __( 'Light', 'smart-coupon-popup-for-woocommerce' ),
							'dark'  => __( 'Dark', 'smart-coupon-popup-for-woocommerce' ),
							'auto'  => __( 'Auto (system preference)', 'smart-coupon-popup-for-woocommerce' ),
						);
						echo esc_html( $theme_labels[ $settings['design']['theme_mode'] ] );
						?>
					</dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Ready-to-use shortcode', 'smart-coupon-popup-for-woocommerce' ); ?></dt>
					<dd>
						<div class="scp-inline-copy">
							<code dir="ltr">[smart_coupon_popup]</code>
							<button type="button" class="scp-btn scp-btn--sm scp-btn--secondary" data-scp-copy-text="[smart_coupon_popup]"><?php esc_html_e( 'Copy', 'smart-coupon-popup-for-woocommerce' ); ?></button>
						</div>
					</dd>
				</div>
			</dl>
		</div>
	</div>
</section>
