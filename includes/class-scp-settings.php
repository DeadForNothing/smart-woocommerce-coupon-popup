<?php
/**
 * Settings schema, Persian defaults, validation, and sanitization.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Central settings repository for the plugin.
 */
class SCP_Settings {

	const OPTION_KEY = 'scp_settings';

	/**
	 * Get all available popup design definitions (8 interactive styles).
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function get_designs() {
		return array(
			'lucky_wheel'    => array(
				'slug'        => 'lucky_wheel',
				'name'        => 'گردونه شانس',
				'description' => 'گردونه چرخان با بخش‌های درصدی، نشانگر دقیق و برجسته‌سازی جایزه برنده پس از توقف',
			),
			'mystery_reveal' => array(
				'slug'        => 'mystery_reveal',
				'name'        => 'کشف تخفیف مرموز',
				'description' => 'کارت رمزآلود مینیمال با انیمیشن بازگشایی و نمایش فوری درصد و کد تخفیف',
			),
			'scratch_card'   => array(
				'slug'        => 'scratch_card',
				'name'        => 'کارت خراشیدنی',
				'description' => 'کارت طلایی قابل خراشیدن با ماوس و لمس موبایل به همراه گزینه دسترس‌پذیر صفحه‌کلید',
			),
			'gift_box'       => array(
				'slug'        => 'gift_box',
				'name'        => 'جعبه هدیه اسرارآمیز',
				'description' => 'جعبه هدیه روبان‌دار تعاملی که با کلیک باز شده و کد تخفیف را نمایش می‌دهد',
			),
			'pick_gift'      => array(
				'slug'        => 'pick_gift',
				'name'        => 'انتخاب هدیه دلخواه',
				'description' => 'سه کارت هدیه متمایز برای انتخاب بازدیدکننده و دریافت تخفیف تصادفی اختصاصی',
			),
			'mystery_vault'  => array(
				'slug'        => 'mystery_vault',
				'name'        => 'گاوصندوق اسرارآمیز',
				'description' => 'درب گاوصندوق فلزی با قفل چرخشی تعاملی که با چرخش رمز باز شده و تخفیف را آشکار می‌کند',
			),
			'lucky_envelope' => array(
				'slug'        => 'lucky_envelope',
				'name'        => 'پاکت شانس',
				'description' => 'سه پاکت هدیه رنگارنگ و مهروموم‌شده که با انتخاب هر پاکت، کارت تخفیف از درون آن خارج می‌شود',
			),
			'discount_puzzle' => array(
				'slug'        => 'discount_puzzle',
				'name'        => 'پازل تخفیف',
				'description' => 'پازل کاشی‌های تعاملی سبک با پشتیبانی از لمس و صفحه‌کلید که پس از تکمیل کد تخفیف را نمایش می‌دهد',
			),
		);
	}

	/**
	 * Default global appearance tokens (preserving original defaults when unchanged).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_appearance() {
		return array(
			'bg_type'              => 'solid', // solid | gradient.
			'bg_color'             => '', // Empty uses theme light/dark default.
			'bg_gradient_start'    => '#FAF8F5',
			'bg_gradient_end'      => '#EFECE4',
			'bg_gradient_angle'    => 135,
			'bg_image_url'         => '',
			'text_color'           => '',
			'secondary_text_color' => '',
			'backdrop_color'       => '#141518',
			'backdrop_opacity'     => 62,
			'primary_btn_bg'       => '',
			'primary_btn_text'     => '#FFFFFF',
			'primary_btn_hover_bg' => '',
			'secondary_btn_bg'     => 'transparent',
			'secondary_btn_text'   => '',
			'btn_border_color'     => '',
			'btn_border_radius'    => 8,
			'btn_size'             => 'md', // sm | md | lg.
			'btn_font_weight'      => 700,
			'border_radius'        => 14,
			'border_color'         => '',
			'shadow_preset'        => 'medium', // none | subtle | medium | strong.
			'max_width'            => 780,
			'padding'              => 28,
			'spacing'              => 'normal', // compact | normal | relaxed.
			'heading_size'         => 22,
			'body_size'            => 14,
			'animation_style'      => 'scale', // none | fade | scale | slide_up.
			'animation_duration'   => 240,
			'close_btn_style'      => 'outlined', // outlined | filled | minimal.
			'close_btn_size'       => 44,
		);
	}

	/**
	 * Return style-specific content schema definitions for dynamic admin fields.
	 *
	 * @return array<string, array<string, array<string, string>>>
	 */
	public static function get_per_design_field_schema() {
		return array(
			'lucky_wheel'     => array(
				'title'               => array( 'label' => 'عنوان گردونه', 'type' => 'text' ),
				'subtitle'            => array( 'label' => 'زیرعنوان گردونه', 'type' => 'text' ),
				'description'         => array( 'label' => 'توضیحات گردونه', 'type' => 'textarea' ),
				'promo_text'          => array( 'label' => 'متن معرفی بالای تیتر', 'type' => 'text' ),
				'instruction_text'    => array( 'label' => 'راهنمای گردونه و نشانگر', 'type' => 'text' ),
				'action_button'       => array( 'label' => 'متن دکمه چرخش', 'type' => 'text' ),
				'loading_message'     => array( 'label' => 'پیام حین چرخش و پردازش', 'type' => 'text' ),
				'success_title'       => array( 'label' => 'عنوان نتیجه برنده', 'type' => 'text' ),
				'success_description' => array( 'label' => 'توضیح نتیجه برنده', 'type' => 'text' ),
				'coupon_message'      => array( 'label' => 'متن معرفی کد تخفیف ({percent})', 'type' => 'text' ),
				'unavailable_message' => array( 'label' => 'پیام در دسترس نبودن یا تلاش مجدد', 'type' => 'text' ),
			),
			'mystery_reveal'  => array(
				'title'               => array( 'label' => 'عنوان کارت مرموز', 'type' => 'text' ),
				'subtitle'            => array( 'label' => 'زیرعنوان کارت', 'type' => 'text' ),
				'description'         => array( 'label' => 'توضیحات کارت', 'type' => 'textarea' ),
				'promo_text'          => array( 'label' => 'متن معرفی بالای تیتر', 'type' => 'text' ),
				'seal_caption'        => array( 'label' => 'برچسب روی مهر کارت', 'type' => 'text' ),
				'action_button'       => array( 'label' => 'متن دکمه نمایش تخفیف', 'type' => 'text' ),
				'reveal_anim_message' => array( 'label' => 'پیام حین انیمیشن بازگشایی', 'type' => 'text' ),
				'success_title'       => array( 'label' => 'عنوان تخفیف آشکارشده', 'type' => 'text' ),
				'success_description' => array( 'label' => 'توضیح کوپن آشکارشده', 'type' => 'text' ),
				'coupon_message'      => array( 'label' => 'متن معرفی کد تخفیف ({percent})', 'type' => 'text' ),
			),
			'scratch_card'    => array(
				'title'               => array( 'label' => 'عنوان کارت خراشیدنی', 'type' => 'text' ),
				'subtitle'            => array( 'label' => 'زیرعنوان کارت', 'type' => 'text' ),
				'description'         => array( 'label' => 'توضیحات قبل از خراش', 'type' => 'textarea' ),
				'promo_text'          => array( 'label' => 'متن معرفی بالای تیتر', 'type' => 'text' ),
				'instruction_text'    => array( 'label' => 'راهنمای خراشیدن کارت', 'type' => 'text' ),
				'scratch_hint'        => array( 'label' => 'متن روی لایه پوششی کارت', 'type' => 'text' ),
				'action_button'       => array( 'label' => 'متن دکمه آماده‌سازی کارت', 'type' => 'text' ),
				'keyboard_hint'       => array( 'label' => 'برچسب دکمه دسترس‌پذیر صفحه‌کلید', 'type' => 'text' ),
				'completion_message'  => array( 'label' => 'پیام پس از تکمیل خراش', 'type' => 'text' ),
				'success_title'       => array( 'label' => 'عنوان نتیجه برنده', 'type' => 'text' ),
				'coupon_message'      => array( 'label' => 'متن معرفی کد تخفیف ({percent})', 'type' => 'text' ),
			),
			'gift_box'        => array(
				'title'               => array( 'label' => 'عنوان جعبه هدیه', 'type' => 'text' ),
				'subtitle'            => array( 'label' => 'زیرعنوان جعبه', 'type' => 'text' ),
				'description'         => array( 'label' => 'توضیحات جعبه هدیه', 'type' => 'textarea' ),
				'promo_text'          => array( 'label' => 'متن معرفی بالای تیتر', 'type' => 'text' ),
				'action_button'       => array( 'label' => 'متن دکمه باز کردن جعبه', 'type' => 'text' ),
				'opening_message'     => array( 'label' => 'پیام حین باز شدن جعبه', 'type' => 'text' ),
				'success_title'       => array( 'label' => 'عنوان هدیه آشکارشده', 'type' => 'text' ),
				'success_description' => array( 'label' => 'توضیح برنده شدن', 'type' => 'text' ),
				'coupon_message'      => array( 'label' => 'متن معرفی کد تخفیف ({percent})', 'type' => 'text' ),
			),
			'pick_gift'       => array(
				'title'               => array( 'label' => 'عنوان اصلی انتخاب هدیه', 'type' => 'text' ),
				'subtitle'            => array( 'label' => 'زیرعنوان انتخاب هدیه', 'type' => 'text' ),
				'description'         => array( 'label' => 'توضیحات انتخاب هدیه', 'type' => 'textarea' ),
				'promo_text'          => array( 'label' => 'متن معرفی بالای تیتر', 'type' => 'text' ),
				'instruction_text'    => array( 'label' => 'راهنمای انتخاب کارت', 'type' => 'text' ),
				'card_1_title'        => array( 'label' => 'عنوان کارت اول', 'type' => 'text' ),
				'card_1_desc'         => array( 'label' => 'برچسب/توضیح کارت اول', 'type' => 'text' ),
				'card_2_title'        => array( 'label' => 'عنوان کارت دوم', 'type' => 'text' ),
				'card_2_desc'         => array( 'label' => 'برچسب/توضیح کارت دوم', 'type' => 'text' ),
				'card_3_title'        => array( 'label' => 'عنوان کارت سوم', 'type' => 'text' ),
				'card_3_desc'         => array( 'label' => 'برچسب/توضیح کارت سوم', 'type' => 'text' ),
				'action_button'       => array( 'label' => 'متن دکمه ثبت انتخاب', 'type' => 'text' ),
				'success_title'       => array( 'label' => 'عنوان نتیجه انتخاب', 'type' => 'text' ),
				'coupon_message'      => array( 'label' => 'متن معرفی کد تخفیف ({percent})', 'type' => 'text' ),
			),
			'mystery_vault'   => array(
				'title'               => array( 'label' => 'عنوان گاوصندوق', 'type' => 'text' ),
				'subtitle'            => array( 'label' => 'زیرعنوان گاوصندوق', 'type' => 'text' ),
				'description'         => array( 'label' => 'توضیحات گاوصندوق', 'type' => 'textarea' ),
				'promo_text'          => array( 'label' => 'متن معرفی بالای تیتر', 'type' => 'text' ),
				'instruction_text'    => array( 'label' => 'راهنمای چرخاندن قفل رمز', 'type' => 'text' ),
				'action_button'       => array( 'label' => 'متن دکمه باز کردن قفل', 'type' => 'text' ),
				'unlocking_message'   => array( 'label' => 'پیام حین باز شدن گاوصندوق', 'type' => 'text' ),
				'success_title'       => array( 'label' => 'عنوان موفقیت بازگشایی', 'type' => 'text' ),
				'success_description' => array( 'label' => 'توضیح تخفیف داخل گاوصندوق', 'type' => 'text' ),
				'coupon_message'      => array( 'label' => 'متن معرفی کد تخفیف ({percent})', 'type' => 'text' ),
			),
			'lucky_envelope'  => array(
				'title'               => array( 'label' => 'عنوان انتخاب پاکت شانس', 'type' => 'text' ),
				'subtitle'            => array( 'label' => 'زیرعنوان پاکت شانس', 'type' => 'text' ),
				'description'         => array( 'label' => 'توضیحات پاکت شانس', 'type' => 'textarea' ),
				'promo_text'          => array( 'label' => 'متن معرفی بالای تیتر', 'type' => 'text' ),
				'instruction_text'    => array( 'label' => 'راهنمای انتخاب پاکت', 'type' => 'text' ),
				'envelope_1_label'    => array( 'label' => 'برچسب پاکت اول', 'type' => 'text' ),
				'envelope_2_label'    => array( 'label' => 'برچسب پاکت دوم', 'type' => 'text' ),
				'envelope_3_label'    => array( 'label' => 'برچسب پاکت سوم', 'type' => 'text' ),
				'opening_message'     => array( 'label' => 'پیام حین باز شدن پاکت', 'type' => 'text' ),
				'action_button'       => array( 'label' => 'متن دکمه باز کردن پاکت', 'type' => 'text' ),
				'success_title'       => array( 'label' => 'عنوان جایزه پاکت', 'type' => 'text' ),
				'coupon_message'      => array( 'label' => 'متن معرفی کد تخفیف ({percent})', 'type' => 'text' ),
			),
			'discount_puzzle' => array(
				'title'               => array( 'label' => 'عنوان پازل تخفیف', 'type' => 'text' ),
				'subtitle'            => array( 'label' => 'زیرعنوان پازل', 'type' => 'text' ),
				'description'         => array( 'label' => 'توضیحات پازل', 'type' => 'textarea' ),
				'promo_text'          => array( 'label' => 'متن معرفی بالای تیتر', 'type' => 'text' ),
				'instruction_text'    => array( 'label' => 'راهنمای حل پازل', 'type' => 'text' ),
				'action_button'       => array( 'label' => 'متن دکمه شروع / دریافت کد', 'type' => 'text' ),
				'keyboard_alt_label'  => array( 'label' => 'برچسب دکمه حل خودکار (دسترس‌پذیر)', 'type' => 'text' ),
				'completion_message'  => array( 'label' => 'پیام تکمیل پازل', 'type' => 'text' ),
				'success_title'       => array( 'label' => 'عنوان موفقیت پازل', 'type' => 'text' ),
				'coupon_message'      => array( 'label' => 'متن معرفی کد تخفیف ({percent})', 'type' => 'text' ),
			),
		);
	}

