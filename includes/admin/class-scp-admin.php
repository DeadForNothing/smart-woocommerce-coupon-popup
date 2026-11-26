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

	const MENU_SLUG = 'smart-coupon-popup';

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
	}

	/**
	 * Return all nine navigation tabs in Persian.
	 *
	 * @return array<string, string>
	 */
	public static function get_tabs() {
		return array(
			'dashboard'  => 'پیشخوان',
			'general'    => 'تنظیمات عمومی',
			'design'     => 'طراحی پاپ‌آپ',
			'discount'   => 'پیکربندی تخفیف',
			'coupon'     => 'تنظیمات کوپن',
			'display'    => 'قوانین نمایش',
			'claims'     => 'مشتریان و درخواست‌ها',
			'statistics' => 'آمار و گزارش‌ها',
			'advanced'   => 'تنظیمات پیشرفته',
		);
	}

	/**
	 * Register plugin top-level menu in WordPress admin.
	 */
	public static function register_menu() {
		$capability = current_user_can( 'manage_woocommerce' ) ? 'manage_woocommerce' : 'manage_options';

		add_menu_page(
			'پاپ‌آپ تخفیف هوشمند',
			'پاپ‌آپ تخفیف',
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

		$admin_font_css = SCP_Fonts::build_font_face_css( 'irsansx', array( 400, 500, 700 ) );
		$preview_fonts  = SCP_Fonts::build_admin_preview_css();
		wp_add_inline_style( 'scp-admin', $admin_font_css . "\n" . $preview_fonts );

		wp_enqueue_script( 'scp-frontend-preview', SCP_PLUGIN_URL . 'assets/js/scp-frontend.js', array(), SCP_VERSION, true );
		wp_enqueue_script( 'scp-admin', SCP_PLUGIN_URL . 'assets/js/scp-admin.js', array( 'scp-frontend-preview' ), SCP_VERSION, true );

		$settings = SCP_Settings::get_all();
		wp_localize_script(
			'scp-admin',
			'SCPAdminConfig',
			array(
				'ajaxUrl'    => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'      => wp_create_nonce( 'scp_admin_nonce' ),
				'fonts'      => SCP_Fonts::get_families(),
				'wheelSlices'=> SCP_Discount_Engine::get_wheel_slices( $settings ),
				'strings'    => array(
					'confirmRevoke'  => 'آیا از لغو این کد تخفیف اطمینان دارید؟ پس از لغو، امکان استفاده از این کد در فروشگاه وجود نخواهد داشت.',
					'confirmReset'   => 'آیا مطمئن هستید که می‌خواهید تمام تنظیمات را به حالت پیش‌فرض بازگردانید؟',
					'shortcodeCopied'=> 'کد کوتاه کپی شد',
					'revoking'       => 'در حال لغو...',
					'revoked'        => 'لغو شده',
					'previewError'   => 'بارگذاری پیش‌نمایش ناموفق بود. لطفاً دوباره تلاش کنید.',
				),
			)
		);
	}

	/**
	 * Render main admin shell and current tab view.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( 'شما دسترسی لازم برای مشاهده این صفحه را ندارید.' ) );
		}

		$tabs        = self::get_tabs();
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! array_key_exists( $current_tab, $tabs ) ) {
			$current_tab = 'dashboard';
		}

		$settings = SCP_Settings::get_all();
		$notice   = isset( $_GET['scp_notice'] ) ? sanitize_key( wp_unslash( $_GET['scp_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$err_msg  = isset( $_GET['scp_error'] ) ? sanitize_text_field( wp_unslash( $_GET['scp_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap scp-admin-wrap" dir="rtl" lang="fa">
			<header class="scp-admin-header">
				<div class="scp-admin-header__title-group">
					<h1>پاپ‌آپ تخفیف هوشمند ووکامرس</h1>
					<p>مدیریت پاپ‌آپ‌های تعاملی، تولید کد تخفیف درصدی و پیگیری مشتریان مهمان</p>
				</div>
				<div class="scp-admin-header__status">
					<span class="scp-status-pill <?php echo ! empty( $settings['general']['enabled'] ) ? 'is-active' : 'is-paused'; ?>">
						<span class="scp-status-dot" aria-hidden="true"></span>
						<?php echo ! empty( $settings['general']['enabled'] ) ? 'کمپین فعال است' : 'کمپین متوقف است'; ?>
					</span>
				</div>
			</header>

			<?php if ( 'saved' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status">تنظیمات با موفقیت ذخیره شد.</div>
			<?php elseif ( 'cleaned' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status">پاکسازی دوره‌ای با موفقیت اجرا شد.</div>
			<?php elseif ( 'imported' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status">تنظیمات با موفقیت درون‌ریزی و اعمال شد.</div>
			<?php elseif ( 'reset' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status">تمامی تنظیمات به مقادیر پیش‌فرض بازگردانی شد.</div>
			<?php elseif ( 'visitors_reset' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status">سوابق زمان انتظار نمایش بازدیدکنندگان با موفقیت بازنشانی شد.</div>
			<?php elseif ( 'appearance_reset' === $notice ) : ?>
				<div class="scp-alert scp-alert--success" role="status">تنظیمات ظاهری و استایل پاپ‌آپ با موفقیت به حالت پیش‌فرض بازگردانی شد (متن‌ها حفظ شدند).</div>
			<?php elseif ( '' !== $err_msg ) : ?>
				<div class="scp-alert scp-alert--error" role="alert"><?php echo esc_html( $err_msg ); ?></div>
			<?php endif; ?>

			<nav class="scp-admin-nav" aria-label="بخش‌های مدیریت افزونه">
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
			wp_die( esc_html( 'شما مجوز ذخیره تنظیمات را ندارید.' ) );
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
	 * Export filtered claims list to UTF-8 CSV with BOM for Persian Excel compatibility.
	 */
	public static function handle_export_csv() {
		if ( ! SCP_Ajax_Rest::can_manage_plugin() ) {
			wp_die( esc_html( 'دسترسی غیرمجاز.' ) );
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

		$output = fopen( 'php://output', 'w' );
		// UTF-8 BOM so Excel opens Persian headers cleanly.
		fwrite( $output, "\xEF\xBB\xBF" );
		fputcsv( $output, array( 'شناسه', 'ایمیل مشتری', 'موبایل', 'کد تخفیف', 'درصد تخفیف', 'طراحی پاپ‌آپ', 'وضعیت', 'استفاده‌شده', 'شماره سفارش', 'تاریخ ایجاد', 'تاریخ انقضا' ) );

		foreach ( $result['items'] as $row ) {
			$design_name = isset( $designs[ $row->popup_design ]['name'] ) ? $designs[ $row->popup_design ]['name'] : $row->popup_design;
			fputcsv(
				$output,
				array(
					$row->id,
					$row->email,
					$row->phone,
					$row->coupon_code,
					$row->discount_percent . '%',
					$design_name,
					self::translate_status( $row->status ),
					(int) $row->is_used === 1 ? 'بله' : 'خیر',
					$row->order_id ? $row->order_id : '',
					$row->created_at,
					(string) $row->expires_at,
				)
			);
		}

		fclose( $output );
		exit;
	}

	/**
	 * Trigger manual cleanup from Advanced tab.
	 */
	public static function handle_manual_cleanup() {
		if ( ! SCP_Ajax_Rest::can_manage_plugin() ) {
			wp_die( esc_html( 'دسترسی غیرمجاز.' ) );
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
			wp_die( esc_html( 'دسترسی غیرمجاز.' ) );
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
			wp_die( esc_html( 'دسترسی غیرمجاز.' ) );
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
						'scp_error' => 'فایل یا متن JSON واردشده معتبر نیست.',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		foreach ( array( 'general', 'design', 'discount', 'coupon', 'display', 'advanced' ) as $sec ) {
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
			wp_die( esc_html( 'دسترسی غیرمجاز.' ) );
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
			wp_die( esc_html( 'دسترسی غیرمجاز.' ) );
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
			wp_die( esc_html( 'دسترسی غیرمجاز.' ) );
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
	 * Translate internal claim status slug to Persian label.
	 *
	 * @param string $status Status slug.
	 * @return string
	 */
	public static function translate_status( $status ) {
		$map = array(
			'active'  => 'فعال',
			'used'    => 'استفاده‌شده',
			'expired' => 'منقضی‌شده',
			'revoked' => 'لغوشده',
		);
		return isset( $map[ $status ] ) ? $map[ $status ] : $status;
	}
}
