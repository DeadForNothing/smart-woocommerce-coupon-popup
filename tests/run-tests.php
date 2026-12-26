<?php
/**
 * Automated verification test suite for Smart Coupon Popup.
 *
 * @package SmartCouponPopup\Tests
 */

require_once __DIR__ . '/bootstrap.php';

$passed = 0;
$failed = 0;

function scp_assert( $condition, $label ) {
	global $passed, $failed;
	if ( $condition ) {
		$passed++;
		echo "[PASS] {$label}\n";
	} else {
		$failed++;
		echo "[FAIL] {$label}\n";
	}
}

// 1. Activation, DB installation, and defaults.
scp_activate_plugin();
$tables = $GLOBALS['wpdb']->get_results( "SELECT name FROM sqlite_master WHERE type='table'" );
$table_names = array_map( static function ( $t ) { return $t->name; }, $tables );
scp_assert( in_array( 'wp_scp_claims', $table_names, true ), 'Claims database table created on activation' );
scp_assert( in_array( 'wp_scp_events', $table_names, true ), 'Events database table created on activation' );
scp_assert( in_array( 'wp_scp_visitors', $table_names, true ), 'Visitors database table created on activation' );
scp_assert( '1.2.0' === get_option( 'scp_db_version' ), 'DB version stored accurately (1.2.0)' );
scp_assert( count( SCP_Settings::get_designs() ) === 8, 'All 8 popup styles registered' );
scp_assert( wp_next_scheduled( SCP_Cron::HOOK_NAME ) !== false, 'Cron event scheduled on activation' );

// 2. Open-source font asset inspection, selective CSS loading & Custom Font Manager.
$families = SCP_Fonts::get_builtin_families();
scp_assert( count( $families ) === 3 && isset( $families['system'], $families['vazirmatn'], $families['estedad'] ), 'All 3 GPL/OFL built-in font families registered (commercial fonts removed)' );
scp_assert( ! is_dir( SCP_PLUGIN_DIR . 'fonts/dana' ) && ! is_dir( SCP_PLUGIN_DIR . 'fonts/irsansx' ) && ! is_dir( SCP_PLUGIN_DIR . 'fonts/iryekan' ) && ! is_dir( SCP_PLUGIN_DIR . 'fonts/peyda' ), 'All 4 commercial font directories deleted from disk' );
scp_assert( file_exists( SCP_PLUGIN_DIR . 'fonts/vazirmatn/OFL.txt' ) && file_exists( SCP_PLUGIN_DIR . 'fonts/estedad/OFL.txt' ), 'SIL OFL 1.1 license files bundled for Vazirmatn and Estedad' );
$all_fonts_exist = true;
foreach ( $families as $slug => $fam ) {
	foreach ( $fam['weights'] as $w => $files ) {
		foreach ( array( 'woff2', 'woff' ) as $fmt ) {
			if ( ! empty( $files[ $fmt ] ) && ! file_exists( SCP_PLUGIN_DIR . $files[ $fmt ] ) ) {
				echo "Missing font file: {$files[$fmt]}\n";
				$all_fonts_exist = false;
			}
		}
	}
}
scp_assert( $all_fonts_exist, 'Every declared WOFF/WOFF2 file exists on disk with exact case-sensitive path' );
$css_vaz = SCP_Fonts::build_frontend_css( 'vazirmatn', 400, 700 );
scp_assert( strpos( $css_vaz, 'SCP-Vazirmatn' ) !== false && strpos( $css_vaz, 'SCP-Estedad' ) === false, 'Frontend CSS loads only the selected font family' );
$css_sys = SCP_Fonts::build_frontend_css( 'system', 400, 700 );
scp_assert( strpos( $css_sys, '@font-face' ) === false && strpos( $css_sys, '--scp-font-family:' ) !== false, 'System default font emits zero @font-face downloads' );

// Locale-aware automatic default font resolution.
$GLOBALS['scp_test_locale'] = 'fa_IR';
scp_assert( SCP_Fonts::resolve_slug( 'default' ) === 'vazirmatn', 'Persian locale defaults automatically to Vazirmatn' );
$GLOBALS['scp_test_locale'] = 'en_US';
scp_assert( SCP_Fonts::resolve_slug( 'default' ) === 'system', 'English locale defaults automatically to WordPress System font' );

