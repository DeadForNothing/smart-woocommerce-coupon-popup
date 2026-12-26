<?php
/**
 * Admin View: Customer Claims Management
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$search    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$status    = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$design    = isset( $_GET['design'] ) ? sanitize_key( wp_unslash( $_GET['design'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$used      = isset( $_GET['used'] ) ? sanitize_text_field( wp_unslash( $_GET['used'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$date_to   = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$orderby   = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'created_at'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$order     = isset( $_GET['order'] ) ? sanitize_key( wp_unslash( $_GET['order'] ) ) : 'DESC'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$paged     = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$per_page = 20;
$result   = SCP_Database::query_claims(
	array(
		'search'    => $search,
		'status'    => $status,
		'design'    => $design,
		'used'      => $used,
		'date_from' => $date_from,
		'date_to'   => $date_to,
		'orderby'   => $orderby,
		'order'     => $order,
		'per_page'  => $per_page,
		'page'      => $paged,
	)
);

$items       = $result['items'];
$total       = $result['total'];
$total_pages = max( 1, (int) ceil( $total / $per_page ) );
$designs     = SCP_Settings::get_designs();
$pct_sym     = SCP_Claim_Manager::is_persian_locale() ? '٪' : '%';

$export_url = wp_nonce_url(
	add_query_arg(
		array(
			'action'    => 'scp_export_csv',
			's'         => $search,
			'status'    => $status,
			'design'    => $design,
			'date_from' => $date_from,
			'date_to'   => $date_to,
		),
		admin_url( 'admin-post.php' )
	),
	'scp_export_csv_nonce'
);
?>
<section class="scp-card">
	<div class="scp-card__head">
		<div>
			<h2><?php esc_html_e( 'Customer Claim History & Issued Coupons', 'smart-coupon-popup-for-woocommerce' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: total matching records */
					esc_html__( 'Total matching records: %s', 'smart-coupon-popup-for-woocommerce' ),
					esc_html( SCP_Claim_Manager::localize_digits( number_format_i18n( $total ) ) )
				);
				?>
			</p>
		</div>
		<a href="<?php echo esc_url( $export_url ); ?>" class="scp-btn scp-btn--secondary"><?php esc_html_e( 'Export CSV', 'smart-coupon-popup-for-woocommerce' ); ?></a>
	</div>

	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="scp-filter-bar">
		<input type="hidden" name="page" value="<?php echo esc_attr( SCP_Admin::MENU_SLUG ); ?>" />
		<input type="hidden" name="tab" value="claims" />

		<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php echo esc_attr__( 'Search email, coupon code, or phone...', 'smart-coupon-popup-for-woocommerce' ); ?>" aria-label="<?php echo esc_attr__( 'Search', 'smart-coupon-popup-for-woocommerce' ); ?>" />

		<select name="status" aria-label="<?php echo esc_attr__( 'Filter by status', 'smart-coupon-popup-for-woocommerce' ); ?>">
			<option value=""><?php esc_html_e( 'All statuses', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			<option value="active" <?php selected( $status, 'active' ); ?>><?php esc_html_e( 'Active', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			<option value="used" <?php selected( $status, 'used' ); ?>><?php esc_html_e( 'Used', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			<option value="expired" <?php selected( $status, 'expired' ); ?>><?php esc_html_e( 'Expired', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			<option value="revoked" <?php selected( $status, 'revoked' ); ?>><?php esc_html_e( 'Revoked', 'smart-coupon-popup-for-woocommerce' ); ?></option>
		</select>

		<select name="design" aria-label="<?php echo esc_attr__( 'Filter by design', 'smart-coupon-popup-for-woocommerce' ); ?>">
			<option value=""><?php esc_html_e( 'All designs', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			<?php foreach ( $designs as $slug => $d_info ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $design, $slug ); ?>><?php echo esc_html( $d_info['name'] ); ?></option>
			<?php endforeach; ?>
		</select>

		<select name="used" aria-label="<?php echo esc_attr__( 'Filter by usage', 'smart-coupon-popup-for-woocommerce' ); ?>">
			<option value=""><?php esc_html_e( 'All usage states', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			<option value="1" <?php selected( $used, '1' ); ?>><?php esc_html_e( 'Used in order', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			<option value="0" <?php selected( $used, '0' ); ?>><?php esc_html_e( 'Unused', 'smart-coupon-popup-for-woocommerce' ); ?></option>
		</select>

		<input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>" aria-label="<?php echo esc_attr__( 'From date', 'smart-coupon-popup-for-woocommerce' ); ?>" />
		<input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>" aria-label="<?php echo esc_attr__( 'To date', 'smart-coupon-popup-for-woocommerce' ); ?>" />

		<select name="orderby" aria-label="<?php echo esc_attr__( 'Sort by', 'smart-coupon-popup-for-woocommerce' ); ?>">
			<option value="created_at" <?php selected( $orderby, 'created_at' ); ?>><?php esc_html_e( 'Created date', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			<option value="discount_percent" <?php selected( $orderby, 'discount_percent' ); ?>><?php esc_html_e( 'Discount %', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			<option value="expires_at" <?php selected( $orderby, 'expires_at' ); ?>><?php esc_html_e( 'Expiry date', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			<option value="status" <?php selected( $orderby, 'status' ); ?>><?php esc_html_e( 'Status', 'smart-coupon-popup-for-woocommerce' ); ?></option>
		</select>

		<select name="order" aria-label="<?php echo esc_attr__( 'Sort order', 'smart-coupon-popup-for-woocommerce' ); ?>">
			<option value="DESC" <?php selected( strtoupper( $order ), 'DESC' ); ?>><?php esc_html_e( 'Descending', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			<option value="ASC" <?php selected( strtoupper( $order ), 'ASC' ); ?>><?php esc_html_e( 'Ascending', 'smart-coupon-popup-for-woocommerce' ); ?></option>
		</select>

		<button type="submit" class="scp-btn scp-btn--primary"><?php esc_html_e( 'Apply Filters', 'smart-coupon-popup-for-woocommerce' ); ?></button>
	</form>

	<?php if ( empty( $items ) ) : ?>
		<div class="scp-empty-state">
			<p><?php esc_html_e( 'No records matched your search or filters.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
			<span><?php esc_html_e( 'Issued discount codes will appear here once visitors claim coupons.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
		</div>
	<?php else : ?>
		<div class="scp-table-wrap">
			<table class="scp-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Customer Email', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Coupon Code', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Discount', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Design', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Created At', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Expires At', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Coupon Status', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Usage', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'smart-coupon-popup-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $items as $row ) : ?>
						<tr data-scp-claim-row="<?php echo esc_attr( (int) $row->id ); ?>">
							<td>
								<div dir="ltr"><?php echo esc_html( $row->email ? $row->email : __( 'Guest (no email)', 'smart-coupon-popup-for-woocommerce' ) ); ?></div>
								<?php if ( ! empty( $row->phone ) ) : ?>
									<small dir="ltr"><?php echo esc_html( $row->phone ); ?></small>
								<?php endif; ?>
							</td>
							<td><code dir="ltr"><?php echo esc_html( $row->coupon_code ); ?></code></td>
							<td><?php echo esc_html( SCP_Claim_Manager::localize_digits( (int) $row->discount_percent ) . $pct_sym ); ?></td>
							<td><?php echo esc_html( isset( $designs[ $row->popup_design ]['name'] ) ? $designs[ $row->popup_design ]['name'] : $row->popup_design ); ?></td>
							<td dir="ltr"><?php echo esc_html( $row->created_at ); ?></td>
							<td dir="ltr"><?php echo esc_html( $row->expires_at ? $row->expires_at : __( 'No expiry', 'smart-coupon-popup-for-woocommerce' ) ); ?></td>
							<td>
								<span class="scp-badge scp-badge--<?php echo esc_attr( $row->status ); ?>" data-scp-status-badge="1">
									<?php echo esc_html( SCP_Admin::translate_status( $row->status ) ); ?>
								</span>
							</td>
							<td>
								<?php if ( (int) $row->is_used === 1 ) : ?>
									<span class="scp-used-yes">
										<?php esc_html_e( 'Used', 'smart-coupon-popup-for-woocommerce' ); ?>
										<?php if ( (int) $row->order_id > 0 ) : ?>
											(#<?php echo esc_html( (int) $row->order_id ); ?>)
										<?php endif; ?>
									</span>
								<?php else : ?>
									<span class="scp-used-no"><?php esc_html_e( 'Unused', 'smart-coupon-popup-for-woocommerce' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<div class="scp-row-actions">
									<?php if ( (int) $row->coupon_id > 0 ) : ?>
										<a class="scp-btn scp-btn--sm scp-btn--secondary" href="<?php echo esc_url( get_edit_post_link( (int) $row->coupon_id ) ? get_edit_post_link( (int) $row->coupon_id ) : '#' ); ?>"><?php esc_html_e( 'View Coupon', 'smart-coupon-popup-for-woocommerce' ); ?></a>
									<?php endif; ?>
									<?php if ( 'active' === $row->status && (int) $row->is_used === 0 ) : ?>
										<button
											type="button"
											class="scp-btn scp-btn--sm scp-btn--danger"
											data-scp-revoke="<?php echo esc_attr( (int) $row->id ); ?>"
										>
											<?php esc_html_e( 'Revoke', 'smart-coupon-popup-for-woocommerce' ); ?>
										</button>
									<?php endif; ?>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<?php if ( $total_pages > 1 ) : ?>
			<div class="scp-pagination">
				<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
					<?php
					$page_url = add_query_arg(
						array(
							'page'      => SCP_Admin::MENU_SLUG,
							'tab'       => 'claims',
							's'         => $search,
							'status'    => $status,
							'design'    => $design,
							'used'      => $used,
							'date_from' => $date_from,
							'date_to'   => $date_to,
							'orderby'   => $orderby,
							'order'     => $order,
							'paged'     => $p,
						),
						admin_url( 'admin.php' )
					);
					?>
					<a href="<?php echo esc_url( $page_url ); ?>" class="scp-page-link <?php echo $p === $paged ? 'is-current' : ''; ?>">
						<?php echo esc_html( SCP_Claim_Manager::localize_digits( (string) $p ) ); ?>
					</a>
				<?php endfor; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</section>