	/**
	 * Return complete default settings in Persian.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		$design_content_defaults = array(
			'lucky_wheel'     => array(
				'independent_mode'    => false,
				'title'               => 'گردونه تخفیف فروشگاه را بچرخانید',
				'subtitle'            => 'شانس خود را برای دریافت کد تخفیف اختصاصی امتحان کنید',
				'description'         => 'ایمیل خود را وارد کرده و گردونه را بچرخانید. کد تخفیف درصدی شما بلافاصله فعال می‌شود.',
				'action_button'       => 'چرخاندن گردونه',
				'promo_text'          => 'ویژه سفارش‌های ثبت‌شده با همین نشانی ایمیل',
				'instruction_text'    => 'نشانگر بالای گردونه روی درصد برنده متوقف می‌شود.',
				'loading_message'     => 'گردونه در حال چرخش است...',
				'unavailable_message' => 'در حال حاضر امکان چرخش مجدد وجود ندارد. لطفاً کمی بعد تلاش کنید.',
			),
			'mystery_reveal'  => array(
				'independent_mode'    => false,
				'title'               => 'تخفیف مرموز امروز شما آماده است',
				'subtitle'            => 'درصد تخفیف اختصاصی پشت این کارت پنهان شده است',
				'description'         => 'برای باز کردن کارت تخفیف و صدور کد درصدی، فرم زیر را تکمیل کنید.',
				'action_button'       => 'نمایش تخفیف من',
				'promo_text'          => 'تخفیف تصادفی واقعی قابل استفاده در صفحه تسویه‌حساب',
				'seal_caption'        => 'تخفیف پنهان',
				'reveal_anim_message' => 'در حال باز کردن مهر کارت...',
			),
			'scratch_card'    => array(
				'independent_mode'   => false,
				'title'              => 'کارت تخفیف خود را بخراشید',
				'subtitle'           => 'درصد هدیه شما زیر لایه پوششی قرار دارد',
				'description'        => 'پس از ثبت اطلاعات، لایه طلایی را با ماوس یا انگشت بخراشید.',
				'action_button'      => 'آماده‌سازی کارت شانس',
				'promo_text'         => 'با انگشت یا ماوس روی کارت بکشید تا کد نمایان شود',
				'instruction_text'   => 'روی سطح طلایی کارت بکشید تا کد تخفیف نمایان شود.',
				'scratch_hint'       => 'این قسمت را بخراشید',
				'keyboard_hint'      => 'خراش خودکار کارت (دسترس‌پذیر)',
				'completion_message' => 'کارت با موفقیت خراشیده شد!',
			),
			'gift_box'        => array(
				'independent_mode' => false,
				'title'            => 'یک جعبه هدیه برای شما آماده کرده‌ایم',
				'subtitle'         => 'درون این بسته یک کد تخفیف درصدی قرار دارد',
				'description'      => 'ایمیل خود را وارد کنید و دکمه باز کردن جعبه را بزنید.',
				'action_button'    => 'باز کردن جعبه هدیه',
				'promo_text'       => 'هدیه خرید اول و مشتریان مهمان فروشگاه',
				'opening_message'  => 'در حال باز کردن جعبه هدیه...',
			),
			'pick_gift'       => array(
				'independent_mode' => false,
				'title'            => 'یکی از سه کارت هدیه را انتخاب کنید',
				'subtitle'         => 'هر کارت حاوی یک درصد تخفیف تصادفی است',
				'description'      => 'ایمیل خود را بنویسید و کارت دلخواه خود را لمس کنید تا کد تخفیف ساخته شود.',
				'action_button'    => 'دریافت کارت انتخاب‌شده',
				'promo_text'       => 'فقط یک انتخاب برای هر بازدیدکننده مجاز است',
				'instruction_text' => 'ابتدا فرم را تکمیل کرده و سپس یکی از سه کارت زیر را انتخاب کنید.',
				'card_1_title'     => 'کارت اول',
				'card_1_desc'      => 'گزینه الف',
				'card_2_title'     => 'کارت دوم',
				'card_2_desc'      => 'گزینه ب',
				'card_3_title'     => 'کارت سوم',
				'card_3_desc'      => 'گزینه ج',
			),
			'mystery_vault'   => array(
				'independent_mode'  => false,
				'title'             => 'گاوصندوق تخفیف را باز کنید',
				'subtitle'          => 'کد تخفیف اختصاصی شما درون گاوصندوق نگهداری می‌شود',
				'description'       => 'رمز چرخشی قفل را بچرخانید یا دکمه بازگشایی را بزنید تا درصد تخفیف شما آشکار شود.',
				'action_button'     => 'باز کردن گاوصندوق',
				'promo_text'        => 'تخفیف محرمانه ویژه مشتریان فروشگاه',
				'instruction_text'  => 'روی صفحه رمز کلیک کنید یا دکمه باز کردن گاوصندوق را بزنید.',
				'unlocking_message' => 'در حال باز کردن قفل گاوصندوق...',
			),
			'lucky_envelope'  => array(
				'independent_mode' => false,
				'title'            => 'یکی از پاکت‌های شانس را باز کنید',
				'subtitle'         => 'کارت تخفیف درصدی شما درون یکی از این پاکت‌ها قرار دارد',
				'description'      => 'ایمیل خود را وارد کرده و پاکت دلخواه خود را برای دریافت تخفیف انتخاب کنید.',
				'action_button'    => 'باز کردن پاکت انتخاب‌شده',
				'promo_text'       => 'هدیه ویژه خرید امروز',
				'instruction_text' => 'یکی از سه پاکت زیر را لمس کنید تا جایزه نمایان شود.',
				'envelope_1_label' => 'پاکت فیروزه‌ای',
				'envelope_2_label' => 'پاکت یاقوتی',
				'envelope_3_label' => 'پاکت طلایی',
				'opening_message'  => 'در حال باز کردن پاکت...',
			),
			'discount_puzzle' => array(
				'independent_mode'   => false,
				'title'              => 'پازل را کامل کنید و تخفیف بگیرید',
				'subtitle'           => 'با مرتب کردن قطعات ۱ تا ۴، کد تخفیف درصدی خود را آزاد کنید',
				'description'        => 'روی دو قطعه کنار هم بزنید تا جابه‌جا شوند. پس از مرتب شدن قطعات، تخفیف شما صادر می‌شود.',
				'action_button'      => 'تایید پازل و دریافت کد',
				'promo_text'         => 'چالش سریع برای دریافت کد تخفیف واقعی',
				'instruction_text'   => 'قطعات را از ۱ تا ۴ مرتب کنید یا از دکمه تکمیل خودکار استفاده نمایید.',
				'keyboard_alt_label' => 'تکمیل خودکار پازل (دسترس‌پذیر)',
				'completion_message' => 'پازل کامل شد! در حال صدور کد تخفیف...',
			),
		);

		return array(
			'general'  => array(
				'enabled'            => true,
				'auto_popup_enabled' => true,
				'require_email'      => true,
				'collect_phone'      => false,
				'phone_required'     => false,
				'show_privacy_check' => false,
				'track_statistics'   => true,
			),
			'design'   => array(
				'active_design'       => 'lucky_wheel',
				'theme_mode'          => 'auto', // light | dark | auto.
				'font_family'         => 'dana',
				'font_body_weight'    => 400,
				'font_heading_weight' => 700,
				'accent_color'        => '#B93822',
				'appearance'          => self::get_default_appearance(),
				'content'             => array(
					'use_per_design'      => true,
					'title'               => 'تخفیف ویژه خرید برای شما آماده است',
					'subtitle'            => 'کد تخفیف اختصاصی خود را همین حالا دریافت کنید',
					'description'         => 'ایمیل خود را وارد کنید تا کد تخفیف درصدی تصادفی فقط برای شما ساخته شود.',
					'email_label'         => 'نشانی ایمیل',
					'email_placeholder'   => 'name@example.com',
					'phone_label'         => 'شماره موبایل (اختیاری)',
					'phone_placeholder'   => '09123456789',
					'action_button'       => 'دریافت کد تخفیف',
					'secondary_button'    => 'فعلاً نیازی ندارم',
					'success_title'       => 'تبریک! کد تخفیف شما آماده است',
					'success_description' => 'این کد در صفحه تسویه‌حساب ووکامرس قابل اعمال است.',
					'coupon_message'      => 'کد تخفیف {percent}٪ اختصاصی شما:',
					'copy_button'         => 'کپی کد تخفیف',
					'copied_message'      => 'کد با موفقیت کپی شد',
					'expiration_message'  => 'اعتبار این کد تا {expires} است.',
					'already_claimed_msg' => 'شما قبلاً با این ایمیل یا مرورگر کد تخفیف خود را دریافت کرده‌اید.',
					'invalid_email_msg'   => 'لطفاً یک نشانی ایمیل معتبر وارد کنید.',
					'invalid_phone_msg'   => 'لطفاً شماره موبایل معتبر وارد کنید.',
					'rate_limit_msg'      => 'تعداد درخواست‌های شما بیش از حد مجاز است. لطفاً کمی بعد دوباره تلاش کنید.',
					'generic_error_msg'   => 'خطایی در صدور کد تخفیف رخ داد. لطفاً دوباره امتحان کنید.',
					'loading_message'     => 'در حال بررسی و صدور کد تخفیف...',
					'retry_message'       => 'لطفاً اتصال خود را بررسی کرده و دوباره تلاش کنید.',
					'close_label'         => 'بستن پنجره',
					'privacy_notice'      => 'ایمیل شما تنها برای ثبت محدودیت استفاده روی کد تخفیف و جلوگیری از تکرار ذخیره می‌شود.',
					'promo_text'          => 'قابل استفاده در سفارش‌های مهمان و بدون نیاز به ثبت‌نام',
					'per_design'          => $design_content_defaults,
				),
			),
			'discount' => array(
				'method'                => 'specific', // specific | range.
				'specific_values'       => array( 5, 10, 15, 20, 25 ),
				'range_min'             => 5,
				'range_max'             => 30,
				'prefix'                => 'OFF',
				'code_length'           => 8,
				'code_format'           => 'alphanumeric', // alphanumeric | alphabetic | numeric.
				'min_cart_amount'       => 0,
				'max_discount_amount'   => 0,
				'individual_use'        => true,
				'exclude_sale_items'    => false,
				'free_shipping'         => false,
				'product_ids'           => array(),
				'excluded_product_ids'  => array(),
				'category_ids'          => array(),
				'excluded_category_ids' => array(),
			),
			'coupon'   => array(
				'expiration_preset'         => '24_hours',
				'custom_hours'              => 48,
				'usage_limit_mode'          => 'once',
				'usage_limit'               => 1,
				'usage_limit_per_user_mode' => 'once',
				'usage_limit_per_user'      => 1,
				'bind_to_email'             => true,
				'one_per_email'             => true,
				'one_per_browser'           => false,
				'claim_frequency'           => 'once',
				'claim_cooldown_days'       => 30,
				'allow_registered'          => true,
				'allow_after_expiry'        => false,
			),
			'display'  => array(
				'delay_seconds'              => 3,
				'cooldown_hours'             => 24,
				'apply_cooldown_all_pages'   => true,
				'shortcode_respect_cooldown' => false,
				'first_visit_only'           => false,
				'frequency'                  => 'cooldown_hours',
				'redisplay_days'             => 7,
				'hide_if_claimed'            => false,
				'enable_mobile'              => true,
				'enable_desktop'             => true,
				'targeting_mode'             => 'all',
				'target_page_ids'            => array(),
				'wc_pages'                   => array(
					'shop'     => true,
					'product'  => true,
					'cart'     => false,
					'checkout' => false,
					'account'  => false,
				),
				'shortcode'                  => array(
					'button_text'  => 'دریافت کد تخفیف شانس',
					'button_style' => 'solid',
					'button_size'  => 'md',
					'alignment'    => 'center',
					'bg_color'     => '#B93822',
					'text_color'   => '#FFFFFF',
					'icon'         => 'gift',
					'custom_class' => '',
				),
			),
			'advanced' => array(
				'auto_cleanup_expired'     => false,
				'cleanup_grace_days'       => 7,
				'delete_used_coupons'      => false,
				'delete_claim_history'     => false,
				'stats_retention_days'     => 180,
				'rate_limit_max'           => 5,
				'rate_limit_window_mins'   => 15,
				'delete_data_on_uninstall' => false,
			),
		);
	}

	/**
	 * Ensure default option exists on activation.
	 */
	public static function ensure_defaults() {
		$current = get_option( self::OPTION_KEY, null );
		if ( ! is_array( $current ) ) {
			update_option( self::OPTION_KEY, self::get_defaults() );
		}
	}

