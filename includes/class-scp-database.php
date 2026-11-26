<?php
/**
 * Database schema, migrations, and query layer.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages custom tables for claim tracking and popup analytics.
 */
class SCP_Database {

	/**
	 * Get the claims table name.
	 *
	 * @return string
	 */
	public static function claims_table() {
		global $wpdb;
		return $wpdb->prefix . 'scp_claims';
	}

	/**
	 * Get the events table name.
	 *
	 * @return string
	 */
	public static function events_table() {
		global $wpdb;
		return $wpdb->prefix . 'scp_events';
	}

	/**
	 * Get the visitors display-tracking table name.
	 *
	 * @return string
	 */
	public static function visitors_table() {
		global $wpdb;
		return $wpdb->prefix . 'scp_visitors';
	}

	/**
	 * Create or upgrade plugin tables using dbDelta.
	 */
	public static function install() {
		global $wpdb;

		if ( ! function_exists( 'dbDelta' ) && defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/upgrade.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$charset_collate = $wpdb->get_charset_collate();
		$claims_table    = self::claims_table();
		$events_table    = self::events_table();
		$visitors_table  = self::visitors_table();

		$sql_claims = "CREATE TABLE {$claims_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL DEFAULT '',
			email_hash char(64) NOT NULL DEFAULT '',
			phone varchar(40) NOT NULL DEFAULT '',
			browser_hash char(64) NOT NULL DEFAULT '',
			ip_hash char(64) NOT NULL DEFAULT '',
			coupon_id bigint(20) unsigned NOT NULL DEFAULT 0,
			coupon_code varchar(100) NOT NULL DEFAULT '',
			discount_percent decimal(5,2) NOT NULL DEFAULT 0.00,
			popup_design varchar(40) NOT NULL DEFAULT 'lucky_wheel',
			trigger_source varchar(30) NOT NULL DEFAULT 'auto',
			status varchar(30) NOT NULL DEFAULT 'active',
			is_used tinyint(1) NOT NULL DEFAULT 0,
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			used_at datetime DEFAULT NULL,
			created_at datetime NOT NULL,
			expires_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY coupon_code (coupon_code),
			KEY email_hash (email_hash),
			KEY browser_hash (browser_hash),
			KEY status (status),
			KEY is_used (is_used),
			KEY popup_design (popup_design),
			KEY created_at (created_at),
			KEY expires_at (expires_at)
		) {$charset_collate};";

		$sql_events = "CREATE TABLE {$events_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_date date NOT NULL,
			popup_design varchar(40) NOT NULL DEFAULT 'lucky_wheel',
			impressions bigint(20) unsigned NOT NULL DEFAULT 0,
			interactions bigint(20) unsigned NOT NULL DEFAULT 0,
			claims bigint(20) unsigned NOT NULL DEFAULT 0,
			dismissals bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY date_design (event_date, popup_design),
			KEY event_date (event_date),
			KEY popup_design (popup_design)
		) {$charset_collate};";

