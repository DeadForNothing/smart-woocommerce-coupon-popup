<?php
/**
 * Standalone WordPress + WooCommerce test bootstrap for CLI verification.
 *
 * @package SmartCouponPopup\Tests
 */

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'SCP_TESTING', true );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );
define( 'MINUTE_IN_SECONDS', 60 );

$GLOBALS['scp_test_options']    = array();
$GLOBALS['scp_test_transients'] = array();
$GLOBALS['scp_test_coupons']    = array();
$GLOBALS['scp_test_coupon_seq'] = 100;
$GLOBALS['scp_test_actions']    = array();
$GLOBALS['scp_test_filters']    = array();
$GLOBALS['scp_test_shortcodes'] = array();
$GLOBALS['scp_test_cron']       = array();
$GLOBALS['scp_test_now']        = time();
$GLOBALS['scp_test_is_admin']   = false;
$GLOBALS['scp_test_user_id']    = 0;
$GLOBALS['scp_test_user_meta']  = array();
$GLOBALS['scp_test_object_id']  = 10;
$GLOBALS['scp_test_locale']     = 'en_US';
$GLOBALS['scp_test_mo_strings'] = array();

class WP_Error {
	public $code;
	public $message;
	public $data;
	public function __construct( $code = '', $message = '', $data = '' ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
	public function get_error_data() { return $this->data; }
}

function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
function plugin_dir_path( $file ) { return rtrim( dirname( $file ), '/\\' ) . '/'; }
function plugin_dir_url( $file ) { return 'https://example.test/wp-content/plugins/smart-coupon-popup/'; }
function plugin_basename( $file ) { return 'smart-coupon-popup-for-woocommerce/smart-coupon-popup.php'; }
function trailingslashit( $s ) { return rtrim( $s, '/\\' ) . '/'; }
function wp_unslash( $v ) { return is_array( $v ) ? array_map( 'wp_unslash', $v ) : stripslashes( (string) $v ); }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_email( $e ) { return filter_var( trim( (string) $e ), FILTER_SANITIZE_EMAIL ); }
function is_email( $e ) { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); }
function sanitize_hex_color( $c ) { return preg_match( '/^#[A-Fa-f0-9]{6}$/', (string) $c ) ? $c : ''; }
function sanitize_html_class( $c ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $c ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_textarea( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( $u ) { return (string) $u; }
function wp_json_encode( $d, $opt = 0 ) { return json_encode( $d, $opt ); }
function number_format_i18n( $n ) { return number_format( (float) $n ); }
function wp_parse_args( $args, $defaults = array() ) { return array_merge( $defaults, (array) $args ); }
function wp_timezone() { return new DateTimeZone( 'Asia/Tehran' ); }
function wp_salt( $scheme = 'auth' ) { return 'unit-test-salt-' . $scheme; }
function is_ssl() { return true; }
function is_admin() { return ! empty( $GLOBALS['scp_test_is_admin'] ); }
function wp_doing_ajax() { return false; }
function current_user_can( $cap ) { return true; }
function email_exists( $email ) { return 'registered@example.com' === strtolower( $email ); }
function get_queried_object_id() { return (int) $GLOBALS['scp_test_object_id']; }
function get_current_user_id() { return (int) $GLOBALS['scp_test_user_id']; }
function get_user_meta( $user_id, $key = '', $single = false ) {
	$val = isset( $GLOBALS['scp_test_user_meta'][ $user_id ][ $key ] ) ? $GLOBALS['scp_test_user_meta'][ $user_id ][ $key ] : '';
	return $single ? $val : array( $val );
}
function update_user_meta( $user_id, $key, $value ) {
	$GLOBALS['scp_test_user_meta'][ $user_id ][ $key ] = $value;
	return true;
}
function delete_metadata( $meta_type, $object_id, $meta_key, $meta_value = '', $delete_all = false ) {
	if ( 'user' === $meta_type && $delete_all ) {
		foreach ( $GLOBALS['scp_test_user_meta'] as $uid => $meta ) {
			unset( $GLOBALS['scp_test_user_meta'][ $uid ][ $meta_key ] );
		}
	}
	return true;
}
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function admin_url( $path = '' ) { return 'https://example.test/wp-admin/' . ltrim( $path, '/' ); }
function rest_url( $path = '' ) { return 'https://example.test/wp-json/' . ltrim( $path, '/' ); }
function wp_create_nonce( $action = -1 ) { return 'nonce_' . $action; }
function wp_verify_nonce( $nonce, $action = -1 ) { return $nonce === 'nonce_' . $action; }
function wp_nonce_field( $action = -1 ) { echo '<input type="hidden" name="_wpnonce" value="nonce_' . esc_attr( $action ) . '" />'; }
function wp_nonce_url( $url, $action = -1 ) { return $url . '&_wpnonce=nonce_' . $action; }
function checked( $a, $b = true ) { if ( $a == $b ) echo 'checked="checked"'; }
function selected( $a, $b = true ) { if ( $a == $b ) echo 'selected="selected"'; }
function add_query_arg( $args, $url ) { return $url . ( strpos( $url, '?' ) === false ? '?' : '&' ) . http_build_query( $args ); }
function get_edit_post_link( $id ) { return 'https://example.test/wp-admin/post.php?post=' . (int) $id; }
function shortcode_atts( $pairs, $atts, $shortcode = '' ) { return array_merge( $pairs, (array) $atts ); }
function has_shortcode( $c, $t ) { return strpos( (string) $c, '[' . $t ) !== false; }
function wp_style_is( $h, $l = 'enqueued' ) { return false; }
function wp_enqueue_style() {}
function wp_enqueue_script() {}
function wp_add_inline_style() {}
function wp_localize_script() {}
function get_locale() { return $GLOBALS['scp_test_locale']; }
function is_rtl() { return 0 === strpos( get_locale(), 'fa' ) || 0 === strpos( get_locale(), 'ar' ); }
function get_bloginfo( $show = '' ) { return 'language' === $show ? str_replace( '_', '-', get_locale() ) : 'Test Store'; }
function scp_test_load_mo( $path ) {
	if ( ! file_exists( $path ) ) {
		return array();
	}
	$data = file_get_contents( $path );
	$hdr  = unpack( 'Vmagic/Vrev/Vcount/Vorig_off/Vtrans_off', substr( $data, 0, 20 ) );
	if ( ! $hdr || $hdr['magic'] !== 0x950412de ) {
		return array();
	}
	$map = array();
	for ( $i = 0; $i < $hdr['count']; $i++ ) {
		$o = unpack( 'Vlen/Voff', substr( $data, $hdr['orig_off'] + $i * 8, 8 ) );
		$t = unpack( 'Vlen/Voff', substr( $data, $hdr['trans_off'] + $i * 8, 8 ) );
		$k = substr( $data, $o['off'], $o['len'] );
		$v = substr( $data, $t['off'], $t['len'] );
		$map[ $k ] = $v;
	}
	return $map;
}
function load_plugin_textdomain( $domain, $deprecated = false, $rel_path = '' ) {
	$locale = get_locale();
	$clean  = preg_replace( '#^' . preg_quote( $domain, '#' ) . '/#', '', trim( $rel_path, '/' ) );
	$mo     = ABSPATH . $clean . "/{$domain}-{$locale}.mo";
	$GLOBALS['scp_test_mo_strings'] = scp_test_load_mo( $mo );
	return ! empty( $GLOBALS['scp_test_mo_strings'] );
}
function __( $text, $domain = 'default' ) {
	if ( isset( $GLOBALS['scp_test_mo_strings'][ $text ] ) && $GLOBALS['scp_test_mo_strings'][ $text ] !== '' ) {
		return $GLOBALS['scp_test_mo_strings'][ $text ];
	}
	return $text;
}
function _e( $text, $domain = 'default' ) { echo __( $text, $domain ); }
function esc_html__( $text, $domain = 'default' ) { return esc_html( __( $text, $domain ) ); }
function esc_html_e( $text, $domain = 'default' ) { echo esc_html__( $text, $domain ); }
function esc_attr__( $text, $domain = 'default' ) { return esc_attr( __( $text, $domain ) ); }
function esc_attr_e( $text, $domain = 'default' ) { echo esc_attr__( $text, $domain ); }

function current_time( $type ) {
	$ts = $GLOBALS['scp_test_now'];
	$dt = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( wp_timezone() );
	if ( 'timestamp' === $type ) return $ts;
	if ( 'Y-m-d' === $type ) return $dt->format( 'Y-m-d' );
	return $dt->format( 'Y-m-d H:i:s' );
}

function wp_date( $format, $timestamp ) {
	$dt = ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( wp_timezone() );
	return $dt->format( $format );
}

function get_option( $k, $default = false ) {
	return array_key_exists( $k, $GLOBALS['scp_test_options'] ) ? $GLOBALS['scp_test_options'][ $k ] : $default;
}
function update_option( $k, $v ) {
	$GLOBALS['scp_test_options'][ $k ] = $v;
	return true;
}
function delete_option( $k ) {
	unset( $GLOBALS['scp_test_options'][ $k ] );
	return true;
}
function get_transient( $k ) {
	if ( ! isset( $GLOBALS['scp_test_transients'][ $k ] ) ) return false;
	if ( $GLOBALS['scp_test_transients'][ $k ]['exp'] < $GLOBALS['scp_test_now'] ) {
		unset( $GLOBALS['scp_test_transients'][ $k ] );
		return false;
	}
	return $GLOBALS['scp_test_transients'][ $k ]['val'];
}
function set_transient( $k, $v, $ttl ) {
	$GLOBALS['scp_test_transients'][ $k ] = array( 'val' => $v, 'exp' => $GLOBALS['scp_test_now'] + $ttl );
	return true;
}

function add_action( $tag, $cb, $p = 10, $a = 1 ) { $GLOBALS['scp_test_actions'][ $tag ][] = $cb; }
function add_filter( $tag, $cb, $p = 10, $a = 1 ) { $GLOBALS['scp_test_filters'][ $tag ][] = $cb; }
function add_shortcode( $tag, $cb ) { $GLOBALS['scp_test_shortcodes'][ $tag ] = $cb; }
function register_activation_hook( $f, $cb ) {}
function register_deactivation_hook( $f, $cb ) {}
function wp_next_scheduled( $h ) { return isset( $GLOBALS['scp_test_cron'][ $h ] ) ? $GLOBALS['scp_test_cron'][ $h ] : false; }
function wp_schedule_event( $t, $rec, $h ) { $GLOBALS['scp_test_cron'][ $h ] = $t; }
function wp_clear_scheduled_hook( $h ) { unset( $GLOBALS['scp_test_cron'][ $h ] ); }
function wp_delete_post( $id, $force = false ) { unset( $GLOBALS['scp_test_coupons'][ $id ] ); return true; }
function wp_trash_post( $id ) { if ( isset( $GLOBALS['scp_test_coupons'][ $id ] ) ) { $GLOBALS['scp_test_coupons'][ $id ]['status'] = 'trash'; } return true; }

/**
 * In-memory SQLite-backed wpdb mock supporting dbDelta/prepare/insert/update/get_row/get_results/get_var.
 */
class SCP_Test_WPDB {
	public $prefix = 'wp_';
	public $insert_id = 0;
	public $pdo;

	public function __construct() {
		$this->pdo = new PDO( 'sqlite::memory:' );
		$this->pdo->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
	}

	public function get_charset_collate() { return ''; }

	public function esc_like( $text ) {
		return str_replace( array( '\\', '%', '_' ), array( '\\\\', '\\%', '\\_' ), $text );
	}

	public function prepare( $query, ...$args ) {
		if ( count( $args ) === 1 && is_array( $args[0] ) ) {
			$args = $args[0];
		}
		$i = 0;
		return preg_replace_callback(
			'/%[sdf]/',
			function ( $m ) use ( &$i, $args ) {
				$val = isset( $args[ $i ] ) ? $args[ $i ] : '';
				$i++;
				if ( '%d' === $m[0] ) return (string) (int) $val;
				if ( '%f' === $m[0] ) return (string) (float) $val;
				return $this->pdo->quote( (string) $val );
			},
			$query
		);
	}

	private function translate_sql( $sql ) {
		// Convert MySQL DDL/upsert/date functions to SQLite equivalents for unit testing.
		if ( stripos( $sql, 'CREATE TABLE' ) !== false ) {
			$sql = preg_replace( '/bigint\(\d+\)\s*unsigned/i', 'INTEGER', $sql );
			$sql = preg_replace( '/int\(\d+\)\s*unsigned/i', 'INTEGER', $sql );
			$sql = preg_replace( '/tinyint\(\d+\)/i', 'INTEGER', $sql );
			$sql = preg_replace( '/decimal\([^)]+\)/i', 'REAL', $sql );
			$sql = preg_replace( '/char\(\d+\)/i', 'TEXT', $sql );
			$sql = preg_replace( '/varchar\(\d+\)/i', 'TEXT', $sql );
			$sql = preg_replace( '/longtext/i', 'TEXT', $sql );
			$sql = preg_replace( '/\bdatetime\b/i', 'TEXT', $sql );
			$sql = preg_replace( '/\bdate\b/i', 'TEXT', $sql );
			$sql = preg_replace( '/NOT NULL AUTO_INCREMENT/i', 'PRIMARY KEY AUTOINCREMENT', $sql );
			$sql = preg_replace( '/,\s*PRIMARY KEY\s*\(id\)/i', '', $sql );
			$sql = preg_replace( '/,\s*UNIQUE KEY\s+\w+\s*\(([^)]+)\)/i', '', $sql );
			$sql = preg_replace( '/,\s*KEY\s+\w+\s*\([^)]+\)/i', '', $sql );
			$sql = str_replace( 'CREATE TABLE ', 'CREATE TABLE IF NOT EXISTS ', $sql );
		}
		$sql = preg_replace( "/DATE_FORMAT\(created_at,\s*'%Y-%m'\)/i", "strftime('%Y-%m', created_at)", $sql );
		if ( preg_match( '/INSERT INTO (\S+) \(event_date, popup_design, (\w+)\)\s+VALUES \(([^)]+)\)\s+ON DUPLICATE KEY UPDATE/is', $sql, $m ) ) {
			$tbl = $m[1];
			$col = $m[2];
			$vals = $m[3];
			$this->pdo->exec( "INSERT INTO {$tbl} (event_date, popup_design, {$col}) VALUES ({$vals}) ON CONFLICT(event_date, popup_design) DO UPDATE SET {$col} = {$col} + 1" );
			return null;
		}
		return $sql;
	}

	public function query( $sql ) {
		$translated = $this->translate_sql( $sql );
		if ( null === $translated ) return true;
		$res = $this->pdo->exec( $translated );
		if ( stripos( $sql, 'CREATE TABLE' ) !== false && strpos( $sql, 'scp_events' ) !== false ) {
			$this->pdo->exec( 'CREATE UNIQUE INDEX IF NOT EXISTS idx_scp_events_dd ON wp_scp_events (event_date, popup_design)' );
		}
		return $res;
	}

	public function insert( $table, $data, $formats = null ) {
		$cols = array_keys( $data );
		$placeholders = implode( ',', array_fill( 0, count( $cols ), '?' ) );
		$stmt = $this->pdo->prepare( "INSERT INTO {$table} (" . implode( ',', $cols ) . ") VALUES ({$placeholders})" );
		$ok = $stmt->execute( array_values( $data ) );
		$this->insert_id = (int) $this->pdo->lastInsertId();
		return $ok ? 1 : false;
	}

	public function update( $table, $data, $where, $f1 = null, $f2 = null ) {
		$sets = array();
		$vals = array();
		foreach ( $data as $k => $v ) {
			$sets[] = "{$k} = ?";
			$vals[] = $v;
		}
		$wheres = array();
		foreach ( $where as $k => $v ) {
			$wheres[] = "{$k} = ?";
			$vals[] = $v;
		}
		$stmt = $this->pdo->prepare( "UPDATE {$table} SET " . implode( ', ', $sets ) . " WHERE " . implode( ' AND ', $wheres ) );
		return $stmt->execute( $vals ) ? $stmt->rowCount() : false;
	}

	public function delete( $table, $where, $f = null ) {
		$wheres = array();
		$vals = array();
		foreach ( $where as $k => $v ) {
			$wheres[] = "{$k} = ?";
			$vals[] = $v;
		}
		$stmt = $this->pdo->prepare( "DELETE FROM {$table} WHERE " . implode( ' AND ', $wheres ) );
		return $stmt->execute( $vals ) ? $stmt->rowCount() : false;
	}

	public function get_row( $sql ) {
		$stmt = $this->pdo->query( $this->translate_sql( $sql ) );
		$row = $stmt->fetch( PDO::FETCH_OBJ );
		return $row ? $row : null;
	}

	public function get_results( $sql ) {
		$stmt = $this->pdo->query( $this->translate_sql( $sql ) );
		return $stmt->fetchAll( PDO::FETCH_OBJ );
	}

	public function get_var( $sql ) {
		$stmt = $this->pdo->query( $this->translate_sql( $sql ) );
		return $stmt->fetchColumn();
	}
}

$GLOBALS['wpdb'] = new SCP_Test_WPDB();

class WooCommerce {}

class WC_Coupon {
	private $id = 0;
	private $data = array(
		'code' => '', 'discount_type' => 'fixed_cart', 'amount' => 0,
		'description' => '', 'date_expires' => null, 'usage_limit' => 0,
		'usage_limit_per_user' => 0, 'individual_use' => false,
		'exclude_sale_items' => false, 'free_shipping' => false,
		'minimum_amount' => 0, 'product_ids' => array(), 'excluded_product_ids' => array(),
		'product_categories' => array(), 'excluded_product_categories' => array(),
		'email_restrictions' => array(), 'meta' => array(),
	);
	public function __construct( $id = 0 ) {
		if ( $id && isset( $GLOBALS['scp_test_coupons'][ $id ] ) ) {
			$this->id   = (int) $id;
			$this->data = $GLOBALS['scp_test_coupons'][ $id ];
		}
	}
	public function get_id() { return $this->id; }
	public function set_code( $v ) { $this->data['code'] = $v; }
	public function get_code() { return $this->data['code']; }
	public function set_discount_type( $v ) { $this->data['discount_type'] = $v; }
	public function get_discount_type() { return $this->data['discount_type']; }
	public function set_amount( $v ) { $this->data['amount'] = $v; }
	public function get_amount() { return $this->data['amount']; }
	public function set_description( $v ) { $this->data['description'] = $v; }
	public function set_date_expires( $v ) { $this->data['date_expires'] = $v; }
	public function get_date_expires() { return $this->data['date_expires']; }
	public function set_usage_limit( $v ) { $this->data['usage_limit'] = $v; }
	public function get_usage_limit() { return $this->data['usage_limit']; }
	public function set_usage_limit_per_user( $v ) { $this->data['usage_limit_per_user'] = $v; }
	public function get_usage_limit_per_user() { return $this->data['usage_limit_per_user']; }
	public function set_individual_use( $v ) { $this->data['individual_use'] = (bool) $v; }
	public function set_exclude_sale_items( $v ) { $this->data['exclude_sale_items'] = (bool) $v; }
	public function set_free_shipping( $v ) { $this->data['free_shipping'] = (bool) $v; }
	public function set_minimum_amount( $v ) { $this->data['minimum_amount'] = $v; }
	public function set_product_ids( $v ) { $this->data['product_ids'] = $v; }
	public function set_excluded_product_ids( $v ) { $this->data['excluded_product_ids'] = $v; }
	public function set_product_categories( $v ) { $this->data['product_categories'] = $v; }
	public function set_excluded_product_categories( $v ) { $this->data['excluded_product_categories'] = $v; }
	public function set_email_restrictions( $v ) { $this->data['email_restrictions'] = $v; }
	public function get_email_restrictions() { return $this->data['email_restrictions']; }
	public function update_meta_data( $k, $v ) { $this->data['meta'][ $k ] = $v; }
	public function get_meta( $k, $single = true ) { return isset( $this->data['meta'][ $k ] ) ? $this->data['meta'][ $k ] : ''; }
	public function save() {
		if ( ! $this->id ) {
			$this->id = ++$GLOBALS['scp_test_coupon_seq'];
		}
		$GLOBALS['scp_test_coupons'][ $this->id ] = $this->data;
		return $this->id;
	}
}

class WC_Order {
	private $id;
	private $codes;
	public function __construct( $id, $codes = array() ) {
		$this->id    = $id;
		$this->codes = $codes;
	}
	public function get_id() { return $this->id; }
	public function get_coupon_codes() { return $this->codes; }
}

function wc_get_coupon_id_by_code( $code ) {
	foreach ( $GLOBALS['scp_test_coupons'] as $id => $c ) {
		if ( strcasecmp( $c['code'], $code ) === 0 ) return $id;
	}
	return 0;
}

require_once ABSPATH . 'smart-coupon-popup.php';
require_once ABSPATH . 'includes/admin/class-scp-admin.php';
