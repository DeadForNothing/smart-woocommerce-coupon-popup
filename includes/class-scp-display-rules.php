<?php
/**
 * Frontend display rules, conditional asset loading, popup markup, and shortcode trigger.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Controls when and where the popup and shortcode trigger render.
 */
class SCP_Display_Rules {

	/**
	 * Whether a shortcode on the current page requested the popup.
	 *
	 * @var bool
	 */
	private static $shortcode_present = false;

	/**
	 * Whether popup markup was already rendered in footer.
	 *
	 * @var bool
	 */
	private static $popup_rendered = false;

	/**
	 * Register frontend hooks.
	 */
	public static function init() {
		add_shortcode( 'smart_coupon_popup', array( __CLASS__, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_assets' ), 30 );
		add_action( 'wp_footer', array( __CLASS__, 'render_footer_popup' ), 30 );
	}

	/**
	 * Compute a stable key for the current page (used when per-page cooldown is selected).
	 *
	 * @return string
	 */
	public static function get_current_page_key() {
		$obj_id = function_exists( 'get_queried_object_id' ) ? (int) get_queried_object_id() : 0;
		if ( $obj_id > 0 ) {
			return 'obj_' . $obj_id;
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path = wp_parse_url( $uri, PHP_URL_PATH );
		return 'path_' . substr( md5( $path ? $path : '/' ), 0, 12 );
	}

	/**
	 * Determine whether the automatic popup should appear on the current request.
	 *
	 * @return bool
	 */
	public static function should_auto_display() {
		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return false;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			return false;
		}

		$settings = SCP_Settings::get_all();
		if ( empty( $settings['general']['enabled'] ) || empty( $settings['general']['auto_popup_enabled'] ) ) {
			return false;
		}

		$display = $settings['display'];

		if ( ! empty( $display['hide_if_claimed'] ) && SCP_Claim_Manager::has_browser_claimed() ) {
			return false;
		}

		$freq = isset( $display['frequency'] ) ? $display['frequency'] : 'cooldown_hours';
		if ( 'cooldown_hours' === $freq && SCP_Visitor_Tracker::is_in_cooldown( self::get_current_page_key(), $settings ) ) {
			return false;
		}

		$is_mobile = function_exists( 'wp_is_mobile' ) && wp_is_mobile();
		if ( $is_mobile && empty( $display['enable_mobile'] ) ) {
			return false;
		}
		if ( ! $is_mobile && empty( $display['enable_desktop'] ) ) {
			return false;
		}

		// When global cooldown-all-pages is active and targeting_mode is 'all', allow across all site pages.
		$global_all_pages = ! empty( $display['apply_cooldown_all_pages'] );

		// WooCommerce specific pages check.
		$wc_pages = isset( $display['wc_pages'] ) ? $display['wc_pages'] : array();
		if ( ! $global_all_pages || 'all' !== ( isset( $display['targeting_mode'] ) ? $display['targeting_mode'] : 'all' ) ) {
			if ( function_exists( 'is_shop' ) && is_shop() && empty( $wc_pages['shop'] ) ) {
				return false;
			}
			if ( function_exists( 'is_product' ) && is_product() && empty( $wc_pages['product'] ) ) {
				return false;
			}
			if ( function_exists( 'is_cart' ) && is_cart() && empty( $wc_pages['cart'] ) ) {
				return false;
			}
			if ( function_exists( 'is_checkout' ) && is_checkout() && empty( $wc_pages['checkout'] ) ) {
				return false;
			}
			if ( function_exists( 'is_account_page' ) && is_account_page() && empty( $wc_pages['account'] ) ) {
				return false;
			}
		}

		// Page include / exclude targeting.
		$mode       = isset( $display['targeting_mode'] ) ? $display['targeting_mode'] : 'all';
		$target_ids = isset( $display['target_page_ids'] ) && is_array( $display['target_page_ids'] ) ? array_map( 'intval', $display['target_page_ids'] ) : array();
		$current_id = get_queried_object_id();

		if ( 'include' === $mode && ! in_array( (int) $current_id, $target_ids, true ) ) {
			return false;
		}

		if ( 'exclude' === $mode && in_array( (int) $current_id, $target_ids, true ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Enqueue frontend assets only if auto display is eligible or page content contains the shortcode.
	 */
	public static function maybe_enqueue_assets() {
		if ( is_admin() || ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		$settings = SCP_Settings::get_all();
		if ( empty( $settings['general']['enabled'] ) ) {
			return;
		}

		$auto_eligible   = self::should_auto_display();
		$has_shortcode   = self::post_has_shortcode();

		if ( ! $auto_eligible && ! $has_shortcode ) {
			return;
		}

		self::enqueue_assets( $auto_eligible );
	}

	/**
	 * Check current queried post content for the shortcode (supports Gutenberg/Elementor/classic).
	 *
	 * @return bool
	 */
	private static function post_has_shortcode() {
		global $post;
		if ( $post instanceof WP_Post && has_shortcode( $post->post_content, 'smart_coupon_popup' ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Enqueue frontend stylesheet, selective font CSS, and popup script.
	 *
	 * @param bool $auto_eligible Whether auto popup can trigger.
	 */
	public static function enqueue_assets( $auto_eligible = true ) {
		$settings = SCP_Settings::get_all();
		$design   = $settings['design'];
		$display  = $settings['display'];
		$general  = $settings['general'];

		wp_enqueue_style(
			'scp-frontend',
			SCP_PLUGIN_URL . 'assets/css/scp-frontend.css',
			array(),
			SCP_VERSION
		);

		$font_css = SCP_Fonts::build_frontend_css(
			$design['font_family'],
			$design['font_body_weight'],
			$design['font_heading_weight']
		);

		$appearance_css = self::build_appearance_css( $settings );

		wp_add_inline_style( 'scp-frontend', $font_css . "\n" . $appearance_css );

		wp_enqueue_script(
			'scp-frontend',
			SCP_PLUGIN_URL . 'assets/js/scp-frontend.js',
			array(),
			SCP_VERSION,
			true
		);

		$active_design = $design['active_design'];
		$content       = SCP_Settings::get_content_for_design( $active_design );
		$page_key      = self::get_current_page_key();
		$visitor_id    = SCP_Visitor_Tracker::get_visitor_identity( '', false );
		$last_disp_ts  = SCP_Visitor_Tracker::get_last_displayed_timestamp( $page_key, $settings );
		$in_cooldown   = SCP_Visitor_Tracker::is_in_cooldown( $page_key, $settings );

		wp_localize_script(
			'scp-frontend',
			'SCPConfig',
			array(
				'restUrl'                   => esc_url_raw( rest_url( 'smart-coupon-popup/v1/' ) ),
				'ajaxUrl'                   => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'restNonce'                 => wp_create_nonce( 'wp_rest' ),
				'ajaxNonce'                 => wp_create_nonce( 'scp_frontend_nonce' ),
				'design'                    => $active_design,
				'themeMode'                 => $design['theme_mode'],
				'autoEligible'              => (bool) $auto_eligible,
				'delaySeconds'              => (int) $display['delay_seconds'],
				'firstVisitOnly'            => (bool) $display['first_visit_only'],
				'frequency'                 => $display['frequency'],
				'cooldownHours'             => (int) ( isset( $display['cooldown_hours'] ) ? $display['cooldown_hours'] : 24 ),
				'applyCooldownAllPages'     => ! empty( $display['apply_cooldown_all_pages'] ),
				'shortcodeRespectsCooldown' => ! empty( $display['shortcode_respect_cooldown'] ),
				'pageKey'                   => $page_key,
				'visitorToken'              => $visitor_id['raw'],
				'lastDisplayedAt'           => (int) $last_disp_ts,
				'inCooldown'                => (bool) $in_cooldown,
				'serverNow'                 => SCP_Visitor_Tracker::now(),
				'displayResetAt'            => (int) get_option( 'scp_display_reset_at', 0 ),
				'redisplayDays'             => (int) $display['redisplay_days'],
				'hideIfClaimed'             => (bool) $display['hide_if_claimed'],
				'hasClaimed'                => SCP_Claim_Manager::has_browser_claimed(),
				'requireEmail'              => (bool) $general['require_email'],
				'collectPhone'              => (bool) $general['collect_phone'],
				'phoneRequired'             => (bool) $general['phone_required'],
				'showPrivacy'               => (bool) $general['show_privacy_check'],
				'trackStats'                => (bool) $general['track_statistics'],
				'wheelSlices'               => SCP_Discount_Engine::get_wheel_slices( $settings ),
				'isPreview'                 => false,
				'isPersian'                 => SCP_Claim_Manager::is_persian_locale(),
				'animDuration'              => (int) $design['appearance']['animation_duration'],
				'strings'                   => array(
					'invalidEmail'      => $content['invalid_email_msg'],
					'invalidPhone'      => $content['invalid_phone_msg'],
					'privacyRequired'   => __( 'Please accept the terms and privacy notice to continue.', 'smart-coupon-popup-for-woocommerce' ),
					'loading'           => ! empty( $content['loading_message'] ) ? $content['loading_message'] : __( 'Checking and generating your coupon...', 'smart-coupon-popup-for-woocommerce' ),
					'copyButton'        => $content['copy_button'],
					'copiedMessage'     => $content['copied_message'],
					'genericError'      => $content['generic_error_msg'],
					'retryMessage'      => ! empty( $content['retry_message'] ) ? $content['retry_message'] : __( 'Please try again.', 'smart-coupon-popup-for-woocommerce' ),
					'scratchHint'       => ! empty( $content['scratch_hint'] ) ? $content['scratch_hint'] : __( 'Scratch here', 'smart-coupon-popup-for-woocommerce' ),
					'scratchAutoBtn'    => ! empty( $content['keyboard_hint'] ) ? $content['keyboard_hint'] : __( 'Auto-scratch card (accessible)', 'smart-coupon-popup-for-woocommerce' ),
					'completionMessage' => ! empty( $content['completion_message'] ) ? $content['completion_message'] : '',
					'revealMessage'     => ! empty( $content['reveal_anim_message'] ) ? $content['reveal_anim_message'] : '',
					'openingMessage'    => ! empty( $content['opening_message'] ) ? $content['opening_message'] : '',
					'unlockingMessage'  => ! empty( $content['unlocking_message'] ) ? $content['unlocking_message'] : '',
					'cooldownBlocked'   => __( 'This discount offer was recently shown to you. Please try again after the cooldown period.', 'smart-coupon-popup-for-woocommerce' ),
					'discountSuffix'    => __( 'OFF', 'smart-coupon-popup-for-woocommerce' ),
					'percentSymbol'     => SCP_Claim_Manager::is_persian_locale() ? '٪' : '%',
					'connectionError'   => __( 'Could not connect to the server. Please try again.', 'smart-coupon-popup-for-woocommerce' ),
					'puzzleIncomplete'  => __( 'Arrange the puzzle tiles from 1 to 4 or click the auto-complete button.', 'smart-coupon-popup-for-woocommerce' ),
					'puzzleSolved'      => __( 'Puzzle completed!', 'smart-coupon-popup-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Render shortcode [smart_coupon_popup] trigger button and ensure assets are loaded.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts = array() ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return '';
		}

		$settings = SCP_Settings::get_all();
		if ( empty( $settings['general']['enabled'] ) ) {
			return '';
		}

		self::$shortcode_present = true;

		if ( ! wp_style_is( 'scp-frontend', 'enqueued' ) ) {
			self::enqueue_assets( self::should_auto_display() );
		}

		$sc_defaults = $settings['display']['shortcode'];
		$atts        = shortcode_atts(
			array(
				'text'       => $sc_defaults['button_text'],
				'style'      => $sc_defaults['button_style'],
				'size'       => $sc_defaults['button_size'],
				'align'      => $sc_defaults['alignment'],
				'bg_color'   => $sc_defaults['bg_color'],
				'text_color' => $sc_defaults['text_color'],
				'icon'       => $sc_defaults['icon'],
				'class'      => $sc_defaults['custom_class'],
				'design'     => '',
			),
			$atts,
			'smart_coupon_popup'
		);

		$style      = in_array( $atts['style'], array( 'solid', 'outline', 'soft' ), true ) ? $atts['style'] : 'solid';
		$size       = in_array( $atts['size'], array( 'sm', 'md', 'lg' ), true ) ? $atts['size'] : 'md';
		$align      = in_array( $atts['align'], array( 'right', 'center', 'left' ), true ) ? $atts['align'] : 'center';
		$bg_color   = sanitize_hex_color( $atts['bg_color'] ) ? sanitize_hex_color( $atts['bg_color'] ) : '#B93822';
		$text_color = sanitize_hex_color( $atts['text_color'] ) ? sanitize_hex_color( $atts['text_color'] ) : '#FFFFFF';
		$icon_name  = sanitize_key( $atts['icon'] );

		$custom_classes = array();
		if ( ! empty( $atts['class'] ) ) {
			foreach ( preg_split( '/\s+/', trim( $atts['class'] ) ) as $cls ) {
				$clean = sanitize_html_class( $cls );
				if ( '' !== $clean ) {
					$custom_classes[] = $clean;
				}
			}
		}

		$btn_classes = array_merge(
			array(
				'scp-trigger-btn',
				'scp-trigger-btn--' . $style,
				'scp-trigger-btn--' . $size,
			),
			$custom_classes
		);

		$inline_vars = sprintf(
			'--scp-btn-bg:%s;--scp-btn-fg:%s;',
			esc_attr( $bg_color ),
			esc_attr( $text_color )
		);

		$icon_svg = self::get_trigger_icon_svg( $icon_name );
		$design_attr = '';
		if ( '' !== $atts['design'] && array_key_exists( sanitize_key( $atts['design'] ), SCP_Settings::get_designs() ) ) {
			$design_attr = ' data-scp-design="' . esc_attr( sanitize_key( $atts['design'] ) ) . '"';
		}

		ob_start();
		?>
		<div class="scp-trigger-wrap scp-trigger-wrap--<?php echo esc_attr( $align ); ?>" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
			<button
				type="button"
				class="<?php echo esc_attr( implode( ' ', $btn_classes ) ); ?>"
				style="<?php echo esc_attr( $inline_vars ); ?>"
				data-scp-open="shortcode"<?php echo $design_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			>
				<?php if ( '' !== $icon_svg ) : ?>
					<span class="scp-trigger-btn__icon" aria-hidden="true"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<?php endif; ?>
				<span class="scp-trigger-btn__text"><?php echo esc_html( $atts['text'] ); ?></span>
			</button>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Output popup container HTML in wp_footer once when needed.
	 */
	public static function render_footer_popup() {
		if ( self::$popup_rendered || is_admin() || ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		$settings = SCP_Settings::get_all();
		if ( empty( $settings['general']['enabled'] ) ) {
			return;
		}

		if ( ! self::$shortcode_present && ! self::should_auto_display() ) {
			return;
		}

		self::$popup_rendered = true;
		echo self::get_popup_markup( $settings, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Build scoped CSS variables and appearance overrides from global design settings.
	 *
	 * Shared by both live frontend and admin preview so rendered appearance matches 1:1.
	 *
	 * @param array $settings Full settings array.
	 * @return string
	 */
	public static function build_appearance_css( $settings ) {
		$design = isset( $settings['design'] ) ? $settings['design'] : array();
		$def    = SCP_Settings::get_default_appearance();
		$app    = isset( $design['appearance'] ) && is_array( $design['appearance'] ) ? array_merge( $def, $design['appearance'] ) : $def;
		$accent = ! empty( $design['accent_color'] ) ? $design['accent_color'] : '#B93822';

		$vars   = array();
		$vars[] = '--scp-accent:' . esc_attr( $accent );

		if ( ! empty( $app['bg_color'] ) && 'solid' === $app['bg_type'] ) {
			$vars[] = '--scp-surface:' . esc_attr( $app['bg_color'] );
		}
		if ( ! empty( $app['text_color'] ) ) {
			$vars[] = '--scp-ink:' . esc_attr( $app['text_color'] );
		}
		if ( ! empty( $app['secondary_text_color'] ) ) {
			$vars[] = '--scp-ink-muted:' . esc_attr( $app['secondary_text_color'] );
		}
		if ( ! empty( $app['border_color'] ) ) {
			$vars[] = '--scp-border:' . esc_attr( $app['border_color'] );
		}

		// Backdrop RGBA from hex + opacity.
		$bd_hex = ! empty( $app['backdrop_color'] ) ? ltrim( $app['backdrop_color'], '#' ) : '141518';
		if ( 6 === strlen( $bd_hex ) ) {
			$r      = hexdec( substr( $bd_hex, 0, 2 ) );
			$g      = hexdec( substr( $bd_hex, 2, 2 ) );
			$b      = hexdec( substr( $bd_hex, 4, 2 ) );
			$alpha  = round( max( 0, min( 95, (int) $app['backdrop_opacity'] ) ) / 100, 2 );
			$vars[] = sprintf( '--scp-backdrop:rgba(%d,%d,%d,%.2f)', $r, $g, $b, $alpha );
		}

		$vars[] = '--scp-primary-bg:' . esc_attr( ! empty( $app['primary_btn_bg'] ) ? $app['primary_btn_bg'] : $accent );
		$vars[] = '--scp-primary-fg:' . esc_attr( ! empty( $app['primary_btn_text'] ) ? $app['primary_btn_text'] : '#FFFFFF' );
		if ( ! empty( $app['primary_btn_hover_bg'] ) ) {
			$vars[] = '--scp-primary-hover-bg:' . esc_attr( $app['primary_btn_hover_bg'] );
		}
		$vars[] = '--scp-secondary-bg:' . esc_attr( ! empty( $app['secondary_btn_bg'] ) ? $app['secondary_btn_bg'] : 'transparent' );
		if ( ! empty( $app['secondary_btn_text'] ) ) {
			$vars[] = '--scp-secondary-fg:' . esc_attr( $app['secondary_btn_text'] );
		}
		if ( ! empty( $app['btn_border_color'] ) ) {
			$vars[] = '--scp-btn-border:' . esc_attr( $app['btn_border_color'] );
		}

		$vars[] = '--scp-btn-radius:' . (int) $app['btn_border_radius'] . 'px';
		$vars[] = '--scp-btn-weight:' . (int) $app['btn_font_weight'];
		$vars[] = '--scp-dialog-radius:' . (int) $app['border_radius'] . 'px';
		$vars[] = '--scp-dialog-max-width:' . (int) $app['max_width'] . 'px';
		$vars[] = '--scp-dialog-padding:' . (int) $app['padding'] . 'px';
		$vars[] = '--scp-heading-size:' . (int) $app['heading_size'] . 'px';
		$vars[] = '--scp-body-size:' . (int) $app['body_size'] . 'px';
		$vars[] = '--scp-anim-duration:' . (int) $app['animation_duration'] . 'ms';
		$vars[] = '--scp-close-size:' . (int) $app['close_btn_size'] . 'px';

		$gap_map = array(
			'compact' => '16px',
			'normal'  => '26px',
			'relaxed' => '34px',
		);
		$vars[]  = '--scp-layout-gap:' . ( isset( $gap_map[ $app['spacing'] ] ) ? $gap_map[ $app['spacing'] ] : '26px' );

		$shadow_map = array(
			'none'   => 'none',
			'subtle' => '0 10px 26px rgba(24, 24, 27, 0.14)',
			'medium' => '0 24px 60px rgba(24, 24, 27, 0.22)',
			'strong' => '0 32px 84px rgba(10, 12, 18, 0.42)',
		);
		$vars[]     = '--scp-shadow:' . ( isset( $shadow_map[ $app['shadow_preset'] ] ) ? $shadow_map[ $app['shadow_preset'] ] : $shadow_map['medium'] );

		$css = '.scp-root, .scp-trigger-wrap {' . implode( ';', $vars ) . ";}\n";

		if ( 'gradient' === $app['bg_type'] ) {
			$css .= sprintf(
				".scp-root .scp-modal-dialog { background-image: linear-gradient(%ddeg, %s, %s); }\n",
				(int) $app['bg_gradient_angle'],
				esc_attr( $app['bg_gradient_start'] ),
				esc_attr( $app['bg_gradient_end'] )
			);
		}

		if ( ! empty( $app['bg_image_url'] ) ) {
			$css .= sprintf(
				".scp-root .scp-modal-dialog { background-image: url('%s'); background-size: cover; background-position: center; }\n",
				esc_url_raw( $app['bg_image_url'] )
			);
		}

		return $css;
	}

	/**
	 * Render complete accessible HTML markup for the active popup design (shared by frontend & admin preview).
	 *
	 * @param array       $settings        Settings array.
	 * @param bool        $is_preview      Whether rendering for admin preview.
	 * @param string|null $override_design Optional design override.
	 * @return string
	 */
	public static function get_popup_markup( $settings, $is_preview = false, $override_design = null ) {
		$design_cfg    = $settings['design'];
		$general_cfg   = $settings['general'];
		$def_app       = SCP_Settings::get_default_appearance();
		$app           = isset( $design_cfg['appearance'] ) && is_array( $design_cfg['appearance'] ) ? array_merge( $def_app, $design_cfg['appearance'] ) : $def_app;
		$active_design = $override_design ? sanitize_key( $override_design ) : $design_cfg['active_design'];
		$theme_mode    = isset( $design_cfg['theme_mode'] ) ? $design_cfg['theme_mode'] : 'auto';
		$content       = SCP_Settings::get_content_for_design( $active_design, isset( $design_cfg['content'] ) ? $design_cfg['content'] : null );

		$root_classes = array(
			'scp-root',
			'scp-modal-backdrop',
			'scp-theme-' . $theme_mode,
			'scp-design-' . $active_design,
			'scp-anim-' . $app['animation_style'],
			'scp-btn-size-' . $app['btn_size'],
			'scp-close-style-' . $app['close_btn_style'],
		);
		if ( $is_preview ) {
			$root_classes[] = 'scp-is-preview';
		}

		$title_id    = $is_preview ? 'scp-preview-modal-title' : 'scp-modal-title';
		$email_id    = $is_preview ? 'scp-preview-email-input' : 'scp-email-input';
		$phone_id    = $is_preview ? 'scp-preview-phone-input' : 'scp-phone-input';
		$dir         = is_rtl() ? 'rtl' : 'ltr';
		$lang_attr   = function_exists( 'get_bloginfo' ) ? get_bloginfo( 'language' ) : ( SCP_Claim_Manager::is_persian_locale() ? 'fa-IR' : 'en-US' );
		$pct_symbol  = SCP_Claim_Manager::is_persian_locale() ? '٪' : '%';
		$mystery_pct = SCP_Claim_Manager::is_persian_locale() ? '؟٪' : '?%';

		ob_start();
		?>
		<div
			id="<?php echo $is_preview ? 'scp-preview-modal' : 'scp-popup-modal'; ?>"
			class="<?php echo esc_attr( implode( ' ', $root_classes ) ); ?>"
			dir="<?php echo esc_attr( $dir ); ?>"
			lang="<?php echo esc_attr( $lang_attr ); ?>"
			role="dialog"
			aria-modal="true"
			aria-labelledby="<?php echo esc_attr( $title_id ); ?>"
			hidden
			data-scp-design="<?php echo esc_attr( $active_design ); ?>"
			data-scp-theme="<?php echo esc_attr( $theme_mode ); ?>"
		>
			<div class="scp-modal-dialog scp-dialog--<?php echo esc_attr( $active_design ); ?>" role="document">
				<button
					type="button"
					class="scp-close-btn"
					aria-label="<?php echo esc_attr( $content['close_label'] ); ?>"
					data-scp-close="1"
				>
					<span class="scp-close-btn__icon" aria-hidden="true">
						<svg width="18" height="18" viewBox="0 0 18 18" fill="none" focusable="false">
							<path d="M4.5 4.5L13.5 13.5M13.5 4.5L4.5 13.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
						</svg>
					</span>
				</button>

				<div class="scp-sr-live" aria-live="polite" aria-atomic="true"></div>

				<div class="scp-layout scp-layout--<?php echo esc_attr( $active_design ); ?>">
					<!-- Interactive Visual Stage (varies completely by design) -->
					<div class="scp-stage scp-stage--<?php echo esc_attr( $active_design ); ?>">
						<?php if ( 'lucky_wheel' === $active_design ) : ?>
							<div class="scp-wheel-wrap">
								<div class="scp-wheel-pointer" aria-hidden="true">
									<svg width="28" height="32" viewBox="0 0 28 32" fill="none">
										<path d="M14 31L2 9C0.8 6.8 2.4 4 4.9 4H23.1C25.6 4 27.2 6.8 26 9L14 31Z" fill="var(--scp-accent)" stroke="var(--scp-surface)" stroke-width="2.5"/>
									</svg>
								</div>
								<div class="scp-wheel-frame">
									<svg class="scp-wheel-svg" viewBox="0 0 320 320" width="320" height="320" role="img" aria-label="<?php echo esc_attr__( 'Discount percentage wheel', 'smart-coupon-popup-for-woocommerce' ); ?>"></svg>
									<div class="scp-wheel-hub" aria-hidden="true">
										<span><?php echo esc_html( $pct_symbol ); ?></span>
									</div>
								</div>
							</div>

						<?php elseif ( 'mystery_reveal' === $active_design ) : ?>
							<div class="scp-mystery-card" data-scp-mystery-card="1">
								<div class="scp-mystery-card__seal" aria-hidden="true">
									<span class="scp-mystery-card__question"><?php echo esc_html( $mystery_pct ); ?></span>
									<span class="scp-mystery-card__caption"><?php echo esc_html( ! empty( $content['seal_caption'] ) ? $content['seal_caption'] : __( 'Hidden discount', 'smart-coupon-popup-for-woocommerce' ) ); ?></span>
								</div>
								<div class="scp-mystery-card__revealed" hidden>
									<span class="scp-mystery-card__percent" data-scp-result-percent="1"></span>
									<span class="scp-mystery-card__label"><?php esc_html_e( 'Exclusive discount', 'smart-coupon-popup-for-woocommerce' ); ?></span>
								</div>
							</div>

						<?php elseif ( 'scratch_card' === $active_design ) : ?>
							<div class="scp-scratch-wrap" data-scp-scratch-wrap="1">
								<div class="scp-scratch-underlay">
									<span class="scp-scratch-percent" data-scp-result-percent="1"><?php echo esc_html( $mystery_pct ); ?></span>
									<span class="scp-scratch-sub"><?php echo esc_html( ! empty( $content['completion_message'] ) ? $content['completion_message'] : __( 'Your discount code is ready', 'smart-coupon-popup-for-woocommerce' ) ); ?></span>
								</div>
								<canvas class="scp-scratch-canvas" width="300" height="170" aria-label="<?php echo esc_attr__( 'Discount scratch card area', 'smart-coupon-popup-for-woocommerce' ); ?>"></canvas>
								<div class="scp-scratch-lock" data-scp-scratch-lock="1">
									<span><?php esc_html_e( 'Complete the form below to unlock the card', 'smart-coupon-popup-for-woocommerce' ); ?></span>
								</div>
								<button type="button" class="scp-scratch-auto-btn" data-scp-scratch-auto="1" hidden>
									<?php echo esc_html( ! empty( $content['keyboard_hint'] ) ? $content['keyboard_hint'] : __( 'Auto-scratch card (accessible)', 'smart-coupon-popup-for-woocommerce' ) ); ?>
								</button>
							</div>

						<?php elseif ( 'gift_box' === $active_design ) : ?>
							<div class="scp-giftbox-scene" data-scp-giftbox="1">
								<div class="scp-giftbox">
									<div class="scp-giftbox__lid">
										<span class="scp-giftbox__bow-left"></span>
										<span class="scp-giftbox__bow-right"></span>
										<span class="scp-giftbox__ribbon-top"></span>
									</div>
									<div class="scp-giftbox__body">
										<span class="scp-giftbox__ribbon-v"></span>
									</div>
									<div class="scp-giftbox__badge" data-scp-result-percent="1" hidden></div>
								</div>
							</div>

						<?php elseif ( 'pick_gift' === $active_design ) : ?>
							<div class="scp-pick-grid" role="group" aria-label="<?php echo esc_attr__( 'Choose one of three gift cards', 'smart-coupon-popup-for-woocommerce' ); ?>">
								<?php
								$cards = array(
									1 => array(
										'title' => ! empty( $content['card_1_title'] ) ? $content['card_1_title'] : __( 'First card', 'smart-coupon-popup-for-woocommerce' ),
										'tag'   => ! empty( $content['card_1_desc'] ) ? $content['card_1_desc'] : __( 'Option A', 'smart-coupon-popup-for-woocommerce' ),
									),
									2 => array(
										'title' => ! empty( $content['card_2_title'] ) ? $content['card_2_title'] : __( 'Second card', 'smart-coupon-popup-for-woocommerce' ),
										'tag'   => ! empty( $content['card_2_desc'] ) ? $content['card_2_desc'] : __( 'Option B', 'smart-coupon-popup-for-woocommerce' ),
									),
									3 => array(
										'title' => ! empty( $content['card_3_title'] ) ? $content['card_3_title'] : __( 'Third card', 'smart-coupon-popup-for-woocommerce' ),
										'tag'   => ! empty( $content['card_3_desc'] ) ? $content['card_3_desc'] : __( 'Option C', 'smart-coupon-popup-for-woocommerce' ),
									),
								);
								foreach ( $cards as $idx => $card ) :
									?>
									<button
										type="button"
										class="scp-pick-card"
										data-scp-pick-index="<?php echo esc_attr( $idx ); ?>"
										aria-pressed="false"
									>
										<span class="scp-pick-card__tag"><?php echo esc_html( $card['tag'] ); ?></span>
										<span class="scp-pick-card__emblem" aria-hidden="true"><?php echo esc_html( $pct_symbol ); ?></span>
										<span class="scp-pick-card__title"><?php echo esc_html( $card['title'] ); ?></span>
										<span class="scp-pick-card__reveal" data-scp-card-reveal="1" hidden></span>
									</button>
								<?php endforeach; ?>
							</div>

						<?php elseif ( 'mystery_vault' === $active_design ) : ?>
							<div class="scp-vault-scene" data-scp-vault="1">
								<div class="scp-vault-frame">
									<div class="scp-vault-chamber" aria-live="polite">
										<span class="scp-vault-reward" data-scp-result-percent="1"><?php echo esc_html( $mystery_pct ); ?></span>
										<span class="scp-vault-reward-sub"><?php esc_html_e( 'Discount inside the vault', 'smart-coupon-popup-for-woocommerce' ); ?></span>
									</div>
									<div class="scp-vault-door">
										<span class="scp-vault-bolt scp-vault-bolt--1" aria-hidden="true"></span>
										<span class="scp-vault-bolt scp-vault-bolt--2" aria-hidden="true"></span>
										<span class="scp-vault-bolt scp-vault-bolt--3" aria-hidden="true"></span>
										<button type="button" class="scp-vault-dial-btn" data-scp-vault-trigger="1" aria-label="<?php echo esc_attr__( 'Turn vault dial to unlock', 'smart-coupon-popup-for-woocommerce' ); ?>">
											<span class="scp-vault-dial-ring">
												<span class="scp-vault-dial-marker"></span>
												<span class="scp-vault-dial-core"><?php esc_html_e( 'Unlock', 'smart-coupon-popup-for-woocommerce' ); ?></span>
											</span>
										</button>
									</div>
								</div>
							</div>

						<?php elseif ( 'lucky_envelope' === $active_design ) : ?>
							<div class="scp-envelope-grid" role="group" aria-label="<?php echo esc_attr__( 'Choose one of the lucky envelopes', 'smart-coupon-popup-for-woocommerce' ); ?>">
								<?php
								$envelopes = array(
									1 => ! empty( $content['envelope_1_label'] ) ? $content['envelope_1_label'] : __( 'Teal Envelope', 'smart-coupon-popup-for-woocommerce' ),
									2 => ! empty( $content['envelope_2_label'] ) ? $content['envelope_2_label'] : __( 'Ruby Envelope', 'smart-coupon-popup-for-woocommerce' ),
									3 => ! empty( $content['envelope_3_label'] ) ? $content['envelope_3_label'] : __( 'Gold Envelope', 'smart-coupon-popup-for-woocommerce' ),
								);
								foreach ( $envelopes as $idx => $env_label ) :
									?>
									<button
										type="button"
										class="scp-envelope-card scp-envelope-card--<?php echo esc_attr( $idx ); ?>"
										data-scp-envelope-index="<?php echo esc_attr( $idx ); ?>"
										aria-pressed="false"
									>
										<span class="scp-envelope-flap" aria-hidden="true"></span>
										<span class="scp-envelope-voucher" data-scp-envelope-reveal="1" hidden></span>
										<span class="scp-envelope-seal" aria-hidden="true"><?php echo esc_html( $pct_symbol ); ?></span>
										<span class="scp-envelope-label"><?php echo esc_html( $env_label ); ?></span>
									</button>
								<?php endforeach; ?>
							</div>

						<?php elseif ( 'discount_puzzle' === $active_design ) : ?>
							<div class="scp-puzzle-wrap" data-scp-puzzle="1">
								<div class="scp-puzzle-grid" role="group" aria-label="<?php echo esc_attr__( 'Discount puzzle tiles from 1 to 4', 'smart-coupon-popup-for-woocommerce' ); ?>">
									<button type="button" class="scp-puzzle-tile" data-scp-tile-pos="0" data-scp-tile-val="2"><?php echo esc_html( SCP_Claim_Manager::localize_digits( 2 ) ); ?></button>
									<button type="button" class="scp-puzzle-tile" data-scp-tile-pos="1" data-scp-tile-val="1"><?php echo esc_html( SCP_Claim_Manager::localize_digits( 1 ) ); ?></button>
									<button type="button" class="scp-puzzle-tile" data-scp-tile-pos="2" data-scp-tile-val="4"><?php echo esc_html( SCP_Claim_Manager::localize_digits( 4 ) ); ?></button>
									<button type="button" class="scp-puzzle-tile" data-scp-tile-pos="3" data-scp-tile-val="3"><?php echo esc_html( SCP_Claim_Manager::localize_digits( 3 ) ); ?></button>
								</div>
								<p class="scp-puzzle-status" data-scp-puzzle-status="1"><?php esc_html_e( 'Tap two tiles to swap them until they are ordered 1 to 4.', 'smart-coupon-popup-for-woocommerce' ); ?></p>
								<button type="button" class="scp-puzzle-alt-btn" data-scp-puzzle-solve="1">
									<?php echo esc_html( ! empty( $content['keyboard_alt_label'] ) ? $content['keyboard_alt_label'] : __( 'Auto-complete puzzle (accessible)', 'smart-coupon-popup-for-woocommerce' ) ); ?>
								</button>
							</div>
						<?php endif; ?>
					</div>

					<!-- Form & Result Column -->
					<div class="scp-panel">
						<div class="scp-header">
							<?php if ( '' !== trim( $content['promo_text'] ) ) : ?>
								<p class="scp-promo-line"><?php echo esc_html( $content['promo_text'] ); ?></p>
							<?php endif; ?>
							<h2 id="<?php echo esc_attr( $title_id ); ?>" class="scp-title"><?php echo esc_html( $content['title'] ); ?></h2>
							<?php if ( '' !== trim( $content['subtitle'] ) ) : ?>
								<p class="scp-subtitle"><?php echo esc_html( $content['subtitle'] ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== trim( $content['description'] ) ) : ?>
								<p class="scp-description"><?php echo esc_html( $content['description'] ); ?></p>
							<?php endif; ?>
							<?php if ( ! empty( $content['instruction_text'] ) ) : ?>
								<p class="scp-instruction-note"><?php echo esc_html( $content['instruction_text'] ); ?></p>
							<?php endif; ?>
						</div>

						<!-- Claim Form View -->
						<form class="scp-form" data-scp-form="1" novalidate>
							<?php if ( ! empty( $general_cfg['require_email'] ) ) : ?>
								<div class="scp-field">
									<label for="<?php echo esc_attr( $email_id ); ?>" class="scp-label">
										<?php echo esc_html( $content['email_label'] ); ?>
									</label>
									<input
										id="<?php echo esc_attr( $email_id ); ?>"
										type="email"
										name="email"
										class="scp-input"
										dir="ltr"
										autocomplete="email"
										placeholder="<?php echo esc_attr( $content['email_placeholder'] ); ?>"
										required
									/>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $general_cfg['collect_phone'] ) ) : ?>
								<div class="scp-field">
									<label for="<?php echo esc_attr( $phone_id ); ?>" class="scp-label">
										<?php echo esc_html( $content['phone_label'] ); ?>
									</label>
									<input
										id="<?php echo esc_attr( $phone_id ); ?>"
										type="tel"
										name="phone"
										class="scp-input"
										dir="ltr"
										autocomplete="tel"
										placeholder="<?php echo esc_attr( $content['phone_placeholder'] ); ?>"
										<?php echo ! empty( $general_cfg['phone_required'] ) ? 'required' : ''; ?>
									/>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $general_cfg['show_privacy_check'] ) ) : ?>
								<label class="scp-checkbox-label">
									<input type="checkbox" name="privacy_accepted" value="1" class="scp-checkbox" required />
									<span><?php echo esc_html( $content['privacy_notice'] ); ?></span>
								</label>
							<?php elseif ( '' !== trim( $content['privacy_notice'] ) ) : ?>
								<p class="scp-privacy-note"><?php echo esc_html( $content['privacy_notice'] ); ?></p>
							<?php endif; ?>

							<div class="scp-error-box" data-scp-error="1" role="alert" hidden></div>
							<div class="scp-stage-status" data-scp-stage-status="1" hidden></div>

							<div class="scp-actions">
								<button type="submit" class="scp-primary-btn" data-scp-submit="1">
									<span class="scp-btn-label"><?php echo esc_html( $content['action_button'] ); ?></span>
									<span class="scp-btn-spinner" aria-hidden="true" hidden></span>
								</button>
								<?php if ( '' !== trim( $content['secondary_button'] ) ) : ?>
									<button type="button" class="scp-secondary-btn" data-scp-dismiss="1">
										<?php echo esc_html( $content['secondary_button'] ); ?>
									</button>
								<?php endif; ?>
							</div>
						</form>

						<!-- Success Result View -->
						<div class="scp-result" data-scp-result="1" hidden>
							<div class="scp-result__badge" data-scp-result-percent="1"></div>
							<h3 class="scp-result__title"><?php echo esc_html( $content['success_title'] ); ?></h3>
							<p class="scp-result__desc"><?php echo esc_html( $content['success_description'] ); ?></p>
							<p class="scp-result__coupon-msg" data-scp-coupon-msg="1"></p>

							<div class="scp-coupon-box">
								<code class="scp-coupon-code" dir="ltr" data-scp-coupon-code="1"></code>
								<button type="button" class="scp-copy-btn" data-scp-copy="1">
									<?php echo esc_html( $content['copy_button'] ); ?>
								</button>
							</div>
							<p class="scp-copy-feedback" data-scp-copy-feedback="1" hidden></p>
							<p class="scp-expiry-note" data-scp-expiry-note="1"></p>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Return clean inline SVG icon for the shortcode trigger button.
	 *
	 * @param string $icon Icon identifier.
	 * @return string
	 */
	private static function get_trigger_icon_svg( $icon ) {
		switch ( $icon ) {
			case 'gift':
				return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><line x1="12" y1="22" x2="12" y2="7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/></svg>';
			case 'ticket':
				return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/></svg>';
			case 'wheel':
				return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/><line x1="12" y1="3" x2="12" y2="9.5"/><line x1="12" y1="14.5" x2="12" y2="21"/><line x1="3" y1="12" x2="9.5" y2="12"/><line x1="14.5" y1="12" x2="21" y2="12"/></svg>';
			case 'percent':
				return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="19" y1="5" x2="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>';
			case 'none':
			default:
				return '';
		}
	}
}
