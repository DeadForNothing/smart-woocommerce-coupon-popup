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
	 * Get all available popup design definitions.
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
		);
	}

	/**
	 * Return complete default settings in Persian.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		$design_content_defaults = array(
			'lucky_wheel'    => array(
				'title'           => 'گردونه تخفیف فروشگاه را بچرخانید',
				'subtitle'        => 'شانس خود را برای دریافت کد تخفیف اختصاصی امتحان کنید',
				'description'     => 'ایمیل خود را وارد کرده و گردونه را بچرخانید. کد تخفیف درصدی شما بلافاصله روی همین ایمیل فعال می‌شود.',
				'action_button'   => 'چرخاندن گردونه',
				'promo_text'      => 'ویژه سفارش‌های ثبت‌شده با همین نشانی ایمیل',
			),
			'mystery_reveal' => array(
				'title'           => 'تخفیف مرموز امروز شما آماده است',
				'subtitle'        => 'درصد تخفیف اختصاصی پشت این کارت پنهان شده است',
				'description'     => 'برای باز کردن کارت تخفیف و صدور کد درصدی، ایمیل خود را وارد کنید.',
				'action_button'   => 'نمایش تخفیف من',
				'promo_text'      => 'تخفیف تصادفی واقعی قابل استفاده در صفحه تسویه‌حساب',
			),
			'scratch_card'   => array(
				'title'           => 'کارت تخفیف خود را بخراشید',
				'subtitle'        => 'درصد هدیه شما زیر لایه پوششی قرار دارد',
				'description'     => 'ابتدا ایمیل خود را ثبت کنید تا کارت شانس شما آماده خراشیدن شود.',
				'action_button'   => 'آماده‌سازی کارت شانس',
				'promo_text'      => 'با انگشت یا ماوس روی کارت بکشید تا کد نمایان شود',
			),
			'gift_box'       => array(
				'title'           => 'یک جعبه هدیه برای شما آماده کرده‌ایم',
				'subtitle'        => 'درون این بسته یک کد تخفیف درصدی قرار دارد',
				'description'     => 'ایمیل خود را وارد کنید و روی جعبه هدیه بزنید تا تخفیف شما باز شود.',
				'action_button'   => 'باز کردن جعبه هدیه',
				'promo_text'      => 'هدیه خرید اول و مشتریان مهمان فروشگاه',
			),
			'pick_gift'      => array(
				'slug'            => 'pick_gift',
				'title'           => 'یکی از سه کارت هدیه را انتخاب کنید',
				'subtitle'        => 'هر کارت حاوی یک درصد تخفیف تصادفی است',
				'description'     => 'ایمیل خود را بنویسید و کارت دلخواه خود را لمس کنید تا کد تخفیف ساخته شود.',
				'action_button'   => 'دریافت کارت انتخاب‌شده',
				'promo_text'      => 'فقط یک انتخاب برای هر بازدیدکننده مجاز است',
			),
		);

		return array(
			'general'       => array(
				'enabled'            => true,
				'auto_popup_enabled' => true,
				'require_email'      => true,
				'collect_phone'      => false,
				'phone_required'     => false,
				'show_privacy_check' => false,
				'track_statistics'   => true,
			),
			'design'        => array(
				'active_design'       => 'lucky_wheel',
				'theme_mode'          => 'auto', // light | dark | auto.
				'font_family'         => 'dana',
				'font_body_weight'    => 400,
				'font_heading_weight' => 700,
				'accent_color'        => '#B93822',
				'content'             => array(
					'use_per_design'         => true,
					'title'                  => 'تخفیف ویژه خرید برای شما آماده است',
					'subtitle'               => 'کد تخفیف اختصاصی خود را همین حالا دریافت کنید',
					'description'            => 'ایمیل خود را وارد کنید تا کد تخفیف درصدی تصادفی فقط برای شما ساخته شود.',
					'email_label'            => 'نشانی ایمیل',
					'email_placeholder'      => 'name@example.com',
					'phone_label'            => 'شماره موبایل (اختیاری)',
					'phone_placeholder'      => '09123456789',
					'action_button'          => 'دریافت کد تخفیف',
					'secondary_button'       => 'فعلاً نیازی ندارم',
					'success_title'          => 'تبریک! کد تخفیف شما آماده است',
					'success_description'    => 'این کد به ایمیل شما متصل شده و در صفحه تسویه‌حساب ووکامرس اعمال می‌شود.',
					'coupon_message'         => 'کد تخفیف {percent}٪ اختصاصی شما:',
					'copy_button'            => 'کپی کد تخفیف',
					'copied_message'         => 'کد با موفقیت کپی شد',
					'expiration_message'     => 'اعتبار این کد تا {expires} است.',
					'already_claimed_msg'    => 'شما قبلاً با این ایمیل یا مرورگر کد تخفیف خود را دریافت کرده‌اید.',
					'invalid_email_msg'      => 'لطفاً یک نشانی ایمیل معتبر وارد کنید.',
					'invalid_phone_msg'      => 'لطفاً شماره موبایل معتبر وارد کنید.',
					'rate_limit_msg'         => 'تعداد درخواست‌های شما بیش از حد مجاز است. لطفاً کمی بعد دوباره تلاش کنید.',
					'generic_error_msg'      => 'خطایی در صدور کد تخفیف رخ داد. لطفاً دوباره امتحان کنید.',
					'close_label'            => 'بستن پنجره',
					'privacy_notice'         => 'ایمیل شما تنها برای ثبت محدودیت استفاده روی کد تخفیف و جلوگیری از تکرار ذخیره می‌شود.',
					'promo_text'             => 'قابل استفاده در سفارش‌های مهمان و بدون نیاز به ثبت‌نام',
					'per_design'             => $design_content_defaults,
				),
			),
			'discount'      => array(
				'method'                 => 'specific', // specific | range.
				'specific_values'        => array( 5, 10, 15, 20, 25 ),
				'range_min'              => 5,
				'range_max'              => 30,
				'prefix'                 => 'OFF',
				'code_length'            => 8,
				'code_format'            => 'alphanumeric', // alphanumeric | alphabetic | numeric.
				'min_cart_amount'        => 0,
				'max_discount_amount'    => 0,
				'individual_use'         => true,
				'exclude_sale_items'     => false,
				'free_shipping'          => false,
				'product_ids'            => array(),
				'excluded_product_ids'   => array(),
				'category_ids'           => array(),
				'excluded_category_ids'  => array(),
			),
			'coupon'        => array(
				'expiration_preset'         => '24_hours', // 1_hour, 6_hours, 12_hours, 24_hours, 3_days, 7_days, 14_days, 30_days, custom.
				'custom_hours'              => 48,
				'usage_limit_mode'          => 'once', // unlimited | once | custom.
				'usage_limit'               => 1, // 0 = unlimited.
				'usage_limit_per_user_mode' => 'once', // unlimited | once | custom.
				'usage_limit_per_user'      => 1, // 0 = unlimited.
				'bind_to_email'             => true,
				'one_per_email'             => true,
				'one_per_browser'           => false,
				'claim_frequency'           => 'once', // once | cooldown_days.
				'claim_cooldown_days'       => 30,
				'allow_registered'          => true,
				'allow_after_expiry'        => false,
			),
			'display'       => array(
				'delay_seconds'              => 3,
				'cooldown_hours'             => 24,
				'apply_cooldown_all_pages'   => true,
				'shortcode_respect_cooldown' => false,
				'first_visit_only'           => false,
				'frequency'                  => 'cooldown_hours', // cooldown_hours | always | once_per_session | once_per_browser | days.
				'redisplay_days'             => 7,
				'hide_if_claimed'            => false,
				'enable_mobile'              => true,
				'enable_desktop'             => true,
				'targeting_mode'             => 'all', // all | include | exclude.
				'target_page_ids'            => array(),
				'wc_pages'               => array(
					'shop'     => true,
					'product'  => true,
					'cart'     => false,
					'checkout' => false,
					'account'  => false,
				),
				'shortcode'              => array(
					'button_text'  => 'دریافت کد تخفیف شانس',
					'button_style' => 'solid', // solid | outline | soft.
					'button_size'  => 'md', // sm | md | lg.
					'alignment'    => 'center', // right | center | left.
					'bg_color'     => '#B93822',
					'text_color'   => '#FFFFFF',
					'icon'         => 'gift', // none | gift | ticket | wheel | percent.
					'custom_class' => '',
				),
			),
			'advanced'      => array(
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
	 * Resolve effective text content for a given popup design.
	 *
	 * @param string $design Design slug.
	 * @return array<string, string>
	 */
	public static function get_content_for_design( $design ) {
		$design_settings = self::get( 'design' );
		$content         = isset( $design_settings['content'] ) ? $design_settings['content'] : array();
		$per_design      = isset( $content['per_design'] ) && is_array( $content['per_design'] ) ? $content['per_design'] : array();
		$resolved        = $content;
		unset( $resolved['per_design'] );

		if ( ! empty( $content['use_per_design'] ) && isset( $per_design[ $design ] ) && is_array( $per_design[ $design ] ) ) {
			foreach ( $per_design[ $design ] as $k => $val ) {
				if ( '' !== trim( (string) $val ) ) {
					$resolved[ $k ] = $val;
				}
			}
		}

		return $resolved;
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
				$designs = array_keys( self::get_designs() );
				$fonts   = array_keys( SCP_Fonts::get_families() );
				$themes  = array( 'light', 'dark', 'auto' );

				$active_design = isset( $input['active_design'] ) ? sanitize_key( $input['active_design'] ) : 'lucky_wheel';
				$theme_mode    = isset( $input['theme_mode'] ) ? sanitize_key( $input['theme_mode'] ) : 'auto';
				$font_family   = isset( $input['font_family'] ) ? sanitize_key( $input['font_family'] ) : 'dana';

				$all['design']['active_design']       = in_array( $active_design, $designs, true ) ? $active_design : 'lucky_wheel';
				$all['design']['theme_mode']          = in_array( $theme_mode, $themes, true ) ? $theme_mode : 'auto';
				$all['design']['font_family']         = in_array( $font_family, $fonts, true ) ? $font_family : 'dana';
				$all['design']['font_body_weight']    = SCP_Fonts::resolve_weight( $all['design']['font_family'], isset( $input['font_body_weight'] ) ? (int) $input['font_body_weight'] : 400 );
				$all['design']['font_heading_weight'] = SCP_Fonts::resolve_weight( $all['design']['font_family'], isset( $input['font_heading_weight'] ) ? (int) $input['font_heading_weight'] : 700 );

				$accent = isset( $input['accent_color'] ) ? sanitize_hex_color( $input['accent_color'] ) : '';
				if ( $accent ) {
					$all['design']['accent_color'] = $accent;
				}

				if ( isset( $input['content'] ) && is_array( $input['content'] ) ) {
					$c = $input['content'];
					$all['design']['content']['use_per_design'] = ! empty( $c['use_per_design'] );

					$text_keys = array(
						'title', 'subtitle', 'description', 'email_label', 'email_placeholder',
						'phone_label', 'phone_placeholder', 'action_button', 'secondary_button',
						'success_title', 'success_description', 'coupon_message', 'copy_button',
						'copied_message', 'expiration_message', 'already_claimed_msg', 'invalid_email_msg',
						'invalid_phone_msg', 'rate_limit_msg', 'generic_error_msg', 'close_label',
						'privacy_notice', 'promo_text',
					);

					foreach ( $text_keys as $key ) {
						if ( isset( $c[ $key ] ) ) {
							$all['design']['content'][ $key ] = sanitize_textarea_field( wp_unslash( $c[ $key ] ) );
						}
					}

					if ( isset( $c['per_design'] ) && is_array( $c['per_design'] ) ) {
						foreach ( $designs as $d_slug ) {
							if ( ! isset( $c['per_design'][ $d_slug ] ) || ! is_array( $c['per_design'][ $d_slug ] ) ) {
								continue;
							}
							foreach ( array( 'title', 'subtitle', 'description', 'action_button', 'promo_text' ) as $dk ) {
								if ( isset( $c['per_design'][ $d_slug ][ $dk ] ) ) {
									$all['design']['content']['per_design'][ $d_slug ][ $dk ] = sanitize_textarea_field( wp_unslash( $c['per_design'][ $d_slug ][ $dk ] ) );
								}
							}
						}
					}
				}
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
