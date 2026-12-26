<?php
/**
 * Admin View: Discount Configuration
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$disc = $settings['discount'];
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="scp-form-card">
	<input type="hidden" name="action" value="scp_save_settings" />
	<input type="hidden" name="scp_section" value="discount" />
	<?php wp_nonce_field( 'scp_save_settings_nonce' ); ?>

	<div class="scp-card__head">
		<h2><?php esc_html_e( 'Random Discount Configuration', 'smart-coupon-popup-for-woocommerce' ); ?></h2>
		<p><?php esc_html_e( 'Choose how discount percentages are picked and define WooCommerce coupon restrictions. Only one method is active at a time.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
	</div>

	<div class="scp-method-switch">
		<label class="scp-radio-card">
			<input type="radio" name="scp[method]" value="specific" <?php checked( $disc['method'], 'specific' ); ?> data-scp-discount-method="specific" />
			<div>
				<strong><?php esc_html_e( 'Method A: Specific percentage values', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Randomly picks one percentage from your allowed list (e.g., 5, 10, 15, 20, 25).', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>
		<label class="scp-radio-card">
			<input type="radio" name="scp[method]" value="range" <?php checked( $disc['method'], 'range' ); ?> data-scp-discount-method="range" />
			<div>
				<strong><?php esc_html_e( 'Method B: Minimum and maximum range', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Picks a random whole integer between your minimum and maximum percentages (e.g., 5% to 30%).', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>
	</div>

	<div class="scp-form-grid">
		<div class="scp-field-group scp-span-2" data-scp-method-panel="specific">
			<label for="scp-specific-values"><?php esc_html_e( 'Allowed percentages (comma or space separated, 1 to 99)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-specific-values" type="text" dir="ltr" name="scp[specific_values_raw]" value="<?php echo esc_attr( implode( ', ', (array) $disc['specific_values'] ) ); ?>" placeholder="5, 10, 15, 20, 25" />
		</div>

		<div class="scp-field-group" data-scp-method-panel="range">
			<label for="scp-range-min"><?php esc_html_e( 'Minimum discount percentage (%)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-range-min" type="number" min="1" max="99" name="scp[range_min]" value="<?php echo esc_attr( (int) $disc['range_min'] ); ?>" />
		</div>

		<div class="scp-field-group" data-scp-method-panel="range">
			<label for="scp-range-max"><?php esc_html_e( 'Maximum discount percentage (%)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-range-max" type="number" min="1" max="99" name="scp[range_max]" value="<?php echo esc_attr( (int) $disc['range_max'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-prefix"><?php esc_html_e( 'Coupon code prefix', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-prefix" type="text" dir="ltr" maxlength="12" name="scp[prefix]" value="<?php echo esc_attr( $disc['prefix'] ); ?>" placeholder="OFF" />
		</div>

		<div class="scp-field-group">
			<label for="scp-code-length"><?php esc_html_e( 'Random part length (4 to 20 characters)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-code-length" type="number" min="4" max="20" name="scp[code_length]" value="<?php echo esc_attr( (int) $disc['code_length'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-code-format"><?php esc_html_e( 'Code character format', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<select id="scp-code-format" name="scp[code_format]">
				<option value="alphanumeric" <?php selected( $disc['code_format'], 'alphanumeric' ); ?>><?php esc_html_e( 'Alphanumeric (readable letters & digits)', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="alphabetic" <?php selected( $disc['code_format'], 'alphabetic' ); ?>><?php esc_html_e( 'Uppercase letters only', 'smart-coupon-popup-for-woocommerce' ); ?></option>
				<option value="numeric" <?php selected( $disc['code_format'], 'numeric' ); ?>><?php esc_html_e( 'Digits only', 'smart-coupon-popup-for-woocommerce' ); ?></option>
			</select>
		</div>

		<div class="scp-field-group">
			<label for="scp-min-cart"><?php esc_html_e( 'Minimum cart spend (0 for no limit)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-min-cart" type="number" min="0" step="1000" name="scp[min_cart_amount]" value="<?php echo esc_attr( (float) $disc['min_cart_amount'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-max-disc"><?php esc_html_e( 'Maximum discount cap (0 for unlimited)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-max-disc" type="number" min="0" step="1000" name="scp[max_discount_amount]" value="<?php echo esc_attr( (float) $disc['max_discount_amount'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-prod-ids"><?php esc_html_e( 'Allowed product IDs (optional, comma separated)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-prod-ids" type="text" dir="ltr" name="scp[product_ids]" value="<?php echo esc_attr( implode( ', ', (array) $disc['product_ids'] ) ); ?>" placeholder="12, 45, 78" />
		</div>

		<div class="scp-field-group">
			<label for="scp-ex-prod-ids"><?php esc_html_e( 'Excluded product IDs (optional)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-ex-prod-ids" type="text" dir="ltr" name="scp[excluded_product_ids]" value="<?php echo esc_attr( implode( ', ', (array) $disc['excluded_product_ids'] ) ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-cat-ids"><?php esc_html_e( 'Allowed category IDs (optional)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-cat-ids" type="text" dir="ltr" name="scp[category_ids]" value="<?php echo esc_attr( implode( ', ', (array) $disc['category_ids'] ) ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-ex-cat-ids"><?php esc_html_e( 'Excluded category IDs (optional)', 'smart-coupon-popup-for-woocommerce' ); ?></label>
			<input id="scp-ex-cat-ids" type="text" dir="ltr" name="scp[excluded_category_ids]" value="<?php echo esc_attr( implode( ', ', (array) $disc['excluded_category_ids'] ) ); ?>" />
		</div>
	</div>

	<div class="scp-fields-stack">
		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[individual_use]" value="1" <?php checked( ! empty( $disc['individual_use'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Individual use only', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Prevent combining this coupon with other coupons in the same order.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[exclude_sale_items]" value="1" <?php checked( ! empty( $disc['exclude_sale_items'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Exclude sale items', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Apply the discount only to full-priced items.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[free_shipping]" value="1" <?php checked( ! empty( $disc['free_shipping'] ) ); ?> />
			<div>
				<strong><?php esc_html_e( 'Allow free shipping', 'smart-coupon-popup-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Grant free shipping when a WooCommerce coupon-based free shipping method is enabled.', 'smart-coupon-popup-for-woocommerce' ); ?></span>
			</div>
		</label>
	</div>

	<div class="scp-form-footer">
		<button type="submit" class="scp-btn scp-btn--primary"><?php esc_html_e( 'Save Discount Configuration', 'smart-coupon-popup-for-woocommerce' ); ?></button>
	</div>
</form>
