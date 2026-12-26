<?php
/**
 * Guest/customer claim lifecycle, duplicate prevention, rate limiting, and order sync.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates coupon claims, validations, duplicate checks, and WooCommerce order sync.
 */
class SCP_Claim_Manager {

	const COOKIE_BROWSER_TOKEN = 'scp_browser_token';
	const COOKIE_CLAIMED_FLAG  = 'scp_claimed';

	/**
	 * Register WooCommerce order hooks to mark coupons as used (HPOS compatible).
	 */
	public static function init() {
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'sync_order_coupons_by_id' ), 20, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'sync_order_coupons' ), 20, 1 );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'handle_order_status_change' ), 20, 4 );
	}

	/**
	 * Sync coupons when classic checkout creates an order.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function sync_order_coupons_by_id( $order_id ) {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( $order ) {
			self::sync_order_coupons( $order );
		}
	}

	/**
	 * Sync coupons on order status transitions (handles Store API & admin orders).
	 *
	 * @param int      $order_id   Order ID.
	 * @param string   $old_status Previous status.
	 * @param string   $new_status New status.
	 * @param WC_Order $order      Order object.
	 */
	public static function handle_order_status_change( $order_id, $old_status, $new_status, $order = null ) {
		if ( ! $order && function_exists( 'wc_get_order' ) ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $order ) {
			return;
		}
		if ( in_array( $new_status, array( 'cancelled', 'failed', 'refunded' ), true ) ) {
			return;
		}
		self::sync_order_coupons( $order );
	}

	/**
	 * Mark any plugin-generated coupons on an order as used in scp_claims.
	 *
	 * @param WC_Order $order WooCommerce order object (HPOS safe).
	 */
	public static function sync_order_coupons( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_coupon_codes' ) ) {
			return;
		}

		$codes = $order->get_coupon_codes();
		if ( empty( $codes ) ) {
			return;
		}

		foreach ( $codes as $code ) {
			$claim = SCP_Database::get_claim_by_coupon_code( $code );
			if ( ! $claim ) {
				continue;
			}

			if ( (int) $claim->is_used === 1 && 'used' === $claim->status ) {
				continue;
			}

			SCP_Database::update_claim(
				(int) $claim->id,
				array(
					'is_used'  => 1,
					'status'   => 'used',
					'order_id' => (int) $order->get_id(),
					'used_at'  => current_time( 'mysql' ),
				)
			);
		}
	}

	/**
	 * Get or generate a hashed browser identifier from cookie.
	 *
	 * @return array{raw: string, hash: string, is_new: bool}
	 */
	public static function get_browser_identity() {
		$raw    = '';
		$is_new = false;

		if ( isset( $_COOKIE[ self::COOKIE_BROWSER_TOKEN ] ) ) {
			$candidate = sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE_BROWSER_TOKEN ] ) );
			if ( preg_match( '/^[a-f0-9]{32,64}$/', $candidate ) ) {
				$raw = $candidate;
			}
		}

		if ( '' === $raw ) {
			$raw    = bin2hex( random_bytes( 16 ) );
			$is_new = true;
		}

		return array(
			'raw'    => $raw,
			'hash'   => self::hash_identifier( $raw ),
			'is_new' => $is_new,
		);
	}

	/**
	 * Produce a salted SHA-256 hash using WordPress salt.
	 *
	 * @param string $value Raw identifier.
	 * @return string
	 */
	public static function hash_identifier( $value ) {
		if ( '' === $value ) {
			return '';
		}
		$salt = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : 'scp-fallback-salt';
		return hash_hmac( 'sha256', (string) $value, $salt );
	}

	/**
	 * Compute anonymized client IP hash for rate limiting only.
	 *
	 * @return string
	 */
	public static function get_ip_hash() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		return self::hash_identifier( $ip );
	}

	/**
	 * Check whether the current browser has already claimed a coupon (for UI suppression).
	 *
	 * @return bool
	 */
	public static function has_browser_claimed() {
		if ( ! empty( $_COOKIE[ self::COOKIE_CLAIMED_FLAG ] ) ) {
			return true;
		}
		if ( isset( $_COOKIE[ self::COOKIE_BROWSER_TOKEN ] ) ) {
			$raw   = sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE_BROWSER_TOKEN ] ) );
			$claim = SCP_Database::get_latest_claim_by_browser_hash( self::hash_identifier( $raw ) );
			if ( $claim && ! self::is_claim_reclaimable( $claim, SCP_Settings::get_all() ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Process a visitor discount claim request and generate a real WooCommerce coupon.
	 *
	 * @param array $input Submitted payload (email, phone, design, trigger_source, privacy_accepted).
	 * @return array|WP_Error
	 */
	public static function process_claim( $input ) {
		$settings = SCP_Settings::get_all();
		$general  = $settings['general'];
		$coupon   = $settings['coupon'];
		$content  = SCP_Settings::get_content_for_design( isset( $input['design'] ) ? $input['design'] : $settings['design']['active_design'] );

		if ( empty( $general['enabled'] ) ) {
			return new WP_Error( 'scp_disabled', __( 'The discount campaign is currently inactive.', 'smart-coupon-popup-for-woocommerce' ), array( 'status' => 403 ) );
		}

		if ( ! class_exists( 'WC_Coupon' ) ) {
			return new WP_Error( 'scp_wc_inactive', __( 'The store system is unavailable to issue discount coupons.', 'smart-coupon-popup-for-woocommerce' ), array( 'status' => 503 ) );
		}

		$ip_hash = self::get_ip_hash();
		if ( ! self::check_rate_limit( $ip_hash, $settings ) ) {
			return new WP_Error(
				'scp_rate_limited',
				$content['rate_limit_msg'],
				array( 'status' => 429 )
			);
		}

		$email_raw = isset( $input['email'] ) ? trim( sanitize_email( wp_unslash( $input['email'] ) ) ) : '';
		$phone_raw = isset( $input['phone'] ) ? trim( sanitize_text_field( wp_unslash( $input['phone'] ) ) ) : '';
		$design    = isset( $input['design'] ) ? sanitize_key( $input['design'] ) : $settings['design']['active_design'];
		$source    = isset( $input['trigger_source'] ) && 'shortcode' === $input['trigger_source'] ? 'shortcode' : 'auto';

		$valid_designs = array_keys( SCP_Settings::get_designs() );
		if ( ! in_array( $design, $valid_designs, true ) ) {
			$design = $settings['design']['active_design'];
		}

		if ( ! empty( $general['require_email'] ) ) {
			if ( '' === $email_raw || ! is_email( $email_raw ) ) {
				return new WP_Error( 'scp_invalid_email', $content['invalid_email_msg'], array( 'status' => 400 ) );
			}
		} elseif ( '' !== $email_raw && ! is_email( $email_raw ) ) {
			return new WP_Error( 'scp_invalid_email', $content['invalid_email_msg'], array( 'status' => 400 ) );
		}

		if ( ! empty( $general['collect_phone'] ) ) {
			if ( ! empty( $general['phone_required'] ) && '' === $phone_raw ) {
				return new WP_Error( 'scp_invalid_phone', $content['invalid_phone_msg'], array( 'status' => 400 ) );
			}
			if ( '' !== $phone_raw && ! self::is_valid_phone( $phone_raw ) ) {
				return new WP_Error( 'scp_invalid_phone', $content['invalid_phone_msg'], array( 'status' => 400 ) );
			}
		} else {
			$phone_raw = '';
		}

		if ( ! empty( $general['show_privacy_check'] ) && empty( $input['privacy_accepted'] ) ) {
			return new WP_Error( 'scp_privacy_required', __( 'Please accept the terms and privacy notice to continue.', 'smart-coupon-popup-for-woocommerce' ), array( 'status' => 400 ) );
		}

		// Check if registered emails are allowed to claim.
		if ( '' !== $email_raw && empty( $coupon['allow_registered'] ) && email_exists( $email_raw ) ) {
			return new WP_Error( 'scp_registered_blocked', __( 'This offer is reserved for new and guest customers.', 'smart-coupon-popup-for-woocommerce' ), array( 'status' => 403 ) );
		}

		$normalized_email = strtolower( $email_raw );
		$email_hash       = '' !== $normalized_email ? hash( 'sha256', $normalized_email ) : '';
		$browser          = self::get_browser_identity();

		// Server-side duplicate claim checks.
		if ( ! empty( $coupon['one_per_email'] ) && '' !== $email_hash ) {
			$existing_email_claim = SCP_Database::get_latest_claim_by_email_hash( $email_hash );
			if ( $existing_email_claim && ! self::is_claim_reclaimable( $existing_email_claim, $settings ) ) {
				return new WP_Error( 'scp_already_claimed_email', $content['already_claimed_msg'], array( 'status' => 409 ) );
			}
		}

		if ( ! empty( $coupon['one_per_browser'] ) ) {
			$existing_browser_claim = SCP_Database::get_latest_claim_by_browser_hash( $browser['hash'] );
			if ( $existing_browser_claim && ! self::is_claim_reclaimable( $existing_browser_claim, $settings ) ) {
				return new WP_Error( 'scp_already_claimed_browser', $content['already_claimed_msg'], array( 'status' => 409 ) );
			}
		}

		// Generate percentage and real WooCommerce coupon.
		$percent = SCP_Discount_Engine::select_random_percentage( $settings );
		if ( is_wp_error( $percent ) ) {
			return $percent;
		}

		$wc_result = SCP_Discount_Engine::create_woocommerce_coupon( $percent, $normalized_email, $design, $settings );
		if ( is_wp_error( $wc_result ) ) {
			return $wc_result;
		}

		$claim_id = SCP_Database::insert_claim(
			array(
				'email'            => $normalized_email,
				'email_hash'       => $email_hash,
				'phone'            => $phone_raw,
				'browser_hash'     => $browser['hash'],
				'ip_hash'          => $ip_hash,
				'coupon_id'        => $wc_result['coupon_id'],
				'coupon_code'      => $wc_result['code'],
				'discount_percent' => $wc_result['percent'],
				'popup_design'     => $design,
				'trigger_source'   => $source,
				'status'           => 'active',
				'is_used'          => 0,
				'created_at'       => current_time( 'mysql' ),
				'expires_at'       => $wc_result['expires_at'],
			)
		);

		if ( ! $claim_id ) {
			// Rollback WooCommerce coupon if claim insertion failed.
			wp_delete_post( $wc_result['coupon_id'], true );
			return new WP_Error( 'scp_db_error', $content['generic_error_msg'], array( 'status' => 500 ) );
		}

		if ( ! empty( $general['track_statistics'] ) ) {
			SCP_Database::increment_event( 'claims', $design );
		}

		$visitor_fallback = isset( $input['visitor_token'] ) ? sanitize_text_field( wp_unslash( $input['visitor_token'] ) ) : '';
		SCP_Visitor_Tracker::record_claim( $visitor_fallback );

		self::set_claim_cookies( $browser['raw'] );

		$expires_display = self::format_expiry( $wc_result['expires_timestamp'] );

		return array(
			'claim_id'          => $claim_id,
			'coupon_code'       => $wc_result['code'],
			'discount_percent'  => $wc_result['percent'],
			'expires_at'        => $wc_result['expires_at'],
			'expires_display'   => $expires_display,
			'coupon_message'    => str_replace( '{percent}', self::localize_digits( (string) $wc_result['percent'] ), $content['coupon_message'] ),
			'expiration_notice' => str_replace( '{expires}', $expires_display, $content['expiration_message'] ),
		);
	}

	/**
	 * Determine whether a prior claim permits a new claim based on admin rules.
	 *
	 * @param object $claim    Claim row.
	 * @param array  $settings Full settings array.
	 * @return bool
	 */
	public static function is_claim_reclaimable( $claim, $settings ) {
		$coupon_cfg = isset( $settings['coupon'] ) ? $settings['coupon'] : array();
		$now_ts     = SCP_Visitor_Tracker::now();
		$tz         = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );

		$is_expired = false;
		if ( 'expired' === $claim->status ) {
			$is_expired = true;
		} elseif ( ! empty( $claim->expires_at ) && (int) $claim->is_used === 0 ) {
			$exp_dt = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $claim->expires_at, $tz );
			$exp_ts = $exp_dt ? $exp_dt->getTimestamp() : strtotime( $claim->expires_at );
			if ( $exp_ts && $exp_ts < $now_ts ) {
				$is_expired = true;
			}
		}

		if ( $is_expired && ! empty( $coupon_cfg['allow_after_expiry'] ) && (int) $claim->is_used === 0 ) {
			return true;
		}

		if ( isset( $coupon_cfg['claim_frequency'] ) && 'cooldown_days' === $coupon_cfg['claim_frequency'] ) {
			$cooldown_days = max( 1, (int) ( isset( $coupon_cfg['claim_cooldown_days'] ) ? $coupon_cfg['claim_cooldown_days'] : 30 ) );
			$created_dt    = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $claim->created_at, $tz );
			$created_ts    = $created_dt ? $created_dt->getTimestamp() : strtotime( $claim->created_at );
			if ( $created_ts && ( $now_ts - $created_ts ) >= ( $cooldown_days * DAY_IN_SECONDS ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Revoke an active claim and disable/delete its WooCommerce coupon.
	 *
	 * @param int $claim_id Claim ID.
	 * @return bool
	 */
	public static function revoke_claim( $claim_id ) {
		$claim = SCP_Database::get_claim( $claim_id );
		if ( ! $claim ) {
			return false;
		}

		if ( (int) $claim->coupon_id > 0 ) {
			if ( class_exists( 'WC_Coupon' ) ) {
				$coupon = new WC_Coupon( (int) $claim->coupon_id );
				if ( $coupon->get_id() ) {
					$coupon->set_date_expires( time() - DAY_IN_SECONDS );
					$coupon->set_usage_limit( 0 );
					$coupon->update_meta_data( '_scp_revoked', '1' );
					$coupon->save();
				}
			}
			wp_trash_post( (int) $claim->coupon_id );
		}

		return SCP_Database::update_claim(
			(int) $claim->id,
			array(
				'status' => 'revoked',
			)
		);
	}

	/**
	 * Enforce sliding-window rate limiting per hashed client IP.
	 *
	 * @param string $ip_hash  Salted IP hash.
	 * @param array  $settings Settings array.
	 * @return bool True if allowed, false if rate-limited.
	 */
	private static function check_rate_limit( $ip_hash, $settings ) {
		$adv         = isset( $settings['advanced'] ) ? $settings['advanced'] : array();
		$max         = max( 1, (int) ( isset( $adv['rate_limit_max'] ) ? $adv['rate_limit_max'] : 5 ) );
		$window_mins = max( 1, (int) ( isset( $adv['rate_limit_window_mins'] ) ? $adv['rate_limit_window_mins'] : 15 ) );
		$key         = 'scp_rl_' . substr( $ip_hash, 0, 24 );
		$count       = (int) get_transient( $key );

		if ( $count >= $max ) {
			return false;
		}

		set_transient( $key, $count + 1, $window_mins * MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * Validate phone format (Iranian mobile or clean international digits).
	 *
	 * @param string $phone Phone string.
	 * @return bool
	 */
	public static function is_valid_phone( $phone ) {
		$normalized = strtr(
			$phone,
			array(
				'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
				'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
				'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			)
		);
		$clean = preg_replace( '/[\s\-()]/', '', $normalized );
		return (bool) preg_match( '/^(?:09\d{9}|\+?[1-9]\d{7,14})$/', $clean );
	}

	/**
	 * Set convenience cookies after a successful claim.
	 *
	 * @param string $browser_token Raw browser token.
	 */
	private static function set_claim_cookies( $browser_token ) {
		if ( headers_sent() ) {
			return;
		}
		$expire   = time() + ( 365 * DAY_IN_SECONDS );
		$secure   = is_ssl();
		$path     = defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/';
		$domain   = defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '';

		setcookie(
			self::COOKIE_BROWSER_TOKEN,
			$browser_token,
			array(
				'expires'  => $expire,
				'path'     => $path,
				'domain'   => $domain,
				'secure'   => $secure,
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);

		setcookie(
			self::COOKIE_CLAIMED_FLAG,
			'1',
			array(
				'expires'  => $expire,
				'path'     => $path,
				'domain'   => $domain,
				'secure'   => $secure,
				'httponly' => false,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * Determine whether the active WordPress locale is Persian (fa_*).
	 *
	 * @return bool
	 */
	public static function is_persian_locale() {
		$locale = function_exists( 'get_locale' ) ? (string) get_locale() : 'en_US';
		return 0 === strpos( $locale, 'fa' );
	}

	/**
	 * Localize digits according to the active locale (Persian digits for fa_*, ASCII otherwise).
	 *
	 * @param string|int|float $value Input value.
	 * @return string
	 */
	public static function localize_digits( $value ) {
		if ( self::is_persian_locale() ) {
			return self::to_persian_digits( (string) $value );
		}
		return (string) $value;
	}

	/**
	 * Format an expiration timestamp according to active locale.
	 *
	 * @param int $timestamp UTC Unix timestamp.
	 * @return string
	 */
	public static function format_expiry( $timestamp ) {
		$format = self::is_persian_locale() ? 'Y/m/d H:i' : 'Y-m-d H:i';
		if ( function_exists( 'wp_date' ) ) {
			return self::localize_digits( wp_date( $format, $timestamp ) );
		}
		return self::localize_digits( gmdate( $format, $timestamp ) );
	}

	/**
	 * Format an expiration timestamp for Persian display.
	 *
	 * @param int $timestamp UTC Unix timestamp.
	 * @return string
	 */
	public static function format_persian_expiry( $timestamp ) {
		return self::format_expiry( $timestamp );
	}

	/**
	 * Convert ASCII digits to Persian digits.
	 *
	 * @param string $value Input string.
	 * @return string
	 */
	public static function to_persian_digits( $value ) {
		return strtr(
			(string) $value,
			array(
				'0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
				'5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
			)
		);
	}
}