	/**
	 * Get merged settings array with defaults fallback.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_all() {
		$saved    = get_option( self::OPTION_KEY, array() );
		$defaults = self::get_defaults();
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}
		return self::deep_merge( $defaults, $saved );
	}

	/**
	 * Get a specific section or nested value.
	 *
	 * @param string $section Section key.
	 * @param string $key     Optional inner key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get( $section, $key = '', $default = null ) {
		$all = self::get_all();
		if ( ! isset( $all[ $section ] ) ) {
			return $default;
		}
		if ( '' === $key ) {
			return $all[ $section ];
		}
		return isset( $all[ $section ][ $key ] ) ? $all[ $section ][ $key ] : $default;
	}

	/**
	 * Resolve effective text content for a given popup design with global fallback inheritance.
	 *
	 * Empty popup-specific fields automatically inherit the global content value.
	 *
	 * @param string     $design           Design slug.
	 * @param array|null $override_content Optional unsaved content array (e.g. for live preview).
	 * @return array<string, string>
	 */
	public static function get_content_for_design( $design, $override_content = null ) {
		$content = is_array( $override_content ) ? $override_content : self::get( 'design', 'content', array() );
		$per_design = isset( $content['per_design'] ) && is_array( $content['per_design'] ) ? $content['per_design'] : array();
		$resolved   = $content;
		unset( $resolved['per_design'] );

		$style_data = isset( $per_design[ $design ] ) && is_array( $per_design[ $design ] ) ? $per_design[ $design ] : array();
		$apply_style = ! empty( $content['use_per_design'] ) || ! empty( $style_data['independent_mode'] );

		if ( $apply_style && ! empty( $style_data ) ) {
			foreach ( $style_data as $k => $val ) {
				if ( 'independent_mode' === $k ) {
					continue;
				}
				if ( '' !== trim( (string) $val ) ) {
					$resolved[ $k ] = (string) $val;
				}
			}
		} else {
			// Still surface non-global structural labels (like card_1_title / envelope_1_label) safely.
			$defaults = self::get_defaults();
			$def_style = isset( $defaults['design']['content']['per_design'][ $design ] ) ? $defaults['design']['content']['per_design'][ $design ] : array();
			foreach ( $def_style as $k => $val ) {
				if ( ! isset( $resolved[ $k ] ) ) {
					$resolved[ $k ] = isset( $style_data[ $k ] ) && '' !== trim( (string) $style_data[ $k ] ) ? (string) $style_data[ $k ] : (string) $val;
				}
			}
		}

		// Ensure style-specific keys always exist even if empty in saved override.
		$defaults = self::get_defaults();
		$def_style = isset( $defaults['design']['content']['per_design'][ $design ] ) ? $defaults['design']['content']['per_design'][ $design ] : array();
		foreach ( $def_style as $k => $val ) {
			if ( ! isset( $resolved[ $k ] ) || '' === trim( (string) $resolved[ $k ] ) ) {
				if ( isset( $content[ $k ] ) && '' !== trim( (string) $content[ $k ] ) ) {
					$resolved[ $k ] = (string) $content[ $k ];
				} else {
					$resolved[ $k ] = (string) $val;
				}
			}
		}

		return $resolved;
	}

