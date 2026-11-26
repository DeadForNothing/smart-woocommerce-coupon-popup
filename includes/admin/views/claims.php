<?php
/**
 * Admin View: Customer Claims Management (مشتریان و درخواست‌ها)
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
			<h2>تاریخچه مشتریان و کدهای تخفیف صادرشده</h2>
			<p>مجموع رکوردهای یافت‌شده: <?php echo esc_html( SCP_Claim_Manager::to_persian_digits( number_format_i18n( $total ) ) ); ?></p>
		</div>
		<a href="<?php echo esc_url( $export_url ); ?>" class="scp-btn scp-btn--secondary">خروجی اکسل (CSV)</a>
	</div>

	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="scp-filter-bar">
		<input type="hidden" name="page" value="<?php echo esc_attr( SCP_Admin::MENU_SLUG ); ?>" />
		<input type="hidden" name="tab" value="claims" />

		<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="جستجو ایمیل، کد کوپن یا موبایل..." aria-label="جستجو" />

		<select name="status" aria-label="فیلتر وضعیت">
			<option value="">همه وضعیت‌ها</option>
			<option value="active" <?php selected( $status, 'active' ); ?>>فعال</option>
			<option value="used" <?php selected( $status, 'used' ); ?>>استفاده‌شده</option>
			<option value="expired" <?php selected( $status, 'expired' ); ?>>منقضی‌شده</option>
			<option value="revoked" <?php selected( $status, 'revoked' ); ?>>لغوشده</option>
		</select>

		<select name="design" aria-label="فیلتر طراحی">
			<option value="">همه طراحی‌ها</option>
			<?php foreach ( $designs as $slug => $d_info ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $design, $slug ); ?>><?php echo esc_html( $d_info['name'] ); ?></option>
			<?php endforeach; ?>
		</select>

		<select name="used" aria-label="فیلتر مصرف">
			<option value="">همه وضعیت‌های مصرف</option>
			<option value="1" <?php selected( $used, '1' ); ?>>استفاده‌شده در سفارش</option>
			<option value="0" <?php selected( $used, '0' ); ?>>استفاده‌نشده</option>
		</select>

		<input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>" aria-label="از تاریخ" />
		<input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>" aria-label="تا تاریخ" />

		<select name="orderby" aria-label="مرتب‌سازی بر اساس">
			<option value="created_at" <?php selected( $orderby, 'created_at' ); ?>>تاریخ ایجاد</option>
			<option value="discount_percent" <?php selected( $orderby, 'discount_percent' ); ?>>درصد تخفیف</option>
			<option value="expires_at" <?php selected( $orderby, 'expires_at' ); ?>>تاریخ انقضا</option>
			<option value="status" <?php selected( $orderby, 'status' ); ?>>وضعیت</option>
		</select>

		<select name="order" aria-label="ترتیب">
			<option value="DESC" <?php selected( strtoupper( $order ), 'DESC' ); ?>>نزولی</option>
			<option value="ASC" <?php selected( strtoupper( $order ), 'ASC' ); ?>>صعودی</option>
		</select>

		<button type="submit" class="scp-btn scp-btn--primary">اعمال فیلتر</button>
	</form>

	<?php if ( empty( $items ) ) : ?>
		<div class="scp-empty-state">
			<p>رکوردی مطابق با جستجو یا فیلترهای انتخاب‌شده پیدا نشد.</p>
			<span>در صورتی که هنوز هیچ کد تخفیفی دریافت نشده باشد، پس از اولین ثبت درخواست این جدول تکمیل می‌شود.</span>
		</div>
	<?php else : ?>
		<div class="scp-table-wrap">
			<table class="scp-table">
				<thead>
					<tr>
						<th>ایمیل مشتری</th>
						<th>کد کوپن</th>
						<th>درصد</th>
						<th>طراحی</th>
						<th>تاریخ ایجاد</th>
						<th>تاریخ انقضا</th>
						<th>وضعیت کوپن</th>
						<th>وضعیت مصرف</th>
						<th>عملیات</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $items as $row ) : ?>
						<tr data-scp-claim-row="<?php echo esc_attr( (int) $row->id ); ?>">
							<td>
								<div dir="ltr"><?php echo esc_html( $row->email ? $row->email : 'مهمان بدون ایمیل' ); ?></div>
								<?php if ( ! empty( $row->phone ) ) : ?>
									<small dir="ltr"><?php echo esc_html( $row->phone ); ?></small>
								<?php endif; ?>
							</td>
							<td><code dir="ltr"><?php echo esc_html( $row->coupon_code ); ?></code></td>
							<td><?php echo esc_html( SCP_Claim_Manager::to_persian_digits( (int) $row->discount_percent ) ); ?>٪</td>
							<td><?php echo esc_html( isset( $designs[ $row->popup_design ]['name'] ) ? $designs[ $row->popup_design ]['name'] : $row->popup_design ); ?></td>
							<td dir="ltr"><?php echo esc_html( $row->created_at ); ?></td>
							<td dir="ltr"><?php echo esc_html( $row->expires_at ? $row->expires_at : 'نامحدود' ); ?></td>
							<td>
								<span class="scp-badge scp-badge--<?php echo esc_attr( $row->status ); ?>" data-scp-status-badge="1">
									<?php echo esc_html( SCP_Admin::translate_status( $row->status ) ); ?>
								</span>
							</td>
							<td>
								<?php if ( (int) $row->is_used === 1 ) : ?>
									<span class="scp-used-yes">
										استفاده‌شده
										<?php if ( (int) $row->order_id > 0 ) : ?>
											(#<?php echo esc_html( (int) $row->order_id ); ?>)
										<?php endif; ?>
									</span>
								<?php else : ?>
									<span class="scp-used-no">استفاده‌نشده</span>
								<?php endif; ?>
							</td>
							<td>
								<div class="scp-row-actions">
									<?php if ( (int) $row->coupon_id > 0 ) : ?>
										<a class="scp-btn scp-btn--sm scp-btn--secondary" href="<?php echo esc_url( get_edit_post_link( (int) $row->coupon_id ) ? get_edit_post_link( (int) $row->coupon_id ) : '#' ); ?>">جزئیات کوپن</a>
									<?php endif; ?>
									<?php if ( 'active' === $row->status && (int) $row->is_used === 0 ) : ?>
										<button
											type="button"
											class="scp-btn scp-btn--sm scp-btn--danger"
											data-scp-revoke="<?php echo esc_attr( (int) $row->id ); ?>"
										>
											لغو کد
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
						<?php echo esc_html( SCP_Claim_Manager::to_persian_digits( (string) $p ) ); ?>
					</a>
				<?php endfor; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</section>
