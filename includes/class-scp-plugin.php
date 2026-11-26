<?php
/**
 * Main plugin coordinator class.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bootstraps all plugin modules and checks WooCommerce availability.
 */
final class SCP_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var SCP_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Retrieve singleton instance.
	 *
	 * @return SCP_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize modules safely.
	 */
	public function init() {
		SCP_Database::maybe_upgrade();
		SCP_Settings::ensure_defaults();

		SCP_Cron::init();
		SCP_Privacy::init();
		SCP_Ajax_Rest::init();

		if ( is_admin() && class_exists( 'SCP_Admin' ) ) {
			SCP_Admin::init();
		}

		// Graceful handling when WooCommerce is inactive or unavailable.
		if ( ! class_exists( 'WooCommerce' ) ) {
			if ( is_admin() ) {
				add_action( 'admin_notices', array( $this, 'render_woocommerce_missing_notice' ) );
			}
			return;
		}

		SCP_Discount_Engine::init();
		SCP_Claim_Manager::init();
		SCP_Display_Rules::init();
	}

	/**
	 * Show Persian admin notice when WooCommerce is not active.
	 */
	public function render_woocommerce_missing_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>';
		echo esc_html( 'افزونه «پاپ‌آپ تخفیف هوشمند ووکامرس» برای صدور خودکار کدهای تخفیف نیازمند فعال بودن ووکامرس است. لطفاً ابتدا ووکامرس را فعال کنید.' );
		echo '</p></div>';
	}
}