	/**
	 * Sanitize the design section (shared by settings save and live preview).
	 *
	 * @param array      $input       Raw input under `design`.
	 * @param array|null $base_design Existing `design` settings to merge into.
	 * @return array
	 */
	public static function sanitize_design_payload( $input, $base_design = null ) {
		if ( null === $base_design ) {
			$all         = self::get_all();
			$base_design = $all['design'];
		}

		$designs = array_keys( self::get_designs() );
		$fonts   = array_keys( SCP_Fonts::get_families() );
		$themes  = array( 'light', 'dark', 'auto' );

		$active_design = isset( $input['active_design'] ) ? sanitize_key( $input['active_design'] ) : $base_design['active_design'];
		$theme_mode    = isset( $input['theme_mode'] ) ? sanitize_key( $input['theme_mode'] ) : $base_design['theme_mode'];
		$font_family   = isset( $input['font_family'] ) ? sanitize_key( $input['font_family'] ) : $base_design['font_family'];

		$base_design['active_design']       = in_array( $active_design, $designs, true ) ? $active_design : 'lucky_wheel';
		$base_design['theme_mode']          = in_array( $theme_mode, $themes, true ) ? $theme_mode : 'auto';
		$base_design['font_family']         = in_array( $font_family, $fonts, true ) ? $font_family : 'dana';
		$base_design['font_body_weight']    = SCP_Fonts::resolve_weight( $base_design['font_family'], isset( $input['font_body_weight'] ) ? (int) $input['font_body_weight'] : $base_design['font_body_weight'] );
		$base_design['font_heading_weight'] = SCP_Fonts::resolve_weight( $base_design['font_family'], isset( $input['font_heading_weight'] ) ? (int) $input['font_heading_weight'] : $base_design['font_heading_weight'] );

		if ( isset( $input['accent_color'] ) ) {
			$accent = sanitize_hex_color( $input['accent_color'] );
			if ( $accent ) {
				$base_design['accent_color'] = $accent;
			}
		}

		if ( isset( $input['appearance'] ) && is_array( $input['appearance'] ) ) {
			$a   = $input['appearance'];
			$def = self::get_default_appearance();
			$app = isset( $base_design['appearance'] ) && is_array( $base_design['appearance'] ) ? array_merge( $def, $base_design['appearance'] ) : $def;

			$app['bg_type'] = ( isset( $a['bg_type'] ) && 'gradient' === $a['bg_type'] ) ? 'gradient' : 'solid';

			$optional_hex = array(
				'bg_color', 'text_color', 'secondary_text_color',
				'primary_btn_bg', 'primary_btn_hover_bg', 'secondary_btn_text',
				'btn_border_color', 'border_color',
			);
			foreach ( $optional_hex as $hk ) {
				if ( array_key_exists( $hk, $a ) ) {
					$raw_hex    = trim( (string) $a[ $hk ] );
					$app[ $hk ] = '' === $raw_hex ? '' : ( sanitize_hex_color( $raw_hex ) ? sanitize_hex_color( $raw_hex ) : $app[ $hk ] );
				}
			}

			$required_hex = array( 'bg_gradient_start', 'bg_gradient_end', 'backdrop_color', 'primary_btn_text' );
			foreach ( $required_hex as $rk ) {
				if ( isset( $a[ $rk ] ) && sanitize_hex_color( $a[ $rk ] ) ) {
					$app[ $rk ] = sanitize_hex_color( $a[ $rk ] );
				}
			}

			if ( array_key_exists( 'secondary_btn_bg', $a ) ) {
				$sbg = trim( (string) $a['secondary_btn_bg'] );
				$app['secondary_btn_bg'] = ( '' === $sbg || 'transparent' === $sbg ) ? 'transparent' : ( sanitize_hex_color( $sbg ) ? sanitize_hex_color( $sbg ) : 'transparent' );
			}

			if ( array_key_exists( 'bg_image_url', $a ) ) {
				$app['bg_image_url'] = esc_url_raw( trim( (string) wp_unslash( $a['bg_image_url'] ) ) );
			}

			$app['bg_gradient_angle']  = isset( $a['bg_gradient_angle'] ) ? max( 0, min( 360, (int) $a['bg_gradient_angle'] ) ) : $app['bg_gradient_angle'];
			$app['backdrop_opacity']   = isset( $a['backdrop_opacity'] ) ? max( 0, min( 95, (int) $a['backdrop_opacity'] ) ) : $app['backdrop_opacity'];
			$app['btn_border_radius']  = isset( $a['btn_border_radius'] ) ? max( 0, min( 32, (int) $a['btn_border_radius'] ) ) : $app['btn_border_radius'];
			$app['btn_size']           = ( isset( $a['btn_size'] ) && in_array( $a['btn_size'], array( 'sm', 'md', 'lg' ), true ) ) ? $a['btn_size'] : $app['btn_size'];
			$app['btn_font_weight']    = isset( $a['btn_font_weight'] ) ? max( 400, min( 800, (int) $a['btn_font_weight'] ) ) : $app['btn_font_weight'];
			$app['border_radius']      = isset( $a['border_radius'] ) ? max( 0, min( 36, (int) $a['border_radius'] ) ) : $app['border_radius'];
			$app['shadow_preset']      = ( isset( $a['shadow_preset'] ) && in_array( $a['shadow_preset'], array( 'none', 'subtle', 'medium', 'strong' ), true ) ) ? $a['shadow_preset'] : $app['shadow_preset'];
			$app['max_width']          = isset( $a['max_width'] ) ? max( 360, min( 1100, (int) $a['max_width'] ) ) : $app['max_width'];
			$app['padding']            = isset( $a['padding'] ) ? max( 14, min( 48, (int) $a['padding'] ) ) : $app['padding'];
			$app['spacing']            = ( isset( $a['spacing'] ) && in_array( $a['spacing'], array( 'compact', 'normal', 'relaxed' ), true ) ) ? $a['spacing'] : $app['spacing'];
			$app['heading_size']       = isset( $a['heading_size'] ) ? max( 16, min( 34, (int) $a['heading_size'] ) ) : $app['heading_size'];
			$app['body_size']          = isset( $a['body_size'] ) ? max( 12, min( 20, (int) $a['body_size'] ) ) : $app['body_size'];
			$app['animation_style']    = ( isset( $a['animation_style'] ) && in_array( $a['animation_style'], array( 'none', 'fade', 'scale', 'slide_up' ), true ) ) ? $a['animation_style'] : $app['animation_style'];
			$app['animation_duration'] = isset( $a['animation_duration'] ) ? max( 100, min( 600, (int) $a['animation_duration'] ) ) : $app['animation_duration'];
			$app['close_btn_style']    = ( isset( $a['close_btn_style'] ) && in_array( $a['close_btn_style'], array( 'outlined', 'filled', 'minimal' ), true ) ) ? $a['close_btn_style'] : $app['close_btn_style'];
			$app['close_btn_size']     = isset( $a['close_btn_size'] ) ? max( 36, min( 52, (int) $a['close_btn_size'] ) ) : $app['close_btn_size'];

			$base_design['appearance'] = $app;
		}

		if ( isset( $input['content'] ) && is_array( $input['content'] ) ) {
			$c = $input['content'];
			$base_design['content']['use_per_design'] = ! empty( $c['use_per_design'] );

			$text_keys = array(
				'title', 'subtitle', 'description', 'email_label', 'email_placeholder',
				'phone_label', 'phone_placeholder', 'action_button', 'secondary_button',
				'success_title', 'success_description', 'coupon_message', 'copy_button',
				'copied_message', 'expiration_message', 'already_claimed_msg', 'invalid_email_msg',
				'invalid_phone_msg', 'rate_limit_msg', 'generic_error_msg', 'loading_message',
				'retry_message', 'close_label', 'privacy_notice', 'promo_text',
			);

			foreach ( $text_keys as $key ) {
				if ( isset( $c[ $key ] ) ) {
					$base_design['content'][ $key ] = sanitize_textarea_field( wp_unslash( $c[ $key ] ) );
				}
			}

			$schema = self::get_per_design_field_schema();
			if ( isset( $c['per_design'] ) && is_array( $c['per_design'] ) ) {
				foreach ( $designs as $d_slug ) {
					if ( ! isset( $c['per_design'][ $d_slug ] ) || ! is_array( $c['per_design'][ $d_slug ] ) ) {
						continue;
					}
					$base_design['content']['per_design'][ $d_slug ]['independent_mode'] = ! empty( $c['per_design'][ $d_slug ]['independent_mode'] );
					$allowed_fields = isset( $schema[ $d_slug ] ) ? array_keys( $schema[ $d_slug ] ) : array( 'title', 'subtitle', 'description', 'action_button', 'promo_text' );
					foreach ( $allowed_fields as $dk ) {
						if ( isset( $c['per_design'][ $d_slug ][ $dk ] ) ) {
							$base_design['content']['per_design'][ $d_slug ][ $dk ] = sanitize_textarea_field( wp_unslash( $c['per_design'][ $d_slug ][ $dk ] ) );
						}
					}
				}
			}
		}

		return $base_design;
	}

