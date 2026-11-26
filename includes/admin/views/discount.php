<?php
/**
 * Admin View: Discount Configuration (پیکربندی تخفیف)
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
		<h2>پیکربندی تولید تخفیف تصادفی</h2>
		<p>روش محاسبه درصد تخفیف و محدودیت‌های ووکامرسی کد تخفیف را مشخص کنید. همزمان فقط یک روش انتخاب درصد فعال است.</p>
	</div>

	<div class="scp-method-switch">
		<label class="scp-radio-card">
			<input type="radio" name="scp[method]" value="specific" <?php checked( $disc['method'], 'specific' ); ?> data-scp-discount-method="specific" />
			<div>
				<strong>روش الف: مقادیر درصدی مشخص</strong>
				<span>سیستم به صورت تصادفی یکی از درصدهای مجاز واردشده را انتخاب می‌کند (مثلاً ۵، ۱۰، ۱۵، ۲۰، ۲۵).</span>
			</div>
		</label>
		<label class="scp-radio-card">
			<input type="radio" name="scp[method]" value="range" <?php checked( $disc['method'], 'range' ); ?> data-scp-discount-method="range" />
			<div>
				<strong>روش ب: بازه حداقل و حداکثر</strong>
				<span>سیستم یک عدد صحیح تصادفی بین حداقل و حداکثر تعیین‌شده انتخاب می‌کند (مثلاً بین ۵٪ تا ۳۰٪).</span>
			</div>
		</label>
	</div>

	<div class="scp-form-grid">
		<div class="scp-field-group scp-span-2" data-scp-method-panel="specific">
			<label for="scp-specific-values">درصدهای مجاز (با کاما یا فاصله جدا کنید، از ۱ تا ۹۹)</label>
			<input id="scp-specific-values" type="text" dir="ltr" name="scp[specific_values_raw]" value="<?php echo esc_attr( implode( ', ', (array) $disc['specific_values'] ) ); ?>" placeholder="5, 10, 15, 20, 25" />
		</div>

		<div class="scp-field-group" data-scp-method-panel="range">
			<label for="scp-range-min">حداقل درصد تخفیف (٪)</label>
			<input id="scp-range-min" type="number" min="1" max="99" name="scp[range_min]" value="<?php echo esc_attr( (int) $disc['range_min'] ); ?>" />
		</div>

		<div class="scp-field-group" data-scp-method-panel="range">
			<label for="scp-range-max">حداکثر درصد تخفیف (٪)</label>
			<input id="scp-range-max" type="number" min="1" max="99" name="scp[range_max]" value="<?php echo esc_attr( (int) $disc['range_max'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-prefix">پیشوند کد تخفیف</label>
			<input id="scp-prefix" type="text" dir="ltr" maxlength="12" name="scp[prefix]" value="<?php echo esc_attr( $disc['prefix'] ); ?>" placeholder="OFF" />
		</div>

		<div class="scp-field-group">
			<label for="scp-code-length">طول بخش تصادفی کد (۴ تا ۲۰ کاراکتر)</label>
			<input id="scp-code-length" type="number" min="4" max="20" name="scp[code_length]" value="<?php echo esc_attr( (int) $disc['code_length'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-code-format">فرمت کاراکترهای کد</label>
			<select id="scp-code-format" name="scp[code_format]">
				<option value="alphanumeric" <?php selected( $disc['code_format'], 'alphanumeric' ); ?>>حروف و اعداد انگلیسی (خوانا)</option>
				<option value="alphabetic" <?php selected( $disc['code_format'], 'alphabetic' ); ?>>فقط حروف بزرگ انگلیسی</option>
				<option value="numeric" <?php selected( $disc['code_format'], 'numeric' ); ?>>فقط اعداد</option>
			</select>
		</div>

		<div class="scp-field-group">
			<label for="scp-min-cart">حداقل مبلغ سبد خرید (۰ برای بدون محدودیت)</label>
			<input id="scp-min-cart" type="number" min="0" step="1000" name="scp[min_cart_amount]" value="<?php echo esc_attr( (float) $disc['min_cart_amount'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-max-disc">سقف مبلغ تخفیف (۰ برای نامحدود)</label>
			<input id="scp-max-disc" type="number" min="0" step="1000" name="scp[max_discount_amount]" value="<?php echo esc_attr( (float) $disc['max_discount_amount'] ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-prod-ids">شناسه محصولات مجاز (اختیاری، با کاما جدا کنید)</label>
			<input id="scp-prod-ids" type="text" dir="ltr" name="scp[product_ids]" value="<?php echo esc_attr( implode( ', ', (array) $disc['product_ids'] ) ); ?>" placeholder="12, 45, 78" />
		</div>

		<div class="scp-field-group">
			<label for="scp-ex-prod-ids">شناسه محصولات مستثنی (اختیاری)</label>
			<input id="scp-ex-prod-ids" type="text" dir="ltr" name="scp[excluded_product_ids]" value="<?php echo esc_attr( implode( ', ', (array) $disc['excluded_product_ids'] ) ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-cat-ids">شناسه دسته‌های مجاز (اختیاری)</label>
			<input id="scp-cat-ids" type="text" dir="ltr" name="scp[category_ids]" value="<?php echo esc_attr( implode( ', ', (array) $disc['category_ids'] ) ); ?>" />
		</div>

		<div class="scp-field-group">
			<label for="scp-ex-cat-ids">شناسه دسته‌های مستثنی (اختیاری)</label>
			<input id="scp-ex-cat-ids" type="text" dir="ltr" name="scp[excluded_category_ids]" value="<?php echo esc_attr( implode( ', ', (array) $disc['excluded_category_ids'] ) ); ?>" />
		</div>
	</div>

	<div class="scp-fields-stack">
		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[individual_use]" value="1" <?php checked( ! empty( $disc['individual_use'] ) ); ?> />
			<div>
				<strong>استفاده انفرادی (Individual Use)</strong>
				<span>این کد با سایر کدهای تخفیف در یک سفارش قابل ترکیب نباشد.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[exclude_sale_items]" value="1" <?php checked( ! empty( $disc['exclude_sale_items'] ) ); ?> />
			<div>
				<strong>عدم اعمال روی محصولات حراج (Sale Items)</strong>
				<span>کد تخفیف فقط روی کالاهای بدون تخفیف ویژه اعمال شود.</span>
			</div>
		</label>

		<label class="scp-toggle-row">
			<input type="checkbox" name="scp[free_shipping]" value="1" <?php checked( ! empty( $disc['free_shipping'] ) ); ?> />
			<div>
				<strong>همراه با ارسال رایگان ووکامرس</strong>
				<span>در صورت فعال بودن روش ارسال رایگان بر پایه کوپن در ووکامرس، ارسال را رایگان کند.</span>
			</div>
		</label>
	</div>

	<div class="scp-form-footer">
		<button type="submit" class="scp-btn scp-btn--primary">ذخیره پیکربندی تخفیف</button>
	</div>
</form>
