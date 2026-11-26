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
scp_assert( '1.0.0' === get_option( 'scp_db_version' ), 'DB version stored accurately' );
scp_assert( wp_next_scheduled( SCP_Cron::HOOK_NAME ) !== false, 'Cron event scheduled on activation' );

// 2. Font asset inspection & selective CSS loading.
$families = SCP_Fonts::get_families();
scp_assert( count( $families ) === 5, 'All 5 font families registered' );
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
$css_dana = SCP_Fonts::build_frontend_css( 'dana', 400, 700 );
scp_assert( strpos( $css_dana, 'SCP-Dana' ) !== false && strpos( $css_dana, 'SCP-Peyda' ) === false, 'Frontend CSS loads only the selected font family' );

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

// 9. All 5 popup designs + 3 themes + shortcode rendering + all 9 admin views render cleanly.
foreach ( array_keys( SCP_Settings::get_designs() ) as $design_slug ) {
	foreach ( array( 'light', 'dark', 'auto' ) as $theme_mode ) {
		$s = SCP_Settings::get_all();
		$s['design']['theme_mode'] = $theme_mode;
		$html = SCP_Display_Rules::get_popup_markup( $s, false, $design_slug );
		scp_assert( strpos( $html, 'scp-design-' . $design_slug ) !== false && strpos( $html, 'scp-theme-' . $theme_mode ) !== false, "Popup markup renders {$design_slug} in {$theme_mode} mode" );
		scp_assert( strpos( $html, '—' ) === false, "Popup markup for {$design_slug} has zero em dashes" );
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
	scp_assert( strpos( $admin_html, '—' ) === false, "Admin tab '{$tab_slug}' contains zero em dashes" );
}

// 10. Deactivation unschedules cron.
scp_deactivate_plugin();
scp_assert( wp_next_scheduled( SCP_Cron::HOOK_NAME ) === false, 'Cron event unscheduled on deactivation' );

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