	/**
	 * Deep-merge saved settings onto defaults without losing structure.
	 *
	 * @param array $defaults Default tree.
	 * @param array $saved    Saved tree.
	 * @return array
	 */
	private static function deep_merge( $defaults, $saved ) {
		$merged = $defaults;
		foreach ( $saved as $key => $value ) {
			if ( is_array( $value ) && isset( $defaults[ $key ] ) && is_array( $defaults[ $key ] ) && ! self::is_list_array( $defaults[ $key ] ) ) {
				$merged[ $key ] = self::deep_merge( $defaults[ $key ], $value );
			} else {
				$merged[ $key ] = $value;
			}
		}
		return $merged;
	}

	/**
	 * Check whether an array is a sequential list (like specific_values or ID lists).
	 *
	 * @param array $arr Input array.
	 * @return bool
	 */
	private static function is_list_array( $arr ) {
		if ( empty( $arr ) ) {
			return true;
		}
		return array_keys( $arr ) === range( 0, count( $arr ) - 1 );
	}

	/**
	 * Sanitize and merge a section update from admin POST data.
	 *
	 * @param string $section Section slug.
	 * @param array  $input   Raw submitted input.
	 * @return array{settings: array, errors: array<string>}
	 */
	public static function sanitize_section( $section, $input ) {
		$all    = self::get_all();
		$errors = array();
		$input  = is_array( $input ) ? $input : array();

		switch ( $section ) {
			case 'general':
				$all['general']['enabled']            = ! empty( $input['enabled'] );
				$all['general']['auto_popup_enabled'] = ! empty( $input['auto_popup_enabled'] );
				$all['general']['require_email']      = ! empty( $input['require_email'] );
				$all['general']['collect_phone']      = ! empty( $input['collect_phone'] );
				$all['general']['phone_required']     = ! empty( $input['phone_required'] ) && ! empty( $input['collect_phone'] );
				$all['general']['show_privacy_check'] = ! empty( $input['show_privacy_check'] );
				$all['general']['track_statistics']   = ! empty( $input['track_statistics'] );
				break;

			case 'design':
				$all['design'] = self::sanitize_design_payload( $input, $all['design'] );
				break;

			case 'discount':
				$method = isset( $input['method'] ) && 'range' === $input['method'] ? 'range' : 'specific';
				$all['discount']['method'] = $method;

				$raw_specific = isset( $input['specific_values_raw'] ) ? sanitize_text_field( wp_unslash( $input['specific_values_raw'] ) ) : '';
				if ( '' !== $raw_specific ) {
					$parts  = preg_split( '/[,،\s]+/', $raw_specific );
					$values = array();
					foreach ( (array) $parts as $p ) {
						$n = (int) trim( $p );
						if ( $n >= 1 && $n <= 99 ) {
							$values[] = $n;
						}
					}
					$values = array_values( array_unique( $values ) );
					sort( $values );
					if ( empty( $values ) ) {
						$errors[] = 'حداقل یک درصد تخفیف معتبر بین ۱ تا ۹۹ باید برای روش مقادیر مشخص وارد شود.';
					} else {
						$all['discount']['specific_values'] = $values;
					}
				} elseif ( isset( $input['specific_values'] ) && is_array( $input['specific_values'] ) ) {
					$values = array_values( array_unique( array_filter( array_map( 'intval', $input['specific_values'] ), static function ( $v ) {
						return $v >= 1 && $v <= 99;
					} ) ) );
					sort( $values );
					if ( ! empty( $values ) ) {
						$all['discount']['specific_values'] = $values;
					}
				}

				$r_min = isset( $input['range_min'] ) ? max( 1, min( 99, (int) $input['range_min'] ) ) : 5;
				$r_max = isset( $input['range_max'] ) ? max( 1, min( 99, (int) $input['range_max'] ) ) : 30;
				if ( $r_min > $r_max ) {
					$errors[] = 'حداقل درصد تخفیف نمی‌تواند از حداکثر درصد بیشتر باشد.';
				} else {
					$all['discount']['range_min'] = $r_min;
					$all['discount']['range_max'] = $r_max;
				}

				$prefix = isset( $input['prefix'] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9_-]/', '', wp_unslash( $input['prefix'] ) ) ) : 'OFF';
				$all['discount']['prefix']      = substr( $prefix, 0, 12 );
				$all['discount']['code_length'] = isset( $input['code_length'] ) ? max( 4, min( 20, (int) $input['code_length'] ) ) : 8;

				$formats = array( 'alphanumeric', 'alphabetic', 'numeric' );
				$fmt     = isset( $input['code_format'] ) ? sanitize_key( $input['code_format'] ) : 'alphanumeric';
				$all['discount']['code_format'] = in_array( $fmt, $formats, true ) ? $fmt : 'alphanumeric';

				$all['discount']['min_cart_amount']       = isset( $input['min_cart_amount'] ) ? max( 0, (float) $input['min_cart_amount'] ) : 0;
				$all['discount']['max_discount_amount']   = isset( $input['max_discount_amount'] ) ? max( 0, (float) $input['max_discount_amount'] ) : 0;
				$all['discount']['individual_use']        = ! empty( $input['individual_use'] );
				$all['discount']['exclude_sale_items']    = ! empty( $input['exclude_sale_items'] );
				$all['discount']['free_shipping']         = ! empty( $input['free_shipping'] );
				$all['discount']['product_ids']           = self::parse_id_list( isset( $input['product_ids'] ) ? $input['product_ids'] : array() );
				$all['discount']['excluded_product_ids']  = self::parse_id_list( isset( $input['excluded_product_ids'] ) ? $input['excluded_product_ids'] : array() );
				$all['discount']['category_ids']          = self::parse_id_list( isset( $input['category_ids'] ) ? $input['category_ids'] : array() );
				$all['discount']['excluded_category_ids'] = self::parse_id_list( isset( $input['excluded_category_ids'] ) ? $input['excluded_category_ids'] : array() );
				break;

			case 'coupon':
				$presets = array( '1_hour', '6_hours', '12_hours', '24_hours', '3_days', '7_days', '14_days', '30_days', 'custom' );
				$preset  = isset( $input['expiration_preset'] ) ? sanitize_key( $input['expiration_preset'] ) : '24_hours';
				$all['coupon']['expiration_preset'] = in_array( $preset, $presets, true ) ? $preset : '24_hours';
				$all['coupon']['custom_hours']      = isset( $input['custom_hours'] ) ? max( 1, min( 8760, (int) $input['custom_hours'] ) ) : 48;

				if ( array_key_exists( 'require_email', $input ) ) {
					$all['general']['require_email'] = ! empty( $input['require_email'] );
				}

				$limit_modes = array( 'unlimited', 'once', 'custom' );

				if ( isset( $input['usage_limit_mode'] ) && in_array( $input['usage_limit_mode'], $limit_modes, true ) ) {
					$u_mode = $input['usage_limit_mode'];
					$all['coupon']['usage_limit_mode'] = $u_mode;
					if ( 'unlimited' === $u_mode ) {
						$all['coupon']['usage_limit'] = 0;
					} elseif ( 'once' === $u_mode ) {
						$all['coupon']['usage_limit'] = 1;
					} else {
						$all['coupon']['usage_limit'] = isset( $input['usage_limit'] ) ? max( 1, min( 1000000, (int) $input['usage_limit'] ) ) : 1;
					}
				} elseif ( isset( $input['usage_limit'] ) ) {
					$raw_u = max( 0, min( 1000000, (int) $input['usage_limit'] ) );
					$all['coupon']['usage_limit']      = $raw_u;
					$all['coupon']['usage_limit_mode'] = ( 0 === $raw_u ) ? 'unlimited' : ( ( 1 === $raw_u ) ? 'once' : 'custom' );
				}

				if ( isset( $input['usage_limit_per_user_mode'] ) && in_array( $input['usage_limit_per_user_mode'], $limit_modes, true ) ) {
					$pu_mode = $input['usage_limit_per_user_mode'];
					$all['coupon']['usage_limit_per_user_mode'] = $pu_mode;
					if ( 'unlimited' === $pu_mode ) {
						$all['coupon']['usage_limit_per_user'] = 0;
					} elseif ( 'once' === $pu_mode ) {
						$all['coupon']['usage_limit_per_user'] = 1;
					} else {
						$all['coupon']['usage_limit_per_user'] = isset( $input['usage_limit_per_user'] ) ? max( 1, min( 100000, (int) $input['usage_limit_per_user'] ) ) : 1;
					}
				} elseif ( isset( $input['usage_limit_per_user'] ) ) {
					$raw_pu = max( 0, min( 100000, (int) $input['usage_limit_per_user'] ) );
					$all['coupon']['usage_limit_per_user']      = $raw_pu;
					$all['coupon']['usage_limit_per_user_mode'] = ( 0 === $raw_pu ) ? 'unlimited' : ( ( 1 === $raw_pu ) ? 'once' : 'custom' );
				}

				$all['coupon']['bind_to_email']        = ! empty( $input['bind_to_email'] );
				$all['coupon']['one_per_email']        = ! empty( $input['one_per_email'] );
				$all['coupon']['one_per_browser']      = ! empty( $input['one_per_browser'] );
				$all['coupon']['claim_frequency']      = ( isset( $input['claim_frequency'] ) && 'cooldown_days' === $input['claim_frequency'] ) ? 'cooldown_days' : 'once';
				$all['coupon']['claim_cooldown_days']  = isset( $input['claim_cooldown_days'] ) ? max( 1, min( 365, (int) $input['claim_cooldown_days'] ) ) : 30;
				$all['coupon']['allow_registered']     = ! empty( $input['allow_registered'] );
				$all['coupon']['allow_after_expiry']   = ! empty( $input['allow_after_expiry'] );
				break;

			case 'display':
				if ( array_key_exists( 'auto_popup_enabled', $input ) ) {
					$all['general']['auto_popup_enabled'] = ! empty( $input['auto_popup_enabled'] );
				}
				$all['display']['delay_seconds']              = isset( $input['delay_seconds'] ) ? max( 0, min( 120, (int) $input['delay_seconds'] ) ) : 3;
				$all['display']['cooldown_hours']             = isset( $input['cooldown_hours'] ) ? max( 1, min( 8760, (int) $input['cooldown_hours'] ) ) : 24;
				$all['display']['apply_cooldown_all_pages']   = ! empty( $input['apply_cooldown_all_pages'] );
				$all['display']['shortcode_respect_cooldown'] = ! empty( $input['shortcode_respect_cooldown'] );
				$all['display']['first_visit_only']           = ! empty( $input['first_visit_only'] );
				$freqs                                        = array( 'cooldown_hours', 'always', 'once_per_session', 'once_per_browser', 'days' );
				$freq                                         = isset( $input['frequency'] ) ? sanitize_key( $input['frequency'] ) : 'cooldown_hours';
				$all['display']['frequency']                  = in_array( $freq, $freqs, true ) ? $freq : 'cooldown_hours';
				$all['display']['redisplay_days']             = isset( $input['redisplay_days'] ) ? max( 1, min( 365, (int) $input['redisplay_days'] ) ) : 7;
				$all['display']['hide_if_claimed']            = ! empty( $input['hide_if_claimed'] );
				$all['display']['enable_mobile']              = ! empty( $input['enable_mobile'] );
				$all['display']['enable_desktop']             = ! empty( $input['enable_desktop'] );

				$t_modes = array( 'all', 'include', 'exclude' );
				$t_mode  = isset( $input['targeting_mode'] ) ? sanitize_key( $input['targeting_mode'] ) : 'all';
				$all['display']['targeting_mode']  = in_array( $t_mode, $t_modes, true ) ? $t_mode : 'all';
				$all['display']['target_page_ids'] = self::parse_id_list( isset( $input['target_page_ids'] ) ? $input['target_page_ids'] : array() );

				foreach ( array( 'shop', 'product', 'cart', 'checkout', 'account' ) as $wc_page ) {
					$all['display']['wc_pages'][ $wc_page ] = ! empty( $input['wc_pages'][ $wc_page ] );
				}

				if ( isset( $input['shortcode'] ) && is_array( $input['shortcode'] ) ) {
					$sc     = $input['shortcode'];
					$styles = array( 'solid', 'outline', 'soft' );
					$sizes  = array( 'sm', 'md', 'lg' );
					$aligns = array( 'right', 'center', 'left' );
					$icons  = array( 'none', 'gift', 'ticket', 'wheel', 'percent' );

					$all['display']['shortcode']['button_text']  = sanitize_text_field( wp_unslash( isset( $sc['button_text'] ) ? $sc['button_text'] : 'دریافت کد تخفیف شانس' ) );
					$all['display']['shortcode']['button_style'] = ( isset( $sc['button_style'] ) && in_array( $sc['button_style'], $styles, true ) ) ? $sc['button_style'] : 'solid';
					$all['display']['shortcode']['button_size']  = ( isset( $sc['button_size'] ) && in_array( $sc['button_size'], $sizes, true ) ) ? $sc['button_size'] : 'md';
					$all['display']['shortcode']['alignment']    = ( isset( $sc['alignment'] ) && in_array( $sc['alignment'], $aligns, true ) ) ? $sc['alignment'] : 'center';
					$all['display']['shortcode']['icon']         = ( isset( $sc['icon'] ) && in_array( $sc['icon'], $icons, true ) ) ? $sc['icon'] : 'gift';

					$bg_color   = isset( $sc['bg_color'] ) ? sanitize_hex_color( $sc['bg_color'] ) : '';
					$text_color = isset( $sc['text_color'] ) ? sanitize_hex_color( $sc['text_color'] ) : '';
					if ( $bg_color ) {
						$all['display']['shortcode']['bg_color'] = $bg_color;
					}
					if ( $text_color ) {
						$all['display']['shortcode']['text_color'] = $text_color;
					}

					$raw_class = isset( $sc['custom_class'] ) ? wp_unslash( $sc['custom_class'] ) : '';
					$classes   = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', trim( $raw_class ) ) ) );
					$all['display']['shortcode']['custom_class'] = implode( ' ', $classes );
				}
				break;

			case 'advanced':
				$all['advanced']['auto_cleanup_expired']     = ! empty( $input['auto_cleanup_expired'] );
				$all['advanced']['cleanup_grace_days']       = isset( $input['cleanup_grace_days'] ) ? max( 0, min( 365, (int) $input['cleanup_grace_days'] ) ) : 7;
				$all['advanced']['delete_used_coupons']      = ! empty( $input['delete_used_coupons'] );
				$all['advanced']['delete_claim_history']     = ! empty( $input['delete_claim_history'] );
				$all['advanced']['stats_retention_days']     = isset( $input['stats_retention_days'] ) ? max( 7, min( 1825, (int) $input['stats_retention_days'] ) ) : 180;
				$all['advanced']['rate_limit_max']           = isset( $input['rate_limit_max'] ) ? max( 1, min( 100, (int) $input['rate_limit_max'] ) ) : 5;
				$all['advanced']['rate_limit_window_mins']   = isset( $input['rate_limit_window_mins'] ) ? max( 1, min( 1440, (int) $input['rate_limit_window_mins'] ) ) : 15;
				$all['advanced']['delete_data_on_uninstall'] = ! empty( $input['delete_data_on_uninstall'] );
				break;
		}

		if ( empty( $errors ) ) {
			update_option( self::OPTION_KEY, $all );
		}

		return array(
			'settings' => $all,
			'errors'   => $errors,
		);
	}

