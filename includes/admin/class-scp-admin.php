<?php
/**
 * WordPress admin menu, settings persistence, CSV export, and preview assets.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates the Persian RTL administration interface.
 */
class SCP_Admin {

	const MENU_SLUG = 'smart-coupon-popup-for-woocommerce';

	/**
	 * Register admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_scp_save_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_scp_export_csv', array( __CLASS__, 'handle_export_csv' ) );
		add_action( 'admin_post_scp_run_cleanup', array( __CLASS__, 'handle_manual_cleanup' ) );
		add_action( 'admin_post_scp_export_settings', array( __CLASS__, 'handle_export_settings' ) );
		add_action( 'admin_post_scp_import_settings', array( __CLASS__, 'handle_import_settings' ) );
		add_action( 'admin_post_scp_reset_settings', array( __CLASS__, 'handle_reset_settings' ) );
		add_action( 'admin_post_scp_reset_visitors', array( __CLASS__, 'handle_reset_visitors' ) );
		add_action( 'admin_post_scp_reset_appearance', array( __CLASS__, 'handle_reset_appearance' ) );
		add_action( 'admin_post_scp_save_custom_font', array( __CLASS__, 'handle_save_custom_font' ) );
		add_action( 'admin_post_scp_delete_custom_font', array( __CLASS__, 'handle_delete_custom_font' ) );
		add_filter( 'plugin_action_links_' . SCP_PLUGIN_BASENAME, array( __CLASS__, 'add_plugin_action_links' ) );
	}

	/**
	 * Add quick Settings link on the WordPress Plugins screen.
	 *
	 * @param array<int, string> $links Existing plugin action links.
	 * @return array<int, string>
	 */
	public static function add_plugin_action_links( $links ) {
		$settings_url = admin_url( 'admin.php?page=' . self::MENU_SLUG );
		$settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'smart-coupon-popup-for-woocommerce' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Return all nine navigation tabs.
	 *
	 * @return array<string, string>
	 */
	public static function get_tabs() {
		return array(
			'dashboard'  => __( 'Dashboard', 'smart-coupon-popup-for-woocommerce' ),
			'general'    => __( 'General', 'smart-coupon-popup-for-woocommerce' ),
			'design'     => __( 'Popup Design', 'smart-coupon-popup-for-woocommerce' ),
			'fonts'      => __( 'Fonts', 'smart-coupon-popup-for-woocommerce' ),
			'discount'   => __( 'Discount Setup', 'smart-coupon-popup-for-woocommerce' ),
			'coupon'     => __( 'Coupon Limits', 'smart-coupon-popup-for-woocommerce' ),
			'display'    => __( 'Display Rules', 'smart-coupon-popup-for-woocommerce' ),
			'claims'     => __( 'Customers & Claims', 'smart-coupon-popup-for-woocommerce' ),
			'statistics' => __( 'Statistics', 'smart-coupon-popup-for-woocommerce' ),
			'advanced'   => __( 'Advanced', 'smart-coupon-popup-for-woocommerce' ),
		);
	}

	/**
	 * Register plugin top-level menu in WordPress admin.
	 */
	public static function register_menu() {
		$capability = current_user_can( 'manage_woocommerce' ) ? 'manage_woocommerce' : 'manage_options';

		add_menu_page(
			__( 'Smart Coupon Popup', 'smart-coupon-popup-for-woocommerce' ),
			__( 'Coupon Popup', 'smart-coupon-popup-for-woocommerce' ),
			$capability,
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-tickets-alt',
			56
		);
	}

	/**
	 * Enqueue admin CSS/JS strictly on the plugin's own admin screen.
	 *
	 * @param string $hook_suffix Current admin hook.
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'scp-admin', SCP_PLUGIN_URL . 'assets/css/scp-admin.css', array(), SCP_VERSION );
		wp_enqueue_style( 'scp-frontend-preview', SCP_PLUGIN_URL . 'assets/css/scp-frontend.css', array(), SCP_VERSION );

		$settings       = SCP_Settings::get_all();
		$admin_font     = isset( $settings['fonts']['admin_font_family'] ) ? $settings['fonts']['admin_font_family'] : 'default';
		$admin_font_css = SCP_Fonts::build_admin_ui_css( $admin_font );
		$preview_fonts  = SCP_Fonts::build_admin_preview_css();
		wp_add_inline_style( 'scp-admin', $admin_font_css . "\n" . $preview_fonts );

		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'fonts' === $current_tab && function_exists( 'wp_enqueue_media' ) ) {
			wp_enqueue_media();
		}

		wp_enqueue_script( 'scp-frontend-preview', SCP_PLUGIN_URL . 'assets/js/scp-frontend.js', array(), SCP_VERSION, true );
		wp_enqueue_script( 'scp-admin', SCP_PLUGIN_URL . 'assets/js/scp-admin.js', array( 'scp-frontend-preview' ), SCP_VERSION, true );

		wp_localize_script(
			'scp-admin',
			'SCPAdminConfig',
			array(
				'ajaxUrl'     => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'       => wp_create_nonce( 'scp_admin_nonce' ),
				'fonts'       => SCP_Fonts::get_families(),
				'wheelSlices' => SCP_Discount_Engine::get_wheel_slices( $settings ),
				'isPersian'   => SCP_Claim_Manager::is_persian_locale(),
				'strings'     => array(
					'confirmRevoke'        => __( 'Are you sure you want to revoke this coupon code? Once revoked, it can no longer be redeemed in your store.', 'smart-coupon-popup-for-woocommerce' ),
					'confirmReset'         => __( 'Are you sure you want to reset all settings to their default values?', 'smart-coupon-popup-for-woocommerce' ),
					'confirmVisitorsReset' => __( 'Are you sure you want to clear all visitor display-cooldown records? This will not affect customer coupon claims.', 'smart-coupon-popup-for-woocommerce' ),
					'confirmAppearanceReset' => __( 'Reset popup appearance (colors, font, and dimensions) to defaults? Saved text content will be preserved.', 'smart-coupon-popup-for-woocommerce' ),
					'confirmDeleteFont'    => __( 'Delete this custom font? Any active selector using it will fall back to the default font.', 'smart-coupon-popup-for-woocommerce' ),
					'mediaTitle'           => __( 'Select or upload font file', 'smart-coupon-popup-for-woocommerce' ),
					'mediaButton'          => __( 'Use this font file', 'smart-coupon-popup-for-woocommerce' ),
					'shortcodeCopied'      => __( 'Shortcode copied', 'smart-coupon-popup-for-woocommerce' ),
					'revoking'             => __( 'Revoking...', 'smart-coupon-popup-for-woocommerce' ),
					'revokeLabel'          => __( 'Revoke', 'smart-coupon-popup-for-woocommerce' ),
					'revokeError'          => __( 'Error revoking coupon.', 'smart-coupon-popup-for-woocommerce' ),
					'revoked'              => __( 'Revoked', 'smart-coupon-popup-for-woocommerce' ),
					'previewError'         => __( 'Failed to load preview. Please try again.', 'smart-coupon-popup-for-woocommerce' ),
					'previewLoading'       => __( 'Preparing live preview...', 'smart-coupon-popup-for-woocommerce' ),
					'previewPrefix'        => __( 'Preview:', 'smart-coupon-popup-for-woocommerce' ),
					'copied'               => __( 'Copied', 'smart-coupon-popup-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Render main admin shell and current tab view.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'smart-coupon-popup-for-woocommerce' ) );
		}

		$tabs        = self::get_tabs();
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! array_key_exists( $current_tab, $tabs ) ) {
			$current_tab = 'dashboard';
		}

		$settings  = SCP_Settings::get_all();
		$notice    = isset( $_GET['scp_notice'] ) ? sanitize_key( wp_unslash( $_GET['scp_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$err_msg   = isset( $_GET['scp_error'] ) ? sanitize_text_field( wp_unslash( $_GET['scp_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$dir       = is_rtl() ? 'rtl' : 'ltr';
		$lang_attr = function_exists( 'get_bloginfo' ) ? get_bloginfo( 'language' ) : ( SCP_Claim_Manager::is_persian_locale() ? 'fa-IR' : 'en-US' );
		?>
		<div class="wrap scp-admin-wrap" dir="<?php echo esc_attr( $dir ); ?>" lang="<?php echo esc_attr( $lang_attr ); ?>">
			<header class="scp-admin-header">
				<div class="scp-admin-header__title-group">
					<h1><?php esc_html_e( 'Smart Coupon Popup for WooCommerce', 'smart-coupon-popup-for-woocommerce' ); ?></h1>
					<p><?php esc_html_e( 'Manage interactive popups, percentage coupon generation, and guest customer claims', 'smart-coupon-popup-for-woocommerce' ); ?></p>
				</div>
				<div class="scp-admin-header__status">
					<span class="scp-status-pill <?php echo ! empty( $settings['general']['enabled'] ) ? 'is-active' : 'is-paused'; ?>">
						<span class="scp-status-dot" aria-hidden="true"></span>
						<?php echo ! empty( $settings['general']['enabled'] ) ? esc_html__( 'Campaign Active', 'smart-coupon-popup-for-woocommerce' ) : esc_html__( 'Campaign Paused', 'smart-coupon-popup-for-woocommerce' ); ?>
					</span>
				</div>
			</header>

			<?php if ( 'saved' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status"><?php esc_html_e( 'Settings saved successfully.', 'smart-coupon-popup-for-woocommerce' ); ?></div>
			<?php elseif ( 'cleaned' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status"><?php esc_html_e( 'Scheduled cleanup completed successfully.', 'smart-coupon-popup-for-woocommerce' ); ?></div>
			<?php elseif ( 'imported' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status"><?php esc_html_e( 'Settings imported and applied successfully.', 'smart-coupon-popup-for-woocommerce' ); ?></div>
			<?php elseif ( 'reset' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status"><?php esc_html_e( 'All settings have been reset to defaults.', 'smart-coupon-popup-for-woocommerce' ); ?></div>
			<?php elseif ( 'visitors_reset' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status"><?php esc_html_e( 'Visitor display-cooldown records have been reset successfully.', 'smart-coupon-popup-for-woocommerce' ); ?></div>
			<?php elseif ( 'appearance_reset' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status"><?php esc_html_e( 'Popup appearance reset to defaults (text content preserved).', 'smart-coupon-popup-for-woocommerce' ); ?></div>
			<?php elseif ( 'font_saved' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status"><?php esc_html_e( 'Custom font saved successfully.', 'smart-coupon-popup-for-woocommerce' ); ?></div>
			<?php elseif ( 'font_deleted' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status"><?php esc_html_e( 'Custom font deleted successfully.', 'smart-coupon-popup-for-woocommerce' ); ?></div>
			<?php elseif ( '' !== $err_msg ) : ?>
				<div class="scp-alert scp-alert--error" role="alert"><?php echo esc_html( $err_msg ); ?></div>
			<?php endif; ?>

			<nav class="scp-admin-nav" aria-label="<?php echo esc_attr__( 'Plugin management sections', 'smart-coupon-popup-for-woocommerce' ); ?>">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<?php
					$url = add_query_arg(
						array(
							'page' => self::MENU_SLUG,
							'tab'  => $slug,
						),
						admin_url( 'admin.php' )
					);
					?>
					<a
						href="<?php echo esc_url( $url ); ?>"
						class="scp-admin-nav__link <?php echo $current_tab === $slug ? 'is-current' : ''; ?>"
						<?php echo $current_tab === $slug ? 'aria-current="page"' : ''; ?>
					>
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<main class="scp-admin-main">
				<?php
				$view_map = array(
					'dashboard'  => 'dashboard.php',
					'general'    => 'general.php',
					'design'     => 'design.php',
					'fonts'      => 'fonts.php',
					'discount'   => 'discount.php',
					'coupon'     => 'coupon.php',
					'display'    => 'display-rules.php',
					'claims'     => 'claims.php',
					'statistics' => 'statistics.php',
					'advanced'   => 'advanced.php',
				);
				$view_file = SCP_PLUGIN_DIR . 'includes/admin/views/' . $view_map[ $current_tab ];
				if ( file_exists( $view_file ) ) {
					include $view_file;
				}
				?>
			</main>
		</div>
		<?php
	}

	/**
	 * Handle saving settings for any configuration section.
	 */
	public static function handle_save_settings() {
		if ( ! SCP_Ajax_Rest::can_manage_plugin() ) {
			wp_die( esc_html__( 'You do not have permission to save settings.', 'smart-coupon-popup-for-woocommerce' ) );
		}
		check_admin_referer( 'scp_save_settings_nonce' );

		$section = isset( $_POST['scp_section'] ) ? sanitize_key( wp_unslash( $_POST['scp_section'] ) ) : 'general';
		$raw     = isset( $_POST['scp'] ) && is_array( $_POST['scp'] ) ? $_POST['scp'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$result = SCP_Settings::sanitize_section( $section, $raw );

		$redirect_args = array(
			'page' => self::MENU_SLUG,
			'tab'  => $section,
		);

		if ( ! empty( $result['errors'] ) ) {
			$redirect_args['scp_error'] = implode( ' ', $result['errors'] );
		} else {
			$redirect_args['scp_notice'] = 'saved';
		}

		wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Neutralize potential CSV formula injection for spreadsheet applications.
	 *
	 * @param mixed $value Cell value.
	 * @return string
	 */
	private static function escape_csv_cell( $value ) {
		$str = (string) $value;
		if ( '' !== $str && in_array( $str[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $str;
		}
		return $str;
	}

	/**
	 * Format an array of cell values as an RFC-4180 CSV line with formula-injection protection.
	 *
	 * @param array<int, mixed> $fields Row values.
	 * @return string
	 */
	private static function format_csv_row( $fields ) {
		$cells = array();
		foreach ( $fields as $value ) {
			$cell = self::escape_csv_cell( $value );
			$cell = str_replace( '"', '""', $cell );
			if ( false !== strpbrk( $cell, ",\"\r\n" ) ) {
				$cell = '"' . $cell . '"';
			}
			$cells[] = $cell;
		}
		return implode( ',', $cells ) . "\r\n";
	}

	/**
	 * Export filtered claims list to UTF-8 CSV with BOM for Excel compatibility.
	 */
	public static function handle_export_csv() {
		if ( ! SCP_Ajax_Rest::can_manage_plugin() ) {
			wp_die( esc_html__( 'Unauthorized access.', 'smart-coupon-popup-for-woocommerce' ) );
		}
		check_admin_referer( 'scp_export_csv_nonce' );

		$args = array(
			'search'    => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
			'status'    => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '',
			'design'    => isset( $_GET['design'] ) ? sanitize_key( wp_unslash( $_GET['design'] ) ) : '',
			'date_from' => isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '',
			'date_to'   => isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '',
			'per_page'  => 500,
			'page'      => 1,
		);

		$result  = SCP_Database::query_claims( $args );
		$designs = SCP_Settings::get_designs();

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="scp-claims-' . gmdate( 'Y-m-d' ) . '.csv"' );

		// UTF-8 BOM so Excel opens non-ASCII headers cleanly.
		echo "\xEF\xBB\xBF";
		echo self::format_csv_row( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			array(
				__( 'ID', 'smart-coupon-popup-for-woocommerce' ),
				__( 'Customer Email', 'smart-coupon-popup-for-woocommerce' ),
				__( 'Phone', 'smart-coupon-popup-for-woocommerce' ),
				__( 'Coupon Code', 'smart-coupon-popup-for-woocommerce' ),
				__( 'Discount %', 'smart-coupon-popup-for-woocommerce' ),
				__( 'Popup Design', 'smart-coupon-popup-for-woocommerce' ),
				__( 'Status', 'smart-coupon-popup-for-woocommerce' ),
				__( 'Used', 'smart-coupon-popup-for-woocommerce' ),
				__( 'Order ID', 'smart-coupon-popup-for-woocommerce' ),
				__( 'Created At', 'smart-coupon-popup-for-woocommerce' ),
				__( 'Expires At', 'smart-coupon-popup-for-woocommerce' ),
			)
		);

		foreach ( $result['items'] as $row ) {
			$design_name = isset( $designs[ $row->popup_design ]['name'] ) ? $designs[ $row->popup_design ]['name'] : $row->popup_design;
			echo self::format_csv_row( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				array(
					$row->id,
					$row->email,
					$row->phone,
					$row->coupon_code,
					$row->discount_percent . '%',
					$design_name,
					self::translate_status( $row->status ),
					(int) $row->is_used === 1 ? __( 'Yes', 'smart-coupon-popup-for-woocommerce' ) : __( 'No', 'smart-coupon-popup-for-woocommerce' ),
					$row->order_id ? $row->order_id : '',
					$row->created_at,
					(string) $row->expires_at,
				)
			);
		}
		exit;
	}

	/**
	 * Trigger manual cleanup from Advanced tab.
	 */
	public static function handle_manual_cleanup() {
		if ( ! SCP_Ajax_Rest::can_manage_plugin() ) {
			wp_die( esc_html__( 'Unauthorized access.', 'smart-coupon-popup-for-woocommerce' ) );
		}
		check_admin_referer( 'scp_manual_cleanup_nonce' );

		SCP_Cron::run_maintenance();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::MENU_SLUG,
					'tab'        => 'advanced',
					'scp_notice' => 'cleaned',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Export plugin settings JSON.
	 */
	public static function handle_export_settings() {
		if ( ! SCP_Ajax_Rest::can_manage_plugin() ) {
			wp_die( esc_html__( 'Unauthorized access.', 'smart-coupon-popup-for-woocommerce' ) );
		}
		check_admin_referer( 'scp_export_settings_nonce' );

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="scp-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( SCP_Settings::get_all(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/**
	 * Import plugin settings JSON safely.
	 */
	public static function handle_import_settings() {
		if ( ! SCP_Ajax_Rest::can_manage_plugin() ) {
			wp_die( esc_html__( 'Unauthorized access.', 'smart-coupon-popup-for-woocommerce' ) );
		}
		check_admin_referer( 'scp_import_settings_nonce' );

		$raw_json = isset( $_POST['scp_import_json'] ) ? wp_unslash( $_POST['scp_import_json'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$decoded  = json_decode( $raw_json, true );

		if ( ! is_array( $decoded ) || empty( $decoded ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'      => self::MENU_SLUG,
						'tab'       => 'advanced',
						'scp_error' => __( 'The imported JSON text is invalid.', 'smart-coupon-popup-for-woocommerce' ),
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		foreach ( array( 'general', 'design', 'fonts', 'discount', 'coupon', 'display', 'advanced' ) as $sec ) {
			if ( isset( $decoded[ $sec ] ) && is_array( $decoded[ $sec ] ) ) {
				SCP_Settings::sanitize_section( $sec, $decoded[ $sec ] );
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::MENU_SLUG,
					'tab'        => 'advanced',
					'scp_notice' => 'imported',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Reset settings to factory Persian defaults.
	 */
	public static function handle_reset_settings() {
		if ( ! SCP_Ajax_Rest::can_manage_plugin() ) {
			wp_die( esc_html__( 'Unauthorized access.', 'smart-coupon-popup-for-woocommerce' ) );
		}
		check_admin_referer( 'scp_reset_settings_nonce' );

		update_option( SCP_Settings::OPTION_KEY, SCP_Settings::get_defaults() );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::MENU_SLUG,
					'tab'        => 'advanced',
					'scp_notice' => 'reset',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Reset visitor display cooldown records without deleting claims or coupons.
	 */
	public static function handle_reset_visitors() {
		if ( ! SCP_Ajax_Rest::can_manage_plugin() ) {
			wp_die( esc_html__( 'Unauthorized access.', 'smart-coupon-popup-for-woocommerce' ) );
		}
		check_admin_referer( 'scp_reset_visitors_nonce' );

		SCP_Visitor_Tracker::reset_all_display_records();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::MENU_SLUG,
					'tab'        => 'display',
					'scp_notice' => 'visitors_reset',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Restore default popup appearance while keeping content and other settings intact.
	 */
	public static function handle_reset_appearance() {
		if ( ! SCP_Ajax_Rest::can_manage_plugin() ) {
			wp_die( esc_html__( 'Unauthorized access.', 'smart-coupon-popup-for-woocommerce' ) );
		}
		check_admin_referer( 'scp_reset_appearance_nonce' );

		$all      = SCP_Settings::get_all();
		$defaults = SCP_Settings::get_defaults();

		$all['design']['theme_mode']          = $defaults['design']['theme_mode'];
		$all['design']['accent_color']        = $defaults['design']['accent_color'];
		$all['design']['font_family']         = $defaults['design']['font_family'];
		$all['design']['font_body_weight']    = $defaults['design']['font_body_weight'];
		$all['design']['font_heading_weight'] = $defaults['design']['font_heading_weight'];
		$all['design']['appearance']          = SCP_Settings::get_default_appearance();

		update_option( SCP_Settings::OPTION_KEY, $all );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::MENU_SLUG,
					'tab'        => 'design',
					'scp_notice' => 'appearance_reset',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Handle saving a new or edited custom font family.
	 */
	public static function handle_save_custom_font() {
		if ( ! SCP_Ajax_Rest::can_manage_plugin() ) {
			wp_die( esc_html__( 'Unauthorized access.', 'smart-coupon-popup-for-woocommerce' ) );
		}
		check_admin_referer( 'scp_save_custom_font_nonce' );

		$raw    = isset( $_POST['scp_font'] ) && is_array( $_POST['scp_font'] ) ? $_POST['scp_font'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$result = SCP_Settings::save_custom_font( $raw );

		$redirect_args = array(
			'page' => self::MENU_SLUG,
			'tab'  => 'fonts',
		);

		if ( is_wp_error( $result ) ) {
			$redirect_args['scp_error'] = $result->get_error_message();
		} else {
			$redirect_args['scp_notice'] = 'font_saved';
		}

		wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Handle deleting a custom font family.
	 */
	public static function handle_delete_custom_font() {
		if ( ! SCP_Ajax_Rest::can_manage_plugin() ) {
			wp_die( esc_html__( 'Unauthorized access.', 'smart-coupon-popup-for-woocommerce' ) );
		}
		check_admin_referer( 'scp_delete_custom_font_nonce' );

		$font_id = isset( $_POST['font_id'] ) ? sanitize_key( wp_unslash( $_POST['font_id'] ) ) : '';
		SCP_Settings::delete_custom_font( $font_id );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::MENU_SLUG,
					'tab'        => 'fonts',
					'scp_notice' => 'font_deleted',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Translate internal claim status slug to localized label.
	 *
	 * @param string $status Status slug.
	 * @return string
	 */
	public static function translate_status( $status ) {
		$map = array(
			'active'  => __( 'Active', 'smart-coupon-popup-for-woocommerce' ),
			'used'    => __( 'Used', 'smart-coupon-popup-for-woocommerce' ),
			'expired' => __( 'Expired', 'smart-coupon-popup-for-woocommerce' ),
			'revoked' => __( 'Revoked', 'smart-coupon-popup-for-woocommerce' ),
		);
		return isset( $map[ $status ] ) ? $map[ $status ] : $status;
	}
}