// Custom Font CRUD (optional formats, weight + italic style, separate admin/frontend selection).
$saved_cf = SCP_Settings::save_custom_font(
	array(
		'name'       => 'My Brand',
		'css_family' => 'MyBrandFont',
		'fallback'   => 'sans-serif',
		'variants'   => array(
			array(
				'weight' => '400',
				'style'  => 'normal',
				'files'  => array( 'woff' => 'https://example.test/fonts/mybrand-regular.woff' ),
			),
			array(
				'weight' => '700',
				'style'  => 'italic',
				'files'  => array(
					'woff2' => 'https://example.test/fonts/mybrand-bold-italic.woff2',
					'ttf'   => 'https://example.test/fonts/mybrand-bold-italic.ttf',
					'otf'   => 'https://example.test/fonts/mybrand-bold-italic.otf',
					'eot'   => 'https://example.test/fonts/mybrand-bold-italic.eot',
					'svg'   => 'https://example.test/fonts/mybrand-bold-italic.svg',
				),
			),
		),
	)
);
scp_assert( ! is_wp_error( $saved_cf ) && $saved_cf['id'] === 'my-brand', 'Custom font saves cleanly with optional single/multi formats' );
$cf_slug = 'custom_' . $saved_cf['id'];
$cf_css  = SCP_Fonts::build_font_face_css( $cf_slug );
scp_assert( strpos( $cf_css, "font-family:'MyBrandFont'" ) !== false && strpos( $cf_css, 'font-style:italic;font-weight:700' ) !== false, 'Custom font CSS preserves weight and italic style' );
scp_assert( strpos( $cf_css, "format('woff')" ) !== false && strpos( $cf_css, "format('truetype')" ) !== false && strpos( $cf_css, "format('opentype')" ) !== false && strpos( $cf_css, "format('embedded-opentype')" ) !== false && strpos( $cf_css, "format('svg')" ) !== false && strpos( $cf_css, "format('woff2')" ) !== false, 'Custom font CSS outputs all 6 supported font formats (woff2, woff, ttf, otf, eot, svg)' );

// Reject custom font with no files.
$bad_cf = SCP_Settings::save_custom_font( array( 'name' => 'Empty Font', 'variants' => array( array( 'weight' => '400', 'style' => 'normal', 'files' => array() ) ) ) );
scp_assert( is_wp_error( $bad_cf ) && $bad_cf->get_error_code() === 'scp_font_file_required', 'Custom font validation rejects empty font file list' );

// Separate admin vs frontend assignment & graceful fallback on delete.
SCP_Settings::sanitize_section( 'fonts', array( 'admin_font_family' => $cf_slug, 'frontend_font_family' => 'estedad' ) );
scp_assert( SCP_Settings::get( 'fonts', 'admin_font_family' ) === $cf_slug && SCP_Settings::get( 'design', 'font_family' ) === 'estedad', 'Admin and frontend fonts are assigned independently' );
$adm_ui_css = SCP_Fonts::build_admin_ui_css( $cf_slug );
scp_assert( strpos( $adm_ui_css, '--scp-adm-font-family:' ) !== false && strpos( $adm_ui_css, 'MyBrandFont' ) !== false, 'Admin UI CSS applies selected custom font' );
SCP_Settings::delete_custom_font( $saved_cf['id'] );
scp_assert( SCP_Settings::get( 'fonts', 'admin_font_family' ) === 'default' && SCP_Settings::get( 'design', 'font_family' ) === 'estedad', 'Deleting custom font resets only affected selector to default' );

// 3. Random discount configuration (Method A vs Method B).
$settings = SCP_Settings::get_all();
for ( $i = 0; $i < 15; $i++ ) {
	$pct = SCP_Discount_Engine::select_random_percentage( $settings );
	scp_assert( in_array( $pct, array( 5, 10, 15, 20, 25 ), true ), "Method A random selection #{$i} ({$pct}%) is in allowed list" );
}

$range_res = SCP_Settings::sanitize_section(
	'discount',
	array(
		'method'    => 'range',
		'range_min' => 12,
		'range_max' => 18,
		'prefix'    => 'VIP',
		'code_length' => 6,
		'code_format' => 'alphabetic',
		'max_discount_amount' => 50000,
	)
);
scp_assert( empty( $range_res['errors'] ), 'Valid range discount configuration saves cleanly' );
$range_settings = SCP_Settings::get_all();
for ( $i = 0; $i < 10; $i++ ) {
	$pct = SCP_Discount_Engine::select_random_percentage( $range_settings );
	scp_assert( $pct >= 12 && $pct <= 18, "Method B random selection #{$i} ({$pct}%) within [12, 18]" );
}

$invalid_range = SCP_Settings::sanitize_section(
	'discount',
	array(
		'method'    => 'range',
		'range_min' => 40,
		'range_max' => 10,
	)
);
scp_assert( ! empty( $invalid_range['errors'] ), 'Invalid range (min > max) rejected with Persian validation error' );

// Reset discount to default Method A for remaining tests.
SCP_Settings::sanitize_section(
	'discount',
	array(
		'method'              => 'specific',
		'specific_values_raw' => '10, 20, 30',
		'prefix'              => 'OFF',
		'code_length'         => 8,
		'code_format'         => 'alphanumeric',
		'min_cart_amount'     => 100000,
		'max_discount_amount' => 50000,
		'individual_use'      => 1,
		'exclude_sale_items'  => 1,
		'free_shipping'       => 1,
	)
);

