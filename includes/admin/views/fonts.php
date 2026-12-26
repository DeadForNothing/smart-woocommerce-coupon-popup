<?php
/**
 * Admin View: Fonts & Custom Font Manager
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fonts_cfg       = isset( $settings['fonts'] ) && is_array( $settings['fonts'] ) ? $settings['fonts'] : array();
$admin_font_sel  = isset( $fonts_cfg['admin_font_family'] ) ? $fonts_cfg['admin_font_family'] : 'default';
$front_font_sel  = isset( $settings['design']['font_family'] ) ? $settings['design']['font_family'] : 'default';
$all_families    = SCP_Fonts::get_families();
$custom_raw      = isset( $fonts_cfg['custom'] ) && is_array( $fonts_cfg['custom'] ) ? $fonts_cfg['custom'] : array();
$supported_fmts  = SCP_Fonts::get_supported_formats();
$edit_id         = isset( $_GET['edit_font'] ) ? sanitize_key( wp_unslash( $_GET['edit_font'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$editing_font    = ( '' !== $edit_id && isset( $custom_raw[ $edit_id ] ) ) ? $custom_raw[ $edit_id ] : null;

$default_variants = array(
	array(
		'weight' => '400',
		'style'  => 'normal',
		'files'  => array(
			'woff2' => '',
			'woff'  => '',
			'ttf'   => '',
			'otf'   => '',
			'eot'   => '',
			'svg'   => '',
		),
	),
);
$form_variants = ( $editing_font && ! empty( $editing_font['variants'] ) ) ? array_values( $editing_font['variants'] ) : $default_variants;
$weight_opts   = array(
	100 => __( '100 - Thin', 'smart-coupon-popup-for-woocommerce' ),
	200 => __( '200 - ExtraLight', 'smart-coupon-popup-for-woocommerce' ),
	300 => __( '300 - Light', 'smart-coupon-popup-for-woocommerce' ),
	400 => __( '400 - Regular', 'smart-coupon-popup-for-woocommerce' ),
	500 => __( '500 - Medium', 'smart-coupon-popup-for-woocommerce' ),
	600 => __( '600 - SemiBold', 'smart-coupon-popup-for-woocommerce' ),
	700 => __( '700 - Bold', 'smart-coupon-popup-for-woocommerce' ),
	800 => __( '800 - ExtraBold', 'smart-coupon-popup-for-woocommerce' ),
	900 => __( '900 - Black', 'smart-coupon-popup-for-woocommerce' ),
);
$style_opts    = array(
	'normal'  => __( 'Normal', 'smart-coupon-popup-for-woocommerce' ),
	'italic'  => __( 'Italic', 'smart-coupon-popup-for-woocommerce' ),
	'oblique' => __( 'Oblique', 'smart-coupon-popup-for-woocommerce' ),
);
?>
<div class="scp-panel-section">
	<!-- 1. Separate Admin & Frontend Font Assignment -->
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card">
		<input type="hidden" name="action" value="scp_save_settings" />
		<input type="hidden" name="scp_section" value="fonts" />
		<?php wp_nonce_field( 'scp_save_settings_nonce' ); ?>

		<div class="scp-card__head">
			<div>
				<h2><?php esc_html_e( 'Typography & Active Font Assignments', 'smart-coupon-popup-for-woocommerce' ); ?></h2>
				<p><?php esc_html_e( 'Choose separate fonts for the plugin admin panel and the storefront popup. Persian defaults to open-source Vazirmatn; English defaults to the WordPress system font.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
			</div>
		</div>

		<div class="scp-form-grid">
			<div class="scp-field-group">
				<label for="scp-admin-font-select"><?php esc_html_e( 'Admin panel font', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<select id="scp-admin-font-select" name="scp[admin_font_family]" data-scp-font-preview="admin">
					<option value="default" <?php selected( $admin_font_sel, 'default' ); ?>>
						<?php esc_html_e( 'Auto (Vazirmatn for Persian / System for English)', 'smart-coupon-popup-for-woocommerce' ); ?>
					</option>
					<?php foreach ( $all_families as $f_slug => $f_info ) : ?>
						<option value="<?php echo esc_attr( $f_slug ); ?>" <?php selected( $admin_font_sel, $f_slug ); ?>>
							<?php echo esc_html( $f_info['label'] ); ?>
							<?php if ( ! empty( $f_info['formats'] ) ) : ?>
								(<?php echo esc_html( implode( ' / ', array_map( 'strtoupper', $f_info['formats'] ) ) ); ?>)
							<?php endif; ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="scp-field-group">
				<label for="scp-frontend-font-select"><?php esc_html_e( 'Frontend popup font', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<select id="scp-frontend-font-select" name="scp[frontend_font_family]" data-scp-font-preview="frontend">
					<option value="default" <?php selected( $front_font_sel, 'default' ); ?>>
						<?php esc_html_e( 'Auto (Vazirmatn for Persian / System for English)', 'smart-coupon-popup-for-woocommerce' ); ?>
					</option>
					<?php foreach ( $all_families as $f_slug => $f_info ) : ?>
						<option value="<?php echo esc_attr( $f_slug ); ?>" <?php selected( $front_font_sel, $f_slug ); ?>>
							<?php echo esc_html( $f_info['label'] ); ?>
							<?php if ( ! empty( $f_info['formats'] ) ) : ?>
								(<?php echo esc_html( implode( ' / ', array_map( 'strtoupper', $f_info['formats'] ) ) ); ?>)
							<?php endif; ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<div class="scp-font-preview-box">
			<div>
				<span class="scp-muted-text"><?php esc_html_e( 'Admin preview:', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				<p id="scp-font-sample-admin" class="scp-font-sample" style="font-family: <?php echo esc_attr( SCP_Fonts::get_css_stack( SCP_Fonts::get_family( $admin_font_sel ) ) ); ?>;">
					<?php esc_html_e( 'The quick brown fox jumps over the lazy dog 12345', 'smart-coupon-popup-for-woocommerce' ); ?>
				</p>
			</div>
			<div>
				<span class="scp-muted-text"><?php esc_html_e( 'Frontend popup preview:', 'smart-coupon-popup-for-woocommerce' ); ?></span>
				<p id="scp-font-sample-frontend" class="scp-font-sample" style="font-family: <?php echo esc_attr( SCP_Fonts::get_css_stack( SCP_Fonts::get_family( $front_font_sel ) ) ); ?>;">
					<?php esc_html_e( 'The quick brown fox jumps over the lazy dog 12345', 'smart-coupon-popup-for-woocommerce' ); ?>
				</p>
			</div>
		</div>

		<div class="scp-form-footer">
			<button type="submit" class="scp-btn scp-btn--primary"><?php esc_html_e( 'Save Font Assignments', 'smart-coupon-popup-for-woocommerce' ); ?></button>
		</div>
	</form>

	<!-- 2. Saved Custom Fonts Table -->
	<div class="scp-card">
		<div class="scp-card__head">
			<div>
				<h3><?php esc_html_e( 'Your Custom Fonts', 'smart-coupon-popup-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Manage fonts uploaded via the WordPress Media Library or loaded from direct URLs.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
			</div>
		</div>

		<?php if ( empty( $custom_raw ) ) : ?>
			<div class="scp-empty-state">
				<p><?php esc_html_e( 'No custom fonts have been added yet.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
				<span><?php esc_html_e( 'Use the form below to upload or link your own WOFF2, WOFF, TTF, OTF, EOT, or SVG font files.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		<?php else : ?>
			<div class="scp-table-wrap">
				<table class="scp-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Font Name', 'smart-coupon-popup-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'CSS Family', 'smart-coupon-popup-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Weights & Styles', 'smart-coupon-popup-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Formats', 'smart-coupon-popup-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'smart-coupon-popup-for-woocommerce' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $custom_raw as $cid => $cfont ) : ?>
							<?php
							$variant_labels = array();
							$fmt_badges     = array();
							if ( ! empty( $cfont['variants'] ) && is_array( $cfont['variants'] ) ) {
								foreach ( $cfont['variants'] as $v ) {
									$variant_labels[] = ( isset( $v['weight'] ) ? $v['weight'] : '400' ) . ' ' . ( isset( $v['style'] ) ? $v['style'] : 'normal' );
									if ( ! empty( $v['files'] ) && is_array( $v['files'] ) ) {
										foreach ( $v['files'] as $fk => $furl ) {
											if ( '' !== trim( (string) $furl ) ) {
												$fmt_badges[ strtoupper( $fk ) ] = true;
											}
										}
									}
								}
							}
							$edit_url = add_query_arg(
								array(
									'page'      => SCP_Admin::MENU_SLUG,
									'tab'       => 'fonts',
									'edit_font' => $cid,
								),
								admin_url( 'admin.php' )
							);
							?>
							<tr>
								<td><strong><?php echo esc_html( $cfont['name'] ); ?></strong></td>
								<td><code dir="ltr"><?php echo esc_html( $cfont['css_family'] ); ?></code></td>
								<td dir="ltr"><?php echo esc_html( implode( ', ', $variant_labels ) ); ?></td>
								<td>
									<?php foreach ( array_keys( $fmt_badges ) as $b_label ) : ?>
										<span class="scp-badge scp-badge--used"><?php echo esc_html( $b_label ); ?></span>
									<?php endforeach; ?>
								</td>
								<td>
									<div class="scp-row-actions">
										<a class="scp-btn scp-btn--sm scp-btn--secondary" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'smart-coupon-popup-for-woocommerce' ); ?></a>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-scp-confirm-delete-font="1">
											<input type="hidden" name="action" value="scp_delete_custom_font" />
											<input type="hidden" name="font_id" value="<?php echo esc_attr( $cid ); ?>" />
											<?php wp_nonce_field( 'scp_delete_custom_font_nonce' ); ?>
											<button type="submit" class="scp-btn scp-btn--sm scp-btn--danger"><?php esc_html_e( 'Delete', 'smart-coupon-popup-for-woocommerce' ); ?></button>
										</form>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>

	<!-- 3. Add / Edit Custom Font Form -->
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card" id="scp-custom-font-form">
		<input type="hidden" name="action" value="scp_save_custom_font" />
		<?php if ( $editing_font ) : ?>
			<input type="hidden" name="scp_font[id]" value="<?php echo esc_attr( $editing_font['id'] ); ?>" />
		<?php endif; ?>
		<?php wp_nonce_field( 'scp_save_custom_font_nonce' ); ?>

		<div class="scp-card__head">
			<div>
				<h3>
					<?php
					echo $editing_font
						? esc_html__( 'Edit Custom Font', 'smart-coupon-popup-for-woocommerce' )
						: esc_html__( 'Add Custom Font', 'smart-coupon-popup-for-woocommerce' );
					?>
				</h3>
				<p><?php esc_html_e( 'All font file formats are optional: provide at least one format per variant (for example, WOFF2 or WOFF only). You can paste a direct URL or select/upload files from the WordPress Media Library.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
			</div>
			<?php if ( $editing_font ) : ?>
				<a class="scp-btn scp-btn--secondary scp-btn--sm" href="<?php echo esc_url( admin_url( 'admin.php?page=' . SCP_Admin::MENU_SLUG . '&tab=fonts' ) ); ?>">
					<?php esc_html_e( 'Cancel Edit', 'smart-coupon-popup-for-woocommerce' ); ?>
				</a>
			<?php endif; ?>
		</div>

		<div class="scp-form-grid">
			<div class="scp-field-group">
				<label for="scp-cf-name"><?php esc_html_e( 'Font display name (required)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-cf-name" type="text" name="scp_font[name]" required value="<?php echo esc_attr( $editing_font ? $editing_font['name'] : '' ); ?>" placeholder="<?php echo esc_attr__( 'e.g. My Brand Font', 'smart-coupon-popup-for-woocommerce' ); ?>" />
			</div>

			<div class="scp-field-group">
				<label for="scp-cf-css"><?php esc_html_e( 'CSS font-family name (optional)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<input id="scp-cf-css" type="text" dir="ltr" name="scp_font[css_family]" value="<?php echo esc_attr( $editing_font ? $editing_font['css_family'] : '' ); ?>" placeholder="MyBrandFont" />
			</div>

			<div class="scp-field-group">
				<label for="scp-cf-fallback"><?php esc_html_e( 'Fallback font stack', 'smart-coupon-popup-for-woocommerce' ); ?></label>
				<select id="scp-cf-fallback" name="scp_font[fallback]">
					<?php $fb = $editing_font && ! empty( $editing_font['fallback'] ) ? $editing_font['fallback'] : 'sans-serif'; ?>
					<option value="sans-serif" <?php selected( $fb, 'sans-serif' ); ?>>sans-serif</option>
					<option value="Tahoma, sans-serif" <?php selected( $fb, 'Tahoma, sans-serif' ); ?>>Tahoma, sans-serif</option>
					<option value="serif" <?php selected( $fb, 'serif' ); ?>>serif</option>
					<option value="monospace" <?php selected( $fb, 'monospace' ); ?>>monospace</option>
				</select>
			</div>
		</div>

		<hr class="scp-divider" />
		<div class="scp-section-head">
			<h4><?php esc_html_e( 'Font Variants (Weight & Style)', 'smart-coupon-popup-for-woocommerce' ); ?></h4>
			<button type="button" class="scp-btn scp-btn--secondary scp-btn--sm" id="scp-add-font-variant">
				+ <?php esc_html_e( 'Add Variant (Weight / Style)', 'smart-coupon-popup-for-woocommerce' ); ?>
			</button>
		</div>

		<div id="scp-font-variants-list" class="scp-font-variants-list">
			<?php foreach ( $form_variants as $idx => $variant ) : ?>
				<div class="scp-font-variant-card" data-scp-variant-row="<?php echo esc_attr( $idx ); ?>">
					<div class="scp-font-variant-head">
						<div class="scp-form-grid scp-font-variant-meta">
							<div class="scp-field-group">
								<label><?php esc_html_e( 'Font weight', 'smart-coupon-popup-for-woocommerce' ); ?></label>
								<select name="scp_font[variants][<?php echo esc_attr( $idx ); ?>][weight]" data-scp-vfield="weight">
									<?php foreach ( $weight_opts as $wv => $wl ) : ?>
										<option value="<?php echo esc_attr( $wv ); ?>" <?php selected( (int) ( isset( $variant['weight'] ) ? $variant['weight'] : 400 ), $wv ); ?>><?php echo esc_html( $wl ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="scp-field-group">
								<label><?php esc_html_e( 'Font style', 'smart-coupon-popup-for-woocommerce' ); ?></label>
								<select name="scp_font[variants][<?php echo esc_attr( $idx ); ?>][style]" data-scp-vfield="style">
									<?php foreach ( $style_opts as $sv => $sl ) : ?>
										<option value="<?php echo esc_attr( $sv ); ?>" <?php selected( isset( $variant['style'] ) ? $variant['style'] : 'normal', $sv ); ?>><?php echo esc_html( $sl ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
						<button type="button" class="scp-btn scp-btn--danger scp-btn--sm" data-scp-remove-variant="1">
							<?php esc_html_e( 'Remove', 'smart-coupon-popup-for-woocommerce' ); ?>
						</button>
					</div>

					<div class="scp-font-files-grid">
						<?php foreach ( $supported_fmts as $ext => $meta ) : ?>
							<?php $fval = isset( $variant['files'][ $ext ] ) ? $variant['files'][ $ext ] : ''; ?>
							<div class="scp-font-file-row">
								<label><?php echo esc_html( $meta['label'] ); ?> <span class="scp-muted-text">(<?php esc_html_e( 'optional', 'smart-coupon-popup-for-woocommerce' ); ?>)</span></label>
								<div class="scp-font-file-input-group">
									<input
										type="url"
										dir="ltr"
										name="scp_font[variants][<?php echo esc_attr( $idx ); ?>][files][<?php echo esc_attr( $ext ); ?>]"
										value="<?php echo esc_attr( $fval ); ?>"
										placeholder="https://example.com/font.<?php echo esc_attr( $ext ); ?>"
										data-scp-vfield="files_<?php echo esc_attr( $ext ); ?>"
										data-scp-ext="<?php echo esc_attr( $ext ); ?>"
									/>
									<button type="button" class="scp-btn scp-btn--secondary scp-btn--sm" data-scp-media-upload="1">
										<?php esc_html_e( 'Media Library', 'smart-coupon-popup-for-woocommerce' ); ?>
									</button>
									<button type="button" class="scp-btn scp-btn--secondary scp-btn--sm" data-scp-clear-input="1" aria-label="<?php echo esc_attr__( 'Clear URL', 'smart-coupon-popup-for-woocommerce' ); ?>">×</button>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="scp-form-footer">
			<button type="submit" class="scp-btn scp-btn--primary">
				<?php
				echo $editing_font
					? esc_html__( 'Update Custom Font', 'smart-coupon-popup-for-woocommerce' )
					: esc_html__( 'Save Custom Font', 'smart-coupon-popup-for-woocommerce' );
				?>
			</button>
		</div>
	</form>
</div>