		$sql_visitors = "CREATE TABLE {$visitors_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			visitor_hash char(64) NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			last_displayed_at bigint(20) unsigned NOT NULL DEFAULT 0,
			last_dismissed_at bigint(20) unsigned NOT NULL DEFAULT 0,
			last_claimed_at bigint(20) unsigned NOT NULL DEFAULT 0,
			display_count int(10) unsigned NOT NULL DEFAULT 0,
			page_timestamps longtext DEFAULT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY visitor_hash (visitor_hash),
			KEY user_id (user_id),
			KEY last_displayed_at (last_displayed_at)
		) {$charset_collate};";

		if ( function_exists( 'dbDelta' ) ) {
			dbDelta( $sql_claims );
			dbDelta( $sql_events );
			dbDelta( $sql_visitors );
		} else {
			// Fallback for isolated test environments without wp-admin/includes/upgrade.php.
			$wpdb->query( $sql_claims ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->query( $sql_events ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->query( $sql_visitors ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		update_option( 'scp_db_version', SCP_DB_VERSION );
	}

	/**
	 * Run database upgrade check if schema version changed.
	 */
	public static function maybe_upgrade() {
		$installed_version = get_option( 'scp_db_version', '' );
		if ( SCP_DB_VERSION !== $installed_version ) {
			self::install();
		}
	}

	/**
	 * Insert a new claim row.
	 *
	 * @param array $data Claim fields.
	 * @return int|false Inserted ID or false on failure.
	 */
	public static function insert_claim( $data ) {
		global $wpdb;
		$table = self::claims_table();

		$defaults = array(
			'email'            => '',
			'email_hash'       => '',
			'phone'            => '',
			'browser_hash'     => '',
			'ip_hash'          => '',
			'coupon_id'        => 0,
			'coupon_code'      => '',
			'discount_percent' => 0,
			'popup_design'     => 'lucky_wheel',
			'trigger_source'   => 'auto',
			'status'           => 'active',
			'is_used'          => 0,
			'order_id'         => 0,
			'used_at'          => null,
			'created_at'       => current_time( 'mysql' ),
			'expires_at'       => null,
		);

		$row = wp_parse_args( $data, $defaults );

		$inserted = $wpdb->insert(
			$table,
			array(
				'email'            => $row['email'],
				'email_hash'       => $row['email_hash'],
				'phone'            => $row['phone'],
				'browser_hash'     => $row['browser_hash'],
				'ip_hash'          => $row['ip_hash'],
				'coupon_id'        => (int) $row['coupon_id'],
				'coupon_code'      => $row['coupon_code'],
				'discount_percent' => (float) $row['discount_percent'],
				'popup_design'     => $row['popup_design'],
				'trigger_source'   => $row['trigger_source'],
				'status'           => $row['status'],
				'is_used'          => (int) $row['is_used'],
				'order_id'         => (int) $row['order_id'],
				'used_at'          => $row['used_at'],
				'created_at'       => $row['created_at'],
				'expires_at'       => $row['expires_at'],
			),
			array(
				'%s', '%s', '%s', '%s', '%s', '%d', '%s', '%f', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s',
			)
		);

		if ( false === $inserted ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Find the latest claim matching an email hash.
	 *
	 * @param string $email_hash SHA-256 hash of normalized email.
	 * @return object|null
	 */
	public static function get_latest_claim_by_email_hash( $email_hash ) {
		global $wpdb;
		if ( '' === $email_hash ) {
			return null;
		}
		$table = self::claims_table();
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE email_hash = %s AND status != %s ORDER BY id DESC LIMIT 1",
				$email_hash,
				'revoked'
			)
		);
	}

	/**
	 * Find the latest claim matching a browser hash.
	 *
	 * @param string $browser_hash SHA-256 hash of browser token.
	 * @return object|null
	 */
	public static function get_latest_claim_by_browser_hash( $browser_hash ) {
		global $wpdb;
		if ( '' === $browser_hash ) {
			return null;
		}
		$table = self::claims_table();
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE browser_hash = %s AND status != %s ORDER BY id DESC LIMIT 1",
				$browser_hash,
				'revoked'
			)
		);
	}

	/**
	 * Fetch a claim by ID.
	 *
	 * @param int $claim_id Claim ID.
	 * @return object|null
	 */
	public static function get_claim( $claim_id ) {
		global $wpdb;
		$table = self::claims_table();
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $claim_id )
		);
	}

	/**
	 * Fetch a claim by coupon code.
	 *
	 * @param string $coupon_code Coupon code.
	 * @return object|null
	 */
	public static function get_claim_by_coupon_code( $coupon_code ) {
		global $wpdb;
		$table = self::claims_table();
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE coupon_code = %s LIMIT 1", $coupon_code )
		);
	}

	/**
	 * Update claim status fields.
	 *
	 * @param int   $claim_id Claim ID.
	 * @param array $fields   Key-value fields to update.
	 * @return bool
	 */
	public static function update_claim( $claim_id, $fields ) {
		global $wpdb;
		$table   = self::claims_table();
		$allowed = array( 'status', 'is_used', 'order_id', 'used_at', 'expires_at', 'email', 'email_hash', 'phone' );
		$data    = array();
		$formats = array();

		foreach ( $fields as $key => $value ) {
			if ( ! in_array( $key, $allowed, true ) ) {
				continue;
			}
			$data[ $key ] = $value;
			$formats[]    = in_array( $key, array( 'is_used', 'order_id' ), true ) ? '%d' : '%s';
		}

		if ( empty( $data ) ) {
			return false;
		}

		$updated = $wpdb->update(
			$table,
			$data,
			array( 'id' => (int) $claim_id ),
			$formats,
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Record an aggregated daily event count (impression, interaction, claim, dismissal).
	 *
	 * @param string $event_type Event column name.
	 * @param string $design     Popup design slug.
	 */
	public static function increment_event( $event_type, $design ) {
		global $wpdb;

		$valid_columns = array( 'impressions', 'interactions', 'claims', 'dismissals' );
		if ( ! in_array( $event_type, $valid_columns, true ) ) {
			return;
		}

		$table      = self::events_table();
		$event_date = current_time( 'Y-m-d' );
		$design     = sanitize_key( $design );

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (event_date, popup_design, {$event_type})
				VALUES (%s, %s, 1)
				ON DUPLICATE KEY UPDATE {$event_type} = {$event_type} + 1",
				$event_date,
				$design
			)
		);
	}

	/**
	 * Synchronize expired status for active unused claims past their expiration date.
	 */
	public static function sync_expired_statuses() {
		global $wpdb;
		$table = self::claims_table();
		$now   = current_time( 'mysql' );

		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
				SET status = 'expired'
				WHERE status = 'active'
				AND is_used = 0
				AND expires_at IS NOT NULL
				AND expires_at < %s",
				$now
			)
		);
	}

	/**
	 * Query claims with search, filter, sort, date range, and pagination.
	 *
	 * @param array $args Query parameters.
	 * @return array{items: array, total: int}
	 */
	public static function query_claims( $args = array() ) {
		global $wpdb;
		self::sync_expired_statuses();

		$defaults = array(
			'search'    => '',
			'status'    => '',
			'design'    => '',
			'used'      => '',
			'date_from' => '',
			'date_to'   => '',
			'orderby'   => 'created_at',
			'order'     => 'DESC',
			'per_page'  => 20,
			'page'      => 1,
		);

		$args  = wp_parse_args( $args, $defaults );
		$table = self::claims_table();

		$where  = array( '1=1' );
		$params = array();

		if ( '' !== $args['search'] ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[]  = '(email LIKE %s OR coupon_code LIKE %s OR phone LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		if ( '' !== $args['status'] && in_array( $args['status'], array( 'active', 'used', 'expired', 'revoked' ), true ) ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}

		if ( '' !== $args['design'] ) {
			$where[]  = 'popup_design = %s';
			$params[] = sanitize_key( $args['design'] );
		}

		if ( '1' === (string) $args['used'] || '0' === (string) $args['used'] ) {
			$where[]  = 'is_used = %d';
			$params[] = (int) $args['used'];
		}

		if ( '' !== $args['date_from'] ) {
			$where[]  = 'created_at >= %s';
			$params[] = sanitize_text_field( $args['date_from'] ) . ' 00:00:00';
		}

		if ( '' !== $args['date_to'] ) {
			$where[]  = 'created_at <= %s';
			$params[] = sanitize_text_field( $args['date_to'] ) . ' 23:59:59';
		}

		$where_sql = implode( ' AND ', $where );

		$allowed_orderby = array( 'id', 'email', 'coupon_code', 'discount_percent', 'created_at', 'expires_at', 'status', 'is_used' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
		$order           = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
		if ( ! empty( $params ) ) {
			$count_sql = $wpdb->prepare( $count_sql, $params ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
		$total = (int) $wpdb->get_var( $count_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$per_page = max( 1, min( 500, (int) $args['per_page'] ) );
		$page     = max( 1, (int) $args['page'] );
		$offset   = ( $page - 1 ) * $per_page;

		$items_sql    = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$items_params = array_merge( $params, array( $per_page, $offset ) );
		$items        = $wpdb->get_results( $wpdb->prepare( $items_sql, $items_params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return array(
			'items' => is_array( $items ) ? $items : array(),
			'total' => $total,
		);
	}

	/**
	 * Compute dashboard and analytics summary from real database records.
	 *
	 * @param int $days Number of days for series/event range.
	 * @return array
	 */
	public static function get_statistics( $days = 30 ) {
		global $wpdb;
		self::sync_expired_statuses();

		$claims_table = self::claims_table();
		$events_table = self::events_table();
		$days         = max( 1, min( 365, (int) $days ) );
		$since_date   = gmdate( 'Y-m-d', strtotime( "-{$days} days", current_time( 'timestamp' ) ) );

		$summary = $wpdb->get_row(
			"SELECT
				COUNT(*) AS total_claims,
				SUM(CASE WHEN is_used = 1 OR status = 'used' THEN 1 ELSE 0 END) AS used_coupons,
				SUM(CASE WHEN is_used = 0 AND status = 'active' THEN 1 ELSE 0 END) AS unused_active_coupons,
				SUM(CASE WHEN is_used = 0 AND status = 'expired' THEN 1 ELSE 0 END) AS expired_coupons,
				SUM(CASE WHEN status = 'revoked' THEN 1 ELSE 0 END) AS revoked_coupons,
				COALESCE(SUM(discount_percent), 0) AS total_discount_percent,
				COALESCE(AVG(discount_percent), 0) AS avg_discount_percent
			FROM {$claims_table}"
		);

		$events_totals = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT
					COALESCE(SUM(impressions), 0) AS impressions,
					COALESCE(SUM(interactions), 0) AS interactions,
					COALESCE(SUM(claims), 0) AS tracked_claims,
					COALESCE(SUM(dismissals), 0) AS dismissals
				FROM {$events_table}
				WHERE event_date >= %s",
				$since_date
			)
		);

		$by_design = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					e.popup_design,
					COALESCE(SUM(e.impressions), 0) AS impressions,
					COALESCE(SUM(e.interactions), 0) AS interactions,
					COALESCE(SUM(e.claims), 0) AS claims
				FROM {$events_table} e
				WHERE e.event_date >= %s
				GROUP BY e.popup_design",
				$since_date
			)
		);

		$claims_by_design = $wpdb->get_results(
			"SELECT
				popup_design,
				COUNT(*) AS total_claims,
				SUM(CASE WHEN is_used = 1 OR status = 'used' THEN 1 ELSE 0 END) AS used_claims
			FROM {$claims_table}
			GROUP BY popup_design"
		);

		$daily_series = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					event_date,
					COALESCE(SUM(impressions), 0) AS impressions,
					COALESCE(SUM(interactions), 0) AS interactions,
					COALESCE(SUM(claims), 0) AS claims
				FROM {$events_table}
				WHERE event_date >= %s
				GROUP BY event_date
				ORDER BY event_date ASC",
				$since_date
			)
		);

		$monthly_series = $wpdb->get_results(
			"SELECT
				DATE_FORMAT(created_at, '%Y-%m') AS month_key,
				COUNT(*) AS total_claims,
				SUM(CASE WHEN is_used = 1 OR status = 'used' THEN 1 ELSE 0 END) AS used_claims
			FROM {$claims_table}
			GROUP BY DATE_FORMAT(created_at, '%Y-%m')
			ORDER BY month_key DESC
			LIMIT 12"
		);

		$total_claims = $summary ? (int) $summary->total_claims : 0;
		$used_coupons = $summary ? (int) $summary->used_coupons : 0;
		$impressions  = $events_totals ? (int) $events_totals->impressions : 0;
		$interactions = $events_totals ? (int) $events_totals->interactions : 0;

		$design_map = array();
		$design_slugs = class_exists( 'SCP_Settings' ) ? array_keys( SCP_Settings::get_designs() ) : array( 'lucky_wheel', 'mystery_reveal', 'scratch_card', 'gift_box', 'pick_gift', 'mystery_vault', 'lucky_envelope', 'discount_puzzle' );
		foreach ( $design_slugs as $slug ) {
			$design_map[ $slug ] = array(
				'design'          => $slug,
				'impressions'     => 0,
				'interactions'    => 0,
				'claims'          => 0,
				'used_claims'     => 0,
				'conversion_rate' => 0.0,
			);
		}

		if ( is_array( $by_design ) ) {
			foreach ( $by_design as $row ) {
				$slug = $row->popup_design;
				if ( isset( $design_map[ $slug ] ) ) {
					$design_map[ $slug ]['impressions']  = (int) $row->impressions;
					$design_map[ $slug ]['interactions'] = (int) $row->interactions;
				}
			}
		}

		if ( is_array( $claims_by_design ) ) {
			foreach ( $claims_by_design as $row ) {
				$slug = $row->popup_design;
				if ( isset( $design_map[ $slug ] ) ) {
					$design_map[ $slug ]['claims']      = (int) $row->total_claims;
					$design_map[ $slug ]['used_claims'] = (int) $row->used_claims;
				}
			}
		}

		$popular_design = '';
		$max_claims     = 0;
		foreach ( $design_map as $slug => $d ) {
			if ( $d['impressions'] > 0 ) {
				$design_map[ $slug ]['conversion_rate'] = round( ( $d['claims'] / $d['impressions'] ) * 100, 1 );
			}
			if ( $d['claims'] > $max_claims ) {
				$max_claims     = $d['claims'];
				$popular_design = $slug;
			}
		}

		$conversion_rate = $impressions > 0 ? round( ( $total_claims / $impressions ) * 100, 1 ) : 0.0;
		$usage_rate      = $total_claims > 0 ? round( ( $used_coupons / $total_claims ) * 100, 1 ) : 0.0;

		return array(
			'total_generated'        => $total_claims,
			'total_claimed'          => $total_claims,
			'used_coupons'           => $used_coupons,
			'unused_coupons'         => $summary ? (int) $summary->unused_active_coupons : 0,
			'expired_coupons'        => $summary ? (int) $summary->expired_coupons : 0,
			'revoked_coupons'        => $summary ? (int) $summary->revoked_coupons : 0,
			'total_discount_percent' => $summary ? round( (float) $summary->total_discount_percent, 1 ) : 0.0,
			'avg_discount_percent'   => $summary ? round( (float) $summary->avg_discount_percent, 1 ) : 0.0,
			'impressions'            => $impressions,
			'interactions'           => $interactions,
			'conversion_rate'        => $conversion_rate,
			'usage_rate'             => $usage_rate,
			'popular_design'         => $popular_design,
			'designs'                => $design_map,
			'daily_series'           => is_array( $daily_series ) ? $daily_series : array(),
			'monthly_series'         => is_array( $monthly_series ) ? array_reverse( $monthly_series ) : array(),
		);
	}

	/**
	 * Retrieve claims for a given email address for WP personal data export.
	 *
	 * @param string $email Email address.
	 * @return array
	 */
	public static function get_claims_by_email( $email ) {
		global $wpdb;
		$table = self::claims_table();
		$hash  = hash( 'sha256', strtolower( trim( $email ) ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE email_hash = %s OR email = %s ORDER BY id DESC", $hash, $email )
		);
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Anonymize personal identifiers on claims for WP personal data erasure.
	 *
	 * @param string $email Email address.
	 * @return int Number of rows anonymized.
	 */
	public static function anonymize_claims_by_email( $email ) {
		global $wpdb;
		$table = self::claims_table();
		$hash  = hash( 'sha256', strtolower( trim( $email ) ) );
		$count = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
				SET email = '', email_hash = '', phone = '', browser_hash = '', ip_hash = ''
				WHERE email_hash = %s OR email = %s",
				$hash,
				$email
			)
		);
		return (int) $count;
	}
}