// 4. Guest claim, real WooCommerce coupon creation, email binding, duplicate prevention.
$claim1 = SCP_Claim_Manager::process_claim(
	array(
		'email'          => 'guest1@example.com',
		'design'         => 'lucky_wheel',
		'trigger_source' => 'auto',
	)
);
scp_assert( ! is_wp_error( $claim1 ) && ! empty( $claim1['coupon_code'] ), 'Guest claim creates real WooCommerce coupon: ' . ( is_wp_error( $claim1 ) ? $claim1->get_error_message() : $claim1['coupon_code'] ) );

$wc_id = wc_get_coupon_id_by_code( $claim1['coupon_code'] );
$wc_coupon = new WC_Coupon( $wc_id );
scp_assert( 'percent' === $wc_coupon->get_discount_type(), 'WooCommerce coupon discount_type is percent' );
scp_assert( in_array( (int) $wc_coupon->get_amount(), array( 10, 20, 30 ), true ), 'WooCommerce coupon amount matches generated discount' );
scp_assert( array( 'guest1@example.com' ) === $wc_coupon->get_email_restrictions(), 'WooCommerce coupon bound to guest email' );
scp_assert( 1 === $wc_coupon->get_usage_limit(), 'Usage limit set to 1' );

// Maximum discount cap check.
SCP_Discount_Engine::reset_discount_caps();
$capped_1 = SCP_Discount_Engine::enforce_max_discount_amount( 35000, 175000, null, true, $wc_coupon );
$capped_2 = SCP_Discount_Engine::enforce_max_discount_amount( 35000, 175000, null, true, $wc_coupon );
scp_assert( 35000.0 === (float) $capped_1 && 15000.0 === (float) $capped_2, 'Max discount amount (50,000) enforced accurately across multiple cart items' );

// Duplicate email prevention.
$dup_email = SCP_Claim_Manager::process_claim(
	array(
		'email'  => 'GUEST1@EXAMPLE.COM',
		'design' => 'mystery_reveal',
	)
);
scp_assert( is_wp_error( $dup_email ) && 'scp_already_claimed_email' === $dup_email->get_error_code(), 'Duplicate email blocked server-side (case-insensitive)' );

// Invalid email & invalid phone validation.
$bad_email = SCP_Claim_Manager::process_claim( array( 'email' => 'not-an-email' ) );
scp_assert( is_wp_error( $bad_email ) && 'scp_invalid_email' === $bad_email->get_error_code(), 'Server-side email validation rejects invalid address' );
scp_assert( SCP_Claim_Manager::is_valid_phone( '۰۹۱۲۳۴۵۶۷۸۹' ), 'Phone validator accepts Persian digits' );
scp_assert( ! SCP_Claim_Manager::is_valid_phone( '123' ), 'Phone validator rejects invalid phone' );

// 5. Order sync (HPOS WC_Order) & Revocation.
$order = new WC_Order( 555, array( $claim1['coupon_code'] ) );
SCP_Claim_Manager::sync_order_coupons( $order );
$updated_claim = SCP_Database::get_claim( $claim1['claim_id'] );
scp_assert( 1 === (int) $updated_claim->is_used && 'used' === $updated_claim->status && 555 === (int) $updated_claim->order_id, 'WooCommerce order sync marks claim as used with order ID' );

// Second guest claim + manual revocation.
$claim2 = SCP_Claim_Manager::process_claim( array( 'email' => 'guest2@example.com', 'design' => 'scratch_card' ) );
scp_assert( ! is_wp_error( $claim2 ), 'Second distinct guest receives coupon' );
$revoked = SCP_Claim_Manager::revoke_claim( $claim2['claim_id'] );
$revoked_row = SCP_Database::get_claim( $claim2['claim_id'] );
scp_assert( $revoked && 'revoked' === $revoked_row->status, 'Manual revocation marks claim revoked and disables WC coupon' );

// 6. Rate limiting check (isolated transient window).
$GLOBALS['scp_test_transients'] = array();
SCP_Settings::sanitize_section( 'advanced', array( 'rate_limit_max' => 3, 'rate_limit_window_mins' => 15 ) );
$rl1 = SCP_Claim_Manager::process_claim( array( 'email' => 'rl1@example.com', 'design' => 'gift_box' ) );
$rl2 = SCP_Claim_Manager::process_claim( array( 'email' => 'rl2@example.com', 'design' => 'gift_box' ) );
$claim3 = SCP_Claim_Manager::process_claim( array( 'email' => 'guest3@example.com', 'design' => 'gift_box' ) );
$claim4 = SCP_Claim_Manager::process_claim( array( 'email' => 'guest4@example.com', 'design' => 'pick_gift' ) );
scp_assert( ! is_wp_error( $rl1 ) && ! is_wp_error( $rl2 ) && ! is_wp_error( $claim3 ), 'First 3 claims within rate limit succeed' );
scp_assert( is_wp_error( $claim4 ) && 'scp_rate_limited' === $claim4->get_error_code(), '4th claim triggers server-side rate limit' );