	/**
	 * Resolve effective WooCommerce coupon usage limit (0 = unlimited).
	 *
	 * @param array  $coupon_cfg Coupon settings section.
	 * @param string $key        Either 'usage_limit' or 'usage_limit_per_user'.
	 * @return int
	 */
	public static function resolve_usage_limit( $coupon_cfg, $key = 'usage_limit' ) {
		$mode_key = $key . '_mode';
		$mode     = isset( $coupon_cfg[ $mode_key ] ) ? $coupon_cfg[ $mode_key ] : '';
		$val      = isset( $coupon_cfg[ $key ] ) ? (int) $coupon_cfg[ $key ] : 1;

		if ( 'unlimited' === $mode ) {
			return 0;
		}
		if ( 'once' === $mode ) {
			return 1;
		}
		if ( 'custom' === $mode ) {
			return max( 1, $val );
		}

		return max( 0, $val );
	}

	/**
	 * Parse comma-separated or array list of positive integer IDs.
	 *
	 * @param mixed $raw Input IDs.
	 * @return array<int>
	 */
	private static function parse_id_list( $raw ) {
		if ( is_string( $raw ) ) {
			$raw = preg_split( '/[,،\s]+/', $raw );
		}
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$ids = array();
		foreach ( $raw as $item ) {
			$id = (int) $item;
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}
		return array_values( array_unique( $ids ) );
	}
}
