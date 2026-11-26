<?php
/**
 * Plugin Name: پاپ‌آپ تخفیف هوشمند ووکامرس
 * Plugin URI: https://example.com/smart-coupon-popup
 * Description: افزونه حرفه‌ای تولید کد تخفیف درصدی تصادفی ووکامرس با هشت طراحی پاپ‌آپ تعاملی، پشتیبانی کامل از حالت روشن/تاریک، فونت‌های فارسی محلی، پیشگیری از تکرار و داشبورد کامل فارسی.
 * Version: 1.2.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Smart Coupon Team
 * Text Domain: smart-coupon-popup
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 * WC requires at least: 7.0
 * WC tested up to: 9.6
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SCP_VERSION', '1.2.0' );
define( 'SCP_DB_VERSION', '1.2.0' );
define( 'SCP_PLUGIN_FILE', __FILE__ );
define( 'SCP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SCP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SCP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once SCP_PLUGIN_DIR . 'includes/class-scp-database.php';
require_once SCP_PLUGIN_DIR . 'includes/class-scp-settings.php';
require_once SCP_PLUGIN_DIR . 'includes/class-scp-fonts.php';
require_once SCP_PLUGIN_DIR . 'includes/class-scp-discount-engine.php';
require_once SCP_PLUGIN_DIR . 'includes/class-scp-visitor-tracker.php';
require_once SCP_PLUGIN_DIR . 'includes/class-scp-claim-manager.php';
require_once SCP_PLUGIN_DIR . 'includes/class-scp-display-rules.php';
require_once SCP_PLUGIN_DIR . 'includes/class-scp-ajax-rest.php';
require_once SCP_PLUGIN_DIR . 'includes/class-scp-cron.php';
require_once SCP_PLUGIN_DIR . 'includes/class-scp-privacy.php';
require_once SCP_PLUGIN_DIR . 'includes/class-scp-plugin.php';

if ( is_admin() ) {
	require_once SCP_PLUGIN_DIR . 'includes/admin/class-scp-admin.php';
}

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Plugin activation callback.
 */
function scp_activate_plugin() {
	SCP_Database::install();
	SCP_Settings::ensure_defaults();
	SCP_Cron::schedule();
}
register_activation_hook( __FILE__, 'scp_activate_plugin' );

/**
 * Plugin deactivation callback.
 */
function scp_deactivate_plugin() {
	SCP_Cron::unschedule();
}
register_deactivation_hook( __FILE__, 'scp_deactivate_plugin' );

/**
 * Initialize plugin after plugins are loaded.
 */
function scp_init_plugin() {
	SCP_Plugin::instance()->init();
}
add_action( 'plugins_loaded', 'scp_init_plugin', 20 );