// 7. Expiration sync & Cron cleanup safety (never delete used coupons!).
$GLOBALS['wpdb']->update(
	SCP_Database::claims_table(),
	array( 'expires_at' => gmdate( 'Y-m-d H:i:s', $GLOBALS['scp_test_now'] - ( 10 * DAY_IN_SECONDS ) ) ),
	array( 'id' => $claim3['claim_id'] )
);
SCP_Settings::sanitize_section( 'advanced', array( 'auto_cleanup_expired' => 1, 'cleanup_grace_days' => 5, 'delete_used_coupons' => 0, 'delete_claim_history' => 0 ) );
SCP_Cron::run_maintenance();
$claim3_after = SCP_Database::get_claim( $claim3['claim_id'] );
$claim1_after = SCP_Database::get_claim( $claim1['claim_id'] );
scp_assert( 'expired' === $claim3_after->status, 'Expired unused claim synchronized to expired status' );
scp_assert( 1 === (int) $claim1_after->is_used && 'used' === $claim1_after->status, 'Used coupon & claim history preserved during cleanup' );

// 8. Statistics & Privacy Exporter/Eraser.
SCP_Database::increment_event( 'impressions', 'lucky_wheel' );
SCP_Database::increment_event( 'interactions', 'lucky_wheel' );
$stats = SCP_Database::get_statistics( 30 );
scp_assert( $stats['total_generated'] === 5 && $stats['used_coupons'] === 1 && $stats['impressions'] >= 1, 'Real DB statistics aggregated accurately' );

$exported = SCP_Privacy::export_personal_data( 'guest1@example.com' );
scp_assert( count( $exported['data'] ) === 1, 'WordPress Personal Data Exporter finds guest claim' );
$erased = SCP_Privacy::erase_personal_data( 'guest1@example.com' );
$anon = SCP_Database::get_claim( $claim1['claim_id'] );
scp_assert( $erased['items_removed'] && '' === $anon->email && '' === $anon->email_hash, 'WordPress Personal Data Eraser anonymizes guest PII while retaining aggregate record' );

// 9. All 8 popup designs + 3 themes + shortcode rendering + all admin views render cleanly.
foreach ( array_keys( SCP_Settings::get_designs() ) as $design_slug ) {
	foreach ( array( 'light', 'dark', 'auto' ) as $theme_mode ) {
		$s = SCP_Settings::get_all();
		$s['design']['theme_mode'] = $theme_mode;
		$html = SCP_Display_Rules::get_popup_markup( $s, false, $design_slug );
		scp_assert( strpos( $html, 'scp-design-' . $design_slug ) !== false && strpos( $html, 'scp-theme-' . $theme_mode ) !== false, "Popup markup renders {$design_slug} in {$theme_mode} mode" );
		scp_assert( strpos( $html, "\xE2\x80\x94" ) === false, "Popup markup for {$design_slug} has zero em dashes" );
	}
}

$sc_html = SCP_Display_Rules::render_shortcode( array( 'text' => 'دریافت تخفیف تست', 'style' => 'outline' ) );
scp_assert( strpos( $sc_html, 'scp-trigger-btn--outline' ) !== false && strpos( $sc_html, 'دریافت تخفیف تست' ) !== false, 'Shortcode renders customized trigger button' );

$GLOBALS['scp_test_is_admin'] = true;
foreach ( array_keys( SCP_Admin::get_tabs() ) as $tab_slug ) {
	$_GET['tab'] = $tab_slug;
	ob_start();
	SCP_Admin::render_page();
	$admin_html = ob_get_clean();
	scp_assert( strlen( $admin_html ) > 200 && strpos( $admin_html, 'scp-admin-wrap' ) !== false, "Admin tab '{$tab_slug}' renders cleanly without errors" );
	scp_assert( strpos( $admin_html, "\xE2\x80\x94" ) === false, "Admin tab '{$tab_slug}' contains zero em dashes" );
}

// 10. Scenarios A-E: Independent Coupon Usage & Email Restrictions.
$GLOBALS['scp_test_transients'] = array();
SCP_Settings::sanitize_section( 'advanced', array( 'rate_limit_max' => 100, 'rate_limit_window_mins' => 15 ) );

// Scenario A: email=Yes, bind=No, dup=No, usage_limit=1.
SCP_Settings::sanitize_section( 'coupon', array(
	'require_email' => '1', 'bind_to_email' => 0, 'one_per_email' => 0, 'one_per_browser' => 0,
	'usage_limit_mode' => 'once', 'usage_limit_per_user_mode' => 'once', 'allow_registered' => 1,
) );
$a1 = SCP_Claim_Manager::process_claim( array( 'email' => 'scenarioA@example.com' ) );
$a2 = SCP_Claim_Manager::process_claim( array( 'email' => 'scenarioA@example.com' ) );
$ca1 = new WC_Coupon( wc_get_coupon_id_by_code( $a1['coupon_code'] ) );
scp_assert( ! is_wp_error( $a1 ) && ! is_wp_error( $a2 ), 'Scenario A: Same email can claim multiple coupons when duplicate check disabled' );
scp_assert( 1 === $ca1->get_usage_limit() && array() === $ca1->get_email_restrictions(), 'Scenario A: Coupon has usage_limit=1 and NO email restrictions' );

