<?php
/**
 * Visitor-level popup display tracking and cooldown scheduling.
 *
 * Separates display frequency state from coupon claim restrictions.
 * Supports both guest visitors (first-party cookie + DB + client fallback)
 * and logged-in WordPress users (user meta + DB synchronization).
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tracks popup display timestamps and evaluates cooldown eligibility.
 */
class SCP_Visitor_Tracker {

	const COOKIE_VISITOR_TOKEN  = 'scp_visitor_token';
	const COOKIE_LAST_DISPLAYED = 'scp_last_displayed';
	const USER_META_DISPLAYED   = '_scp_last_displayed_at';
	const USER_META_PAGES       = '_scp_page_displayed_map';

	/**
	 * Return current UTC Unix timestamp (compatible with standalone CLI tests).
	 *
	 * @return int
	 */
	public static function now() {
		if ( defined( 'SCP_TESTING' ) && SCP_TESTING && isset( $GLOBALS['scp_test_now'] ) ) {
			return (int) $GLOBALS['scp_test_now'];
		}
		return time();
	}

	/**
	 * Resolve existing visitor token from cookie or request without regenerating on every page load.
	 *
	 * @param string $fallback_token Optional client-supplied token.
	 * @param bool   $create_if_missing Whether to generate a new token if none exists.
	 * @return array{raw: string, hash: string, is_new: bool}
	 */
	public static function get_visitor_identity( $fallback_token = '', $create_if_missing = false ) {
		$raw    = '';
		$is_new = false;

		if ( isset( $_COOKIE[ self::COOKIE_VISITOR_TOKEN ] ) ) {
			$candidate = sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE_VISITOR_TOKEN ] ) );
			if ( preg_match( '/^[a-f0-9]{32,64}$/', $candidate ) ) {
				$raw = $candidate;
			}
		}

		if ( '' === $raw && '' !== $fallback_token ) {
			$candidate = sanitize_text_field( $fallback_token );
			if ( preg_match( '/^[a-f0-9]{32,64}$/', $candidate ) ) {
				$raw = $candidate;
			}
		}

		if ( '' === $raw && $create_if_missing ) {
			$raw    = bin2hex( random_bytes( 16 ) );
			$is_new = true;
		}

		return array(
			'raw'    => $raw,
			'hash'   => '' !== $raw ? SCP_Claim_Manager::hash_identifier( $raw ) : '',
			'is_new' => $is_new,
		);
	}

	/**
	 * Fetch visitor row by visitor_hash or user_id.
	 *
	 * @param string $visitor_hash Hashed visitor token.
	 * @param int    $user_id      WordPress user ID.
	 * @return object|null
	 */
	public static function get_visitor_record( $visitor_hash = '', $user_id = 0 ) {
		global $wpdb;
		$table = SCP_Database::visitors_table();

		if ( '' !== $visitor_hash ) {
			$row = $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE visitor_hash = %s LIMIT 1", $visitor_hash )
			);
			if ( $row ) {
				return $row;
			}
		}

		if ( $user_id > 0 ) {
			return $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d ORDER BY last_displayed_at DESC LIMIT 1", (int) $user_id )
			);
		}

		return null;
	}

	/**
	 * Retrieve the most recent popup display timestamp (Unix seconds) for the current visitor.
	 *
	 * @param string $page_key Optional page identifier when per-page cooldown is active.
	 * @param array  $settings Optional settings array.
	 * @return int Unix timestamp of last display, or 0 if never displayed.
	 */
	public static function get_last_displayed_timestamp( $page_key = '', $settings = null ) {
		if ( null === $settings ) {
			$settings = SCP_Settings::get_all();
		}

		$display       = isset( $settings['display'] ) ? $settings['display'] : array();
		$global_scope  = ! isset( $display['apply_cooldown_all_pages'] ) || ! empty( $display['apply_cooldown_all_pages'] );
		$user_id       = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$identity      = self::get_visitor_identity( '', false );
		$timestamps    = array( 0 );

		// 1. Check logged-in user meta (persists across devices/browsers for the same WP account).
		if ( $user_id > 0 && function_exists( 'get_user_meta' ) ) {
			if ( $global_scope ) {
				$timestamps[] = (int) get_user_meta( $user_id, self::USER_META_DISPLAYED, true );
			} elseif ( '' !== $page_key ) {
				$page_map = get_user_meta( $user_id, self::USER_META_PAGES, true );
				if ( is_array( $page_map ) && isset( $page_map[ $page_key ] ) ) {
					$timestamps[] = (int) $page_map[ $page_key ];
				}
			}
		}

		// 2. Check database visitor record (by visitor_hash or user_id).
		$row = self::get_visitor_record( $identity['hash'], $user_id );
		if ( $row ) {
			if ( $global_scope ) {
				$timestamps[] = (int) $row->last_displayed_at;
			} elseif ( '' !== $page_key && ! empty( $row->page_timestamps ) ) {
				$decoded = json_decode( $row->page_timestamps, true );
				if ( is_array( $decoded ) && isset( $decoded[ $page_key ] ) ) {
					$timestamps[] = (int) $decoded[ $page_key ];
				}
			}
		}

		// 3. Check lightweight first-party fallback cookie (useful if DB insert failed or user just logged out).
		if ( $global_scope && isset( $_COOKIE[ self::COOKIE_LAST_DISPLAYED ] ) ) {
			$cookie_ts = (int) sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE_LAST_DISPLAYED ] ) );
			if ( $cookie_ts > 0 && $cookie_ts <= self::now() + 60 ) {
				$timestamps[] = $cookie_ts;
			}
		}

		return max( $timestamps );
	}

	/**
	 * Determine whether the visitor is currently within the configured display cooldown window.
	 *
	 * @param string $page_key Optional page identifier for per-page scope.
	 * @param array  $settings Optional settings array.
	 * @return bool True if still in cooldown (must NOT auto-display), false if eligible.
	 */
	public static function is_in_cooldown( $page_key = '', $settings = null ) {
		if ( null === $settings ) {
			$settings = SCP_Settings::get_all();
		}

		$display        = isset( $settings['display'] ) ? $settings['display'] : array();
		$cooldown_hours = isset( $display['cooldown_hours'] ) ? (int) $display['cooldown_hours'] : 24;
		if ( $cooldown_hours <= 0 ) {
			return false;
		}

		$last_ts = self::get_last_displayed_timestamp( $page_key, $settings );
		if ( $last_ts <= 0 ) {
			return false;
		}

		$now_ts = self::now();
		return ( $now_ts - $last_ts ) < ( $cooldown_hours * HOUR_IN_SECONDS );
	}

	/**
	 * Record an actual popup display event (called only when the popup opens and becomes visible).
	 *
	 * Does NOT mark any discount as claimed or generate a coupon.
	 *
	 * @param string $fallback_token Optional client visitor token.
	 * @param string $page_key       Optional page identifier.
	 * @return array{visitor_token: string, last_displayed_at: int}
	 */
	public static function record_display( $fallback_token = '', $page_key = '' ) {
		global $wpdb;

		$now_ts   = self::now();
		$now_sql  = current_time( 'mysql' );
		$user_id  = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$identity = self::get_visitor_identity( $fallback_token, true );
		$table    = SCP_Database::visitors_table();

		$existing   = self::get_visitor_record( $identity['hash'], 0 );
		$page_map   = array();

		if ( $existing && ! empty( $existing->page_timestamps ) ) {
			$decoded = json_decode( $existing->page_timestamps, true );
			if ( is_array( $decoded ) ) {
				$page_map = $decoded;
			}
		}

		if ( '' !== $page_key ) {
			$page_map[ $page_key ] = $now_ts;
			// Keep map bounded to latest 30 pages per visitor.
			if ( count( $page_map ) > 30 ) {
				asort( $page_map );
				$page_map = array_slice( $page_map, -30, null, true );
			}
		}

		$page_json = ! empty( $page_map ) ? wp_json_encode( $page_map ) : null;

		if ( $existing ) {
			$wpdb->update(
				$table,
				array(
					'user_id'           => $user_id > 0 ? $user_id : (int) $existing->user_id,
					'last_displayed_at' => $now_ts,
					'display_count'     => (int) $existing->display_count + 1,
					'page_timestamps'   => $page_json,
					'updated_at'        => $now_sql,
				),
				array( 'id' => (int) $existing->id ),
				array( '%d', '%d', '%d', '%s', '%s' ),
				array( '%d' )
			);
		} else {
			$wpdb->insert(
				$table,
				array(
					'visitor_hash'      => $identity['hash'],
					'user_id'           => $user_id,
					'last_displayed_at' => $now_ts,
					'last_dismissed_at' => 0,
					'last_claimed_at'   => 0,
					'display_count'     => 1,
					'page_timestamps'   => $page_json,
					'updated_at'        => $now_sql,
				),
				array( '%s', '%d', '%d', '%d', '%d', '%d', '%s', '%s' )
			);
		}

		if ( $user_id > 0 && function_exists( 'update_user_meta' ) ) {
			update_user_meta( $user_id, self::USER_META_DISPLAYED, $now_ts );
			if ( ! empty( $page_map ) ) {
				update_user_meta( $user_id, self::USER_META_PAGES, $page_map );
			}
		}

		self::set_visitor_cookies( $identity['raw'], $now_ts );

		return array(
			'visitor_token'     => $identity['raw'],
			'last_displayed_at' => $now_ts,
		);
	}

	/**
	 * Record that a visitor dismissed the popup without claiming a discount.
	 *
	 * @param string $fallback_token Optional client visitor token.
	 */
	public static function record_dismissal( $fallback_token = '' ) {
		global $wpdb;

		$identity = self::get_visitor_identity( $fallback_token, false );
		$user_id  = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$existing = self::get_visitor_record( $identity['hash'], $user_id );
		if ( ! $existing ) {
			return;
		}

		$wpdb->update(
			SCP_Database::visitors_table(),
			array(
				'last_dismissed_at' => self::now(),
				'updated_at'        => current_time( 'mysql' ),
			),
			array( 'id' => (int) $existing->id ),
			array( '%d', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Record timestamp of a successful claim on the visitor row (does not alter display cooldown).
	 *
	 * @param string $fallback_token Optional client visitor token.
	 */
	public static function record_claim( $fallback_token = '' ) {
		global $wpdb;

		$identity = self::get_visitor_identity( $fallback_token, false );
		$user_id  = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$existing = self::get_visitor_record( $identity['hash'], $user_id );
		if ( ! $existing ) {
			return;
		}

		$wpdb->update(
			SCP_Database::visitors_table(),
			array(
				'last_claimed_at' => self::now(),
				'updated_at'      => current_time( 'mysql' ),
			),
			array( 'id' => (int) $existing->id ),
			array( '%d', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Return summary statistics of tracked visitors for the admin UI.
	 *
	 * @return array{total_visitors: int, in_cooldown: int, total_displays: int}
	 */
	public static function get_tracking_summary() {
		global $wpdb;
		$table          = SCP_Database::visitors_table();
		$cooldown_hours = max( 1, (int) SCP_Settings::get( 'display', 'cooldown_hours', 24 ) );
		$cutoff         = self::now() - ( $cooldown_hours * HOUR_IN_SECONDS );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT
					COUNT(*) AS total_visitors,
					SUM(CASE WHEN last_displayed_at > %d THEN 1 ELSE 0 END) AS in_cooldown,
					COALESCE(SUM(display_count), 0) AS total_displays
				FROM {$table}",
				$cutoff
			)
		);

		return array(
			'total_visitors' => $row ? (int) $row->total_visitors : 0,
			'in_cooldown'    => $row ? (int) $row->in_cooldown : 0,
			'total_displays' => $row ? (int) $row->total_displays : 0,
		);
	}

	/**
	 * Reset all visitor display-cooldown records without deleting claim history or coupons.
	 *
	 * @return int Number of visitor records cleared.
	 */
	public static function reset_all_display_records() {
		global $wpdb;
		$table = SCP_Database::visitors_table();
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( "DELETE FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		if ( function_exists( 'delete_metadata' ) ) {
			delete_metadata( 'user', 0, self::USER_META_DISPLAYED, '', true );
			delete_metadata( 'user', 0, self::USER_META_PAGES, '', true );
		}

		update_option( 'scp_display_reset_at', self::now() );
		return $count;
	}

	/**
	 * Persist first-party visitor cookies safely.
	 *
	 * @param string $visitor_token     Raw visitor token.
	 * @param int    $last_displayed_at Display timestamp.
	 */
	private static function set_visitor_cookies( $visitor_token, $last_displayed_at ) {
		if ( headers_sent() ) {
			return;
		}
		$expire = time() + ( 365 * DAY_IN_SECONDS );
		$secure = is_ssl();
		$path   = defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/';
		$domain = defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '';

		setcookie(
			self::COOKIE_VISITOR_TOKEN,
			$visitor_token,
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
			self::COOKIE_LAST_DISPLAYED,
			(string) (int) $last_displayed_at,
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
}
