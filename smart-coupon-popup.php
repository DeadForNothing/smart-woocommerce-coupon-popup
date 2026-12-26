<?php
/**
 * Plugin Name: Smart Coupon Popup for WooCommerce
 * Plugin URI: https://github.com/DeadForNothing/smart-woocommerce-coupon-popup
 * Description: Interactive WooCommerce discount popup plugin that generates real random percentage coupons with 8 game-style designs, light/dark modes, custom font manager, smart cooldowns, and full RTL/LTR & i18n support.
 * Version: 1.3.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: AliReza Jafari
 * Author URI: https://github.com/DeadForNothing
 * Text Domain: smart-coupon-popup-for-woocommerce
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

define( 'SCP_VERSION', '1.3.0' );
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
 * Load plugin text domain on init (WordPress 6.7+ compliant).
 */
function scp_load_textdomain() {
	load_plugin_textdomain( 'smart-coupon-popup-for-woocommerce', false, dirname( SCP_PLUGIN_BASENAME ) . '/languages' );
}
add_action( 'init', 'scp_load_textdomain', 0 );

/**
 * Plugin activation callback.
 */
function scp_activate_plugin() {
	scp_load_textdomain();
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