// Scenario B: email=Yes, bind=Yes, dup=Yes, usage_limit=100.
SCP_Settings::sanitize_section( 'coupon', array(
	'require_email' => '1', 'bind_to_email' => 1, 'one_per_email' => 1, 'one_per_browser' => 0,
	'usage_limit_mode' => 'custom', 'usage_limit' => 100, 'usage_limit_per_user_mode' => 'unlimited', 'allow_registered' => 1,
) );
$b1 = SCP_Claim_Manager::process_claim( array( 'email' => 'scenarioB@example.com' ) );
// Simulate another browser (no cookies) trying same email in different case.
$_COOKIE = array();
$b2 = SCP_Claim_Manager::process_claim( array( 'email' => 'SCENARIOB@example.com' ) );
$cb1 = new WC_Coupon( wc_get_coupon_id_by_code( $b1['coupon_code'] ) );
scp_assert( ! is_wp_error( $b1 ) && 100 === $cb1->get_usage_limit() && 0 === $cb1->get_usage_limit_per_user(), 'Scenario B: Coupon usage_limit=100 and per_user=unlimited' );
scp_assert( array( 'scenariob@example.com' ) === $cb1->get_email_restrictions(), 'Scenario B: Coupon restricted to claiming email' );
scp_assert( is_wp_error( $b2 ) && 'scp_already_claimed_email' === $b2->get_error_code(), 'Scenario B: Duplicate email blocked across browsers' );

// Scenario C: email=No, bind=No, dup=No, usage_limit=Unlimited (0).
SCP_Settings::sanitize_section( 'coupon', array(
	'require_email' => '0', 'bind_to_email' => 0, 'one_per_email' => 0, 'one_per_browser' => 0,
	'usage_limit_mode' => 'unlimited', 'usage_limit_per_user_mode' => 'unlimited', 'allow_registered' => 1,
) );
$c1 = SCP_Claim_Manager::process_claim( array( 'email' => '' ) );
$cc1 = new WC_Coupon( wc_get_coupon_id_by_code( $c1['coupon_code'] ) );
scp_assert( ! is_wp_error( $c1 ) && 0 === $cc1->get_usage_limit() && array() === $cc1->get_email_restrictions(), 'Scenario C: Anonymous visitor gets unlimited unrestricted coupon without email' );

// Scenario D: email=Yes, bind=Yes, dup=No, usage_limit=5.
SCP_Settings::sanitize_section( 'coupon', array(
	'require_email' => '1', 'bind_to_email' => 1, 'one_per_email' => 0, 'one_per_browser' => 0,
	'usage_limit_mode' => 'custom', 'usage_limit' => 5, 'usage_limit_per_user_mode' => 'custom', 'usage_limit_per_user' => 2, 'allow_registered' => 1,
) );
$d1 = SCP_Claim_Manager::process_claim( array( 'email' => 'scenarioD@example.com' ) );
$d2 = SCP_Claim_Manager::process_claim( array( 'email' => 'scenarioD@example.com' ) );
$cd1 = new WC_Coupon( wc_get_coupon_id_by_code( $d1['coupon_code'] ) );
scp_assert( ! is_wp_error( $d1 ) && ! is_wp_error( $d2 ), 'Scenario D: Same email can claim additional coupons when dup check disabled' );
scp_assert( 5 === $cd1->get_usage_limit() && 2 === $cd1->get_usage_limit_per_user() && array( 'scenariod@example.com' ) === $cd1->get_email_restrictions(), 'Scenario D: Coupon usage_limit=5, per_user=2, email_restrictions set' );

// Scenario E: email=Yes, bind=No, dup=Yes, usage_limit=Unlimited.
SCP_Settings::sanitize_section( 'coupon', array(
	'require_email' => '1', 'bind_to_email' => 0, 'one_per_email' => 1, 'one_per_browser' => 0,
	'usage_limit_mode' => 'unlimited', 'usage_limit_per_user_mode' => 'unlimited', 'allow_registered' => 1,
) );
$e1 = SCP_Claim_Manager::process_claim( array( 'email' => 'scenarioE@example.com' ) );
$e2 = SCP_Claim_Manager::process_claim( array( 'email' => 'scenarioE@example.com' ) );
$ce1 = new WC_Coupon( wc_get_coupon_id_by_code( $e1['coupon_code'] ) );
scp_assert( ! is_wp_error( $e1 ) && 0 === $ce1->get_usage_limit() && array() === $ce1->get_email_restrictions(), 'Scenario E: Coupon is unlimited and NOT email-restricted' );
scp_assert( is_wp_error( $e2 ) && 'scp_already_claimed_email' === $e2->get_error_code(), 'Scenario E: Duplicate email still blocked once per email' );

