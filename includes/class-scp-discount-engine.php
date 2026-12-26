<?php
/**
 * Random discount selector and native WooCommerce coupon generator.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Generates validated percentage discounts and real WooCommerce coupons.
 */
class SCP_Discount_Engine {

	/**
	 * Track remaining cap per coupon code during a single cart calculation pass.
	 *
	 * @var array<string, float>
	 */
	private static $remaining_caps = array();

	/**
	 * Register WooCommerce runtime hooks for maximum discount cap enforcement.
	 */
	public static function init() {
		add_filter( 'woocommerce_coupon_get_discount_amount', array( __CLASS__, 'enforce_max_discount_amount' ), 20, 5 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'reset_discount_caps' ), 5 );
	}

	/**
	 * Reset per-calculation coupon cap tracker.
	 */
	public static function reset_discount_caps() {
		self::$remaining_caps = array();
	}

	/**
	 * Enforce optional maximum discount amount on percentage coupons created by this plugin.
	 *
	 * @param float       $discount           Calculated discount for item/cart.
	 * @param float       $discounting_amount Item price/amount being discounted.
	 * @param array|null  $cart_item          Cart item data.
	 * @param bool        $single             Whether discounting single item.
	 * @param WC_Coupon   $coupon             WooCommerce coupon object.
	 * @return float
	 */
	public static function enforce_max_discount_amount( $discount, $discounting_amount, $cart_item, $single, $coupon ) {
		if ( ! is_object( $coupon ) || ! method_exists( $coupon, 'get_meta' ) ) {
			return $discount;
		}

		if ( 'percent' !== $coupon->get_discount_type() ) {
			return $discount;
		}

		$max_discount = (float) $coupon->get_meta( '_scp_max_discount_amount', true );
		if ( $max_discount <= 0 ) {
			return $discount;
		}

		$code = $coupon->get_code();
		if ( ! isset( self::$remaining_caps[ $code ] ) ) {
			self::$remaining_caps[ $code ] = $max_discount;
		}

		$remaining = self::$remaining_caps[ $code ];
		if ( $remaining <= 0 ) {
			return 0.0;
		}

		$capped = min( (float) $discount, $remaining );
		self::$remaining_caps[ $code ] = max( 0.0, $remaining - $capped );

		return $capped;
	}

	/**
	 * Select a random eligible discount percentage based on configured method.
	 *
	 * @param array|null $settings Optional full settings array.
	 * @return int|WP_Error
	 */
	public static function select_random_percentage( $settings = null ) {
		if ( null === $settings ) {
			$settings = SCP_Settings::get_all();
		}
		$discount = isset( $settings['discount'] ) ? $settings['discount'] : array();
		$method   = isset( $discount['method'] ) ? $discount['method'] : 'specific';

		if ( 'range' === $method ) {
			$min = isset( $discount['range_min'] ) ? (int) $discount['range_min'] : 5;
			$max = isset( $discount['range_max'] ) ? (int) $discount['range_max'] : 30;
			if ( $min < 1 || $max > 99 || $min > $max ) {
				return new WP_Error( 'scp_invalid_discount_range', __( 'The discount percentage range is invalid.', 'smart-coupon-popup-for-woocommerce' ) );
			}
			return random_int( $min, $max );
		}

		$values = isset( $discount['specific_values'] ) && is_array( $discount['specific_values'] )
			? array_values( array_filter( array_map( 'intval', $discount['specific_values'] ), static function ( $v ) {
				return $v >= 1 && $v <= 99;
			} ) )
			: array();

		if ( empty( $values ) ) {
			return new WP_Error( 'scp_no_discount_values', __( 'No valid discount percentage is configured.', 'smart-coupon-popup-for-woocommerce' ) );
		}

		$index = random_int( 0, count( $values ) - 1 );
		return (int) $values[ $index ];
	}

	/**
	 * Build display slices for Lucky Wheel design.
	 *
	 * @param array|null $settings Optional settings array.
	 * @return array<int>
	 */
	public static function get_wheel_slices( $settings = null ) {
		if ( null === $settings ) {
			$settings = SCP_Settings::get_all();
		}
		$discount = isset( $settings['discount'] ) ? $settings['discount'] : array();
		$method   = isset( $discount['method'] ) ? $discount['method'] : 'specific';

		if ( 'range' === $method ) {
			$min = max( 1, min( 99, (int) ( isset( $discount['range_min'] ) ? $discount['range_min'] : 5 ) ) );
			$max = max( $min, min( 99, (int) ( isset( $discount['range_max'] ) ? $discount['range_max'] : 30 ) ) );
			if ( $max === $min ) {
				return array_fill( 0, 6, $min );
			}
			$slices = array();
			$steps  = 6;
			for ( $i = 0; $i < $steps; $i++ ) {
				$slices[] = (int) round( $min + ( ( $max - $min ) * $i / ( $steps - 1 ) ) );
			}
			return array_values( array_unique( $slices ) );
		}

		$values = isset( $discount['specific_values'] ) && is_array( $discount['specific_values'] )
			? array_values( array_filter( array_map( 'intval', $discount['specific_values'] ), static function ( $v ) {
				return $v >= 1 && $v <= 99;
			} ) )
			: array( 5, 10, 15, 20, 25 );

		if ( empty( $values ) ) {
			return array( 5, 10, 15, 20 );
		}

		// Ensure at least 4 visual slices on the wheel while preserving configured values.
		$slices = $values;
		while ( count( $slices ) < 4 ) {
			$slices = array_merge( $slices, $values );
		}

		return array_slice( $slices, 0, 12 );
	}

	/**
	 * Generate a cryptographically random unique coupon code.
	 *
	 * @param array|null $settings Optional settings array.
	 * @return string|WP_Error
	 */
	public static function generate_unique_code( $settings = null ) {
		if ( null === $settings ) {
			$settings = SCP_Settings::get_all();
		}

		$discount = isset( $settings['discount'] ) ? $settings['discount'] : array();
		$prefix   = isset( $discount['prefix'] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9_-]/', '', $discount['prefix'] ) ) : 'OFF';
		$length   = isset( $discount['code_length'] ) ? max( 4, min( 20, (int) $discount['code_length'] ) ) : 8;
		$format   = isset( $discount['code_format'] ) ? $discount['code_format'] : 'alphanumeric';

		switch ( $format ) {
			case 'alphabetic':
				$charset = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
				break;
			case 'numeric':
				$charset = '234567890';
				break;
			case 'alphanumeric':
			default:
				$charset = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
				break;
		}

		$charset_len = strlen( $charset );

		for ( $attempt = 0; $attempt < 20; $attempt++ ) {
			$random_part = '';
			for ( $i = 0; $i < $length; $i++ ) {
				$random_part .= $charset[ random_int( 0, $charset_len - 1 ) ];
			}

			$code = '' !== $prefix ? $prefix . '-' . $random_part : $random_part;

			if ( ! self::code_exists( $code ) ) {
				return $code;
			}
		}

		return new WP_Error( 'scp_code_collision', __( 'Unable to generate a unique coupon code.', 'smart-coupon-popup-for-woocommerce' ) );
	}

	/**
	 * Check whether a coupon code already exists in WooCommerce or plugin claims.
	 *
	 * @param string $code Coupon code.
	 * @return bool
	 */
	public static function code_exists( $code ) {
		if ( function_exists( 'wc_get_coupon_id_by_code' ) && wc_get_coupon_id_by_code( $code ) > 0 ) {
			return true;
		}
		if ( SCP_Database::get_claim_by_coupon_code( $code ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Calculate coupon expiration DateTimeImmutable in WordPress timezone.
	 *
	 * @param array|null $settings Optional settings array.
	 * @return DateTimeImmutable
	 */
	public static function calculate_expiration( $settings = null ) {
		if ( null === $settings ) {
			$settings = SCP_Settings::get_all();
		}

		$coupon_cfg = isset( $settings['coupon'] ) ? $settings['coupon'] : array();
		$preset     = isset( $coupon_cfg['expiration_preset'] ) ? $coupon_cfg['expiration_preset'] : '24_hours';
		$tz         = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
		$now        = new DateTimeImmutable( 'now', $tz );

		$hours_map = array(
			'1_hour'   => 1,
			'6_hours'  => 6,
			'12_hours' => 12,
			'24_hours' => 24,
			'3_days'   => 72,
			'7_days'   => 168,
			'14_days'  => 336,
			'30_days'  => 720,
		);

		if ( 'custom' === $preset ) {
			$hours = isset( $coupon_cfg['custom_hours'] ) ? max( 1, (int) $coupon_cfg['custom_hours'] ) : 48;
		} elseif ( isset( $hours_map[ $preset ] ) ) {
			$hours = $hours_map[ $preset ];
		} else {
			$hours = 24;
		}

		return $now->modify( "+{$hours} hours" );
	}

	/**
	 * Create a real WooCommerce percentage coupon using native WC_Coupon API.
	 *
	 * @param int        $percent  Discount percentage (1..99).
	 * @param string     $email    Claiming customer email (may be empty if email not required).
	 * @param string     $design   Popup design slug.
	 * @param array|null $settings Optional settings array.
	 * @return array{coupon_id: int, code: string, percent: int, expires_at: string, expires_timestamp: int}|WP_Error
	 */
	public static function create_woocommerce_coupon( $percent, $email, $design = 'lucky_wheel', $settings = null ) {
		if ( ! class_exists( 'WC_Coupon' ) ) {
			return new WP_Error( 'scp_wc_missing', __( 'WooCommerce is not active.', 'smart-coupon-popup-for-woocommerce' ) );
		}

		if ( null === $settings ) {
			$settings = SCP_Settings::get_all();
		}

		$percent = (int) $percent;
		if ( $percent < 1 || $percent > 99 ) {
			return new WP_Error( 'scp_invalid_percent', __( 'Invalid discount percentage.', 'smart-coupon-popup-for-woocommerce' ) );
		}

		$code = self::generate_unique_code( $settings );
		if ( is_wp_error( $code ) ) {
			return $code;
		}

		$discount_cfg = isset( $settings['discount'] ) ? $settings['discount'] : array();
		$coupon_cfg   = isset( $settings['coupon'] ) ? $settings['coupon'] : array();
		$expires_dt   = self::calculate_expiration( $settings );

		try {
			$coupon = new WC_Coupon();
			$coupon->set_code( $code );
			$coupon->set_discount_type( 'percent' );
			$coupon->set_amount( $percent );
			$coupon->set_description(
				sprintf(
					/* translators: 1: discount percentage, 2: customer email or guest label */
					__( 'Auto-generated %1$d%% discount coupon (%2$s)', 'smart-coupon-popup-for-woocommerce' ),
					$percent,
					$email ? $email : __( 'Guest', 'smart-coupon-popup-for-woocommerce' )
				)
			);
			$usage_limit          = SCP_Settings::resolve_usage_limit( $coupon_cfg, 'usage_limit' );
			$usage_limit_per_user = SCP_Settings::resolve_usage_limit( $coupon_cfg, 'usage_limit_per_user' );

			$coupon->set_date_expires( $expires_dt->getTimestamp() );
			$coupon->set_usage_limit( $usage_limit );
			$coupon->set_usage_limit_per_user( $usage_limit_per_user );
			$coupon->set_individual_use( ! empty( $discount_cfg['individual_use'] ) );
			$coupon->set_exclude_sale_items( ! empty( $discount_cfg['exclude_sale_items'] ) );
			$coupon->set_free_shipping( ! empty( $discount_cfg['free_shipping'] ) );

			$min_amount = isset( $discount_cfg['min_cart_amount'] ) ? (float) $discount_cfg['min_cart_amount'] : 0.0;
			if ( $min_amount > 0 ) {
				$coupon->set_minimum_amount( $min_amount );
			}

			if ( ! empty( $discount_cfg['product_ids'] ) ) {
				$coupon->set_product_ids( array_map( 'intval', (array) $discount_cfg['product_ids'] ) );
			}
			if ( ! empty( $discount_cfg['excluded_product_ids'] ) ) {
				$coupon->set_excluded_product_ids( array_map( 'intval', (array) $discount_cfg['excluded_product_ids'] ) );
			}
			if ( ! empty( $discount_cfg['category_ids'] ) ) {
				$coupon->set_product_categories( array_map( 'intval', (array) $discount_cfg['category_ids'] ) );
			}
			if ( ! empty( $discount_cfg['excluded_category_ids'] ) ) {
				$coupon->set_excluded_product_categories( array_map( 'intval', (array) $discount_cfg['excluded_category_ids'] ) );
			}

			if ( ! empty( $coupon_cfg['bind_to_email'] ) && '' !== $email ) {
				$coupon->set_email_restrictions( array( strtolower( trim( $email ) ) ) );
			}

			$coupon->update_meta_data( '_scp_generated', '1' );
			$coupon->update_meta_data( '_scp_popup_design', sanitize_key( $design ) );

			$max_discount = isset( $discount_cfg['max_discount_amount'] ) ? (float) $discount_cfg['max_discount_amount'] : 0.0;
			if ( $max_discount > 0 ) {
				$coupon->update_meta_data( '_scp_max_discount_amount', $max_discount );
			}

			$coupon_id = $coupon->save();

			if ( ! $coupon_id ) {
				return new WP_Error( 'scp_coupon_save_failed', __( 'Failed to save the coupon in WooCommerce.', 'smart-coupon-popup-for-woocommerce' ) );
			}

			return array(
				'coupon_id'         => (int) $coupon_id,
				'code'              => $code,
				'percent'           => $percent,
				'expires_at'        => $expires_dt->format( 'Y-m-d H:i:s' ),
				'expires_timestamp' => $expires_dt->getTimestamp(),
			);
		} catch ( Throwable $e ) {
			return new WP_Error(
				'scp_coupon_exception',
				sprintf(
					/* translators: %s: error message */
					__( 'Error creating WooCommerce coupon: %s', 'smart-coupon-popup-for-woocommerce' ),
					$e->getMessage()
				)
			);
		}
	}
}