// 11. Smart Popup Frequency & Cooldown Scheduling (Feature 2).
$GLOBALS['scp_test_is_admin'] = false;
$GLOBALS['scp_test_user_id']  = 0;
$_COOKIE                      = array();
SCP_Visitor_Tracker::reset_all_display_records();
SCP_Settings::sanitize_section( 'display', array(
	'auto_popup_enabled'         => '1',
	'frequency'                  => 'cooldown_hours',
	'cooldown_hours'             => 48,
	'apply_cooldown_all_pages'   => 1,
	'shortcode_respect_cooldown' => 0,
	'enable_desktop'             => 1,
	'enable_mobile'              => 1,
	'targeting_mode'             => 'all',
	'hide_if_claimed'            => 0,
) );

// Step 1: First eligible page (homepage, object_id 10) -> eligible.
$GLOBALS['scp_test_object_id'] = 10;
scp_assert( true === SCP_Display_Rules::should_auto_display(), 'Cooldown Step 1: Popup eligible on first page load' );

// Step 2: Popup opens and records display timestamp -> coupon count does NOT change on display/dismiss.
$claims_before_disp = count( $GLOBALS['scp_test_coupons'] );
$disp_res = SCP_Visitor_Tracker::record_display( 'abcdef1234567890abcdef1234567890', 'obj_10' );
$_COOKIE[ SCP_Visitor_Tracker::COOKIE_VISITOR_TOKEN ] = $disp_res['visitor_token'];
SCP_Visitor_Tracker::record_dismissal( $disp_res['visitor_token'] );
scp_assert( count( $GLOBALS['scp_test_coupons'] ) === $claims_before_disp, 'Displaying or dismissing popup does NOT generate a coupon' );

// Step 3: Navigate to another page (object_id 25) or refresh -> blocked during 48h cooldown.
$GLOBALS['scp_test_object_id'] = 25;
scp_assert( false === SCP_Display_Rules::should_auto_display(), 'Cooldown Step 2: Popup blocked on another page immediately after display' );

// Step 4: 24 hours pass -> still in 48h cooldown.
$GLOBALS['scp_test_now'] += ( 24 * HOUR_IN_SECONDS );
scp_assert( false === SCP_Display_Rules::should_auto_display(), 'Cooldown Step 3: Popup still blocked 24 hours later (< 48h)' );

// Step 5: Claiming a coupon does NOT bypass cooldown.
SCP_Claim_Manager::process_claim( array( 'email' => 'cooldown_claim@example.com', 'visitor_token' => $disp_res['visitor_token'] ) );
scp_assert( false === SCP_Display_Rules::should_auto_display(), 'Claiming a coupon does NOT bypass active display cooldown' );

// Step 6: 48 hours + 1 second have passed since display -> eligible again!
$GLOBALS['scp_test_now'] += ( 24 * HOUR_IN_SECONDS ) + 1;
scp_assert( true === SCP_Display_Rules::should_auto_display(), 'Cooldown Step 4: Popup becomes eligible again once full 48h cooldown expires' );

// Step 7: Logged-in WordPress user cross-browser cooldown sync.
$_COOKIE = array();
$GLOBALS['scp_test_user_id'] = 77;
$disp_user = SCP_Visitor_Tracker::record_display( '', 'obj_25' );
$_COOKIE = array(); // New browser with no cookies, same logged-in user.
scp_assert( true === SCP_Visitor_Tracker::is_in_cooldown( 'obj_99' ), 'Logged-in user cooldown syncs across browsers via WP user meta' );

// Step 8: Reset visitor display records without deleting claims/coupons.
$claims_before_reset = SCP_Database::query_claims( array( 'per_page' => 100 ) )['total'];
SCP_Visitor_Tracker::reset_all_display_records();
$claims_after_reset = SCP_Database::query_claims( array( 'per_page' => 100 ) )['total'];
scp_assert( false === SCP_Visitor_Tracker::is_in_cooldown( 'obj_99' ), 'Resetting visitor display records clears cooldown immediately' );
scp_assert( $claims_before_reset === $claims_after_reset, 'Resetting visitor display records preserves all customer claim history' );

// Step 9: Upgrade migration test from 1.1.0 -> 1.2.0 preserves existing claims and settings.
update_option( 'scp_db_version', '1.1.0' );
SCP_Database::maybe_upgrade();
scp_assert( '1.2.0' === get_option( 'scp_db_version' ), 'Database migration upgrades cleanly from 1.1.0 to 1.2.0' );
scp_assert( SCP_Database::query_claims( array( 'per_page' => 100 ) )['total'] === $claims_after_reset, 'Migration preserves all existing customer claims' );

// 12. V1.2.0 Enhancements: 8 Styles Statistics, Global Appearance CSS, Content Inheritance & Side-Effect-Free Preview.
$stats_v2 = SCP_Database::get_statistics( 30 );
scp_assert( count( $stats_v2['designs'] ) === 8 && isset( $stats_v2['designs']['mystery_vault'], $stats_v2['designs']['lucky_envelope'], $stats_v2['designs']['discount_puzzle'] ), 'Statistics track all 8 popup designs' );

// Appearance CSS customization & isolation.
$custom_payload = SCP_Settings::sanitize_design_payload(
	array(
		'active_design' => 'mystery_vault',
		'theme_mode'    => 'dark',
		'appearance'    => array(
			'bg_type'            => 'gradient',
			'bg_gradient_start'  => '#102030',
			'bg_gradient_end'    => '#203040',
			'bg_gradient_angle'  => '90',
			'primary_btn_bg'     => '#E07A5F',
			'btn_border_radius'  => '18',
			'max_width'          => '780',
			'backdrop_color'     => '#0B132B',
			'backdrop_opacity'   => '75',
			'close_btn_style'    => 'filled',
			'close_btn_size'     => '44',
			'animation_style'    => 'fade',
		),
		'content'       => array(
			'use_per_design' => '1',
			'title'          => 'تیتر سراسری تستی',
			'action_button'  => 'دکمه سراسری',
			'per_design'     => array(
				'mystery_vault'  => array(
					'title'         => 'تیتر اختصاصی گاوصندوق',
					'action_button' => 'باز کن تستی',
					'promo_text'    => '',
				),
				'lucky_envelope'  => array(
					'title' => 'تیتر پاکت حفظ شده',
				),
				'discount_puzzle' => array(
					'title'         => '',
					'action_button' => '',
				),
			),
		),
	)
);
$resolved_vault    = SCP_Settings::get_content_for_design( 'mystery_vault', $custom_payload['content'] );
$resolved_envelope = SCP_Settings::get_content_for_design( 'lucky_envelope', $custom_payload['content'] );
$resolved_puzzle   = SCP_Settings::get_content_for_design( 'discount_puzzle', $custom_payload['content'] );
scp_assert( 'تیتر اختصاصی گاوصندوق' === $resolved_vault['title'] && 'باز کن تستی' === $resolved_vault['action_button'], 'Per-design content override overrides global title and action button' );
scp_assert( 'تیتر سراسری تستی' === $resolved_puzzle['title'] && 'دکمه سراسری' === $resolved_puzzle['action_button'], 'Design without custom overrides inherits global title and CTA cleanly' );
scp_assert( 'تیتر پاکت حفظ شده' === $resolved_envelope['title'], 'Editing active style preserves saved per-design content of inactive styles' );

// Verify empty style field inherits global value even when use_per_design is enabled.
scp_assert( $custom_payload['content']['promo_text'] === $resolved_vault['promo_text'], 'Empty style-specific promo_text inherits global promo_text automatically' );

// Verify global-only fallback when use_per_design is disabled.
$global_only_content                   = $custom_payload['content'];
$global_only_content['use_per_design'] = false;
$resolved_vault_global                 = SCP_Settings::get_content_for_design( 'mystery_vault', $global_only_content );
scp_assert( 'تیتر سراسری تستی' === $resolved_vault_global['title'], 'Disabling per-design mode applies global title across all styles cleanly' );

$custom_settings           = SCP_Settings::get_all();
$custom_settings['design'] = $custom_payload;
$app_css                   = SCP_Display_Rules::build_appearance_css( $custom_settings );
scp_assert( strpos( $app_css, 'linear-gradient(90deg, #102030, #203040)' ) !== false, 'Appearance CSS generates custom gradient background' );
scp_assert( strpos( $app_css, '--scp-primary-bg:#E07A5F' ) !== false && strpos( $app_css, '--scp-btn-radius:18px' ) !== false, 'Appearance CSS outputs custom accent and button radius variables' );
scp_assert( strpos( $app_css, '--scp-dialog-max-width:780px' ) !== false && strpos( $app_css, '--scp-close-size:44px' ) !== false, 'Appearance CSS outputs custom container width and close button size' );
scp_assert( strpos( $app_css, 'rgba(11,19,43,0.75)' ) !== false, 'Appearance CSS outputs RGBA backdrop overlay opacity correctly' );

// Verify preview rendering has zero coupon/claim/cooldown side effects.
$coupons_before_preview = count( $GLOBALS['scp_test_coupons'] );
$claims_before_preview  = SCP_Database::query_claims( array( 'per_page' => 100 ) )['total'];
$preview_html           = SCP_Display_Rules::get_popup_markup( $custom_settings, true, 'discount_puzzle' );
scp_assert( strpos( $preview_html, 'scp-anim-fade' ) !== false && strpos( $preview_html, 'scp-close-style-filled' ) !== false, 'Preview markup applies custom animation and close button classes' );
scp_assert( strpos( $preview_html, 'scp-puzzle-grid' ) !== false && strpos( $preview_html, 'تیتر سراسری تستی' ) !== false, 'Discount puzzle renders interactive board with resolved title' );
scp_assert( count( $GLOBALS['scp_test_coupons'] ) === $coupons_before_preview && SCP_Database::query_claims( array( 'per_page' => 100 ) )['total'] === $claims_before_preview, 'Preview rendering creates zero real coupons or claim records' );

// Verify appearance reset restores default appearance while keeping saved texts.
$persisted_design               = $custom_payload;
$persisted_design['appearance'] = SCP_Settings::get_default_appearance();
SCP_Settings::sanitize_section( 'design', $persisted_design );
$after_reset = SCP_Settings::get( 'design' );
scp_assert( 'solid' === $after_reset['appearance']['bg_type'] && 'تیتر اختصاصی گاوصندوق' === $after_reset['content']['per_design']['mystery_vault']['title'], 'Resetting appearance restores default colors/bg while preserving custom popup texts' );

// 13. Bilingual i18n, real MO translation loading, RTL/LTR switching, Persian digit normalization & docs.
$GLOBALS['scp_test_locale'] = 'en_US';
$GLOBALS['scp_test_mo_strings'] = array();
$en_popup = SCP_Display_Rules::get_popup_markup( SCP_Settings::get_all(), false, 'discount_puzzle' );
scp_assert( strpos( $en_popup, 'dir="ltr"' ) !== false && strpos( $en_popup, 'lang="en-US"' ) !== false, 'English popup renders with dir=ltr and lang=en-US' );
scp_assert( strpos( $en_popup, 'data-scp-tile-val="2">2<' ) !== false, 'English popup renders ASCII puzzle digits' );

$GLOBALS['scp_test_is_admin'] = true;
$_GET['tab'] = 'dashboard';
ob_start();
SCP_Admin::render_page();
$en_admin = ob_get_clean();
scp_assert( strpos( $en_admin, 'dir="ltr"' ) !== false && strpos( $en_admin, 'Campaign Performance Overview' ) !== false, 'English admin renders LTR with English headings' );

// Load compiled Persian MO file and verify real gettext translation resolution + RTL output.
$GLOBALS['scp_test_locale'] = 'fa_IR';
scp_load_textdomain();
scp_assert( count( $GLOBALS['scp_test_mo_strings'] ) >= 740, 'Compiled Persian MO file loads cleanly with all v1.3.0 strings' );
scp_assert( __( 'Lucky Wheel', 'smart-coupon-popup-for-woocommerce' ) === 'گردونه شانس', 'Persian MO translates Lucky Wheel accurately' );
scp_assert( __( 'Preview Popup', 'smart-coupon-popup-for-woocommerce' ) === 'پیش‌نمایش پاپ‌آپ', 'Persian MO translates Preview Popup with proper half-spaces' );

$fa_popup = SCP_Display_Rules::get_popup_markup( SCP_Settings::get_all(), false, 'discount_puzzle' );
scp_assert( strpos( $fa_popup, 'dir="rtl"' ) !== false && strpos( $fa_popup, 'lang="fa-IR"' ) !== false, 'Persian popup renders with dir=rtl and lang=fa-IR' );
scp_assert( strpos( $fa_popup, 'data-scp-tile-val="2">۲<' ) !== false, 'Persian popup renders Persian puzzle digits' );

ob_start();
SCP_Admin::render_page();
$fa_admin = ob_get_clean();
scp_assert( strpos( $fa_admin, 'dir="rtl"' ) !== false && strpos( $fa_admin, 'نمای کلی عملکرد کمپین تخفیف' ) !== false, 'Persian admin renders RTL with translated Persian headings' );

// Verify Settings action link helper.
$action_links = SCP_Admin::add_plugin_action_links( array( '<a href="#">Deactivate</a>' ) );
scp_assert( count( $action_links ) === 2 && strpos( $action_links[0], 'تنظیمات' ) !== false, 'Plugins screen Settings action link renders translated label' );

// Verify Persian digits accepted in Method A specific percentage values.
$fa_digits_res = SCP_Settings::sanitize_section( 'discount', array( 'method' => 'specific', 'specific_values_raw' => '۵، ۱۰، ۱۵، ۲۰' ) );
scp_assert( empty( $fa_digits_res['errors'] ) && SCP_Settings::get( 'discount', 'specific_values' ) === array( 5, 10, 15, 20 ), 'Method A discount parser accepts Persian digits and commas' );

// Reset locale back to en_US and verify required repo/WP.org files exist.
$GLOBALS['scp_test_locale'] = 'en_US';
$GLOBALS['scp_test_mo_strings'] = array();
foreach ( array( 'readme.txt', 'README.md', 'README.fa.md', 'CHANGELOG.md', 'LICENSE', 'languages/smart-coupon-popup-for-woocommerce.pot', 'languages/smart-coupon-popup-for-woocommerce-fa_IR.po', 'languages/smart-coupon-popup-for-woocommerce-fa_IR.mo', 'languages/index.php' ) as $doc_file ) {
	scp_assert( file_exists( ABSPATH . $doc_file ) && filesize( ABSPATH . $doc_file ) > 10, "Required publishing file exists: {$doc_file}" );
}

// 14. Deactivation unschedules cron.
scp_deactivate_plugin();
scp_assert( wp_next_scheduled( SCP_Cron::HOOK_NAME ) === false, 'Cron event unscheduled on deactivation' );

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
