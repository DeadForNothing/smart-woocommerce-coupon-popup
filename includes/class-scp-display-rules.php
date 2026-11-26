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

		$accent = ! empty( $design['accent_color'] ) ? $design['accent_color'] : '#B93822';
		$font_css .= sprintf(
			".scp-root, .scp-trigger-wrap { --scp-accent: %s; }\n",
			esc_attr( $accent )
		);

		wp_add_inline_style( 'scp-frontend', $font_css );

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
				'serverNow'                 => (int) current_time( 'timestamp' ),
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
				'strings'                   => array(
					'invalidEmail'     => $content['invalid_email_msg'],
					'invalidPhone'     => $content['invalid_phone_msg'],
					'privacyRequired'  => 'لطفاً تیک پذیرش قوانین و حریم خصوصی را فعال کنید.',
					'loading'          => 'در حال بررسی و صدور کد تخفیف...',
					'copyButton'       => $content['copy_button'],
					'copiedMessage'    => $content['copied_message'],
					'genericError'     => $content['generic_error_msg'],
					'scratchHint'      => 'روی کارت بکشید یا دکمه خراش خودکار را بزنید',
					'scratchAutoBtn'   => 'خراش خودکار کارت (دسترس‌پذیر)',
					'cooldownBlocked'  => 'این پیشنهاد تخفیف اخیراً به شما نمایش داده شده است. لطفاً پس از پایان زمان انتظار دوباره تلاش کنید.',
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
		<div class="scp-trigger-wrap scp-trigger-wrap--<?php echo esc_attr( $align ); ?>" dir="rtl">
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
	 * Render complete accessible HTML markup for the active popup design (shared by frontend & admin preview).
	 *
	 * @param array       $settings       Settings array.
	 * @param bool        $is_preview     Whether rendering for admin preview.
	 * @param string|null $override_design Optional design override.
	 * @return string
	 */
	public static function get_popup_markup( $settings, $is_preview = false, $override_design = null ) {
		$design_cfg    = $settings['design'];
		$general_cfg   = $settings['general'];
		$active_design = $override_design ? sanitize_key( $override_design ) : $design_cfg['active_design'];
		$theme_mode    = isset( $design_cfg['theme_mode'] ) ? $design_cfg['theme_mode'] : 'auto';
		$content       = SCP_Settings::get_content_for_design( $active_design );
		$slices        = SCP_Discount_Engine::get_wheel_slices( $settings );

		$root_classes = array(
			'scp-root',
			'scp-modal-backdrop',
			'scp-theme-' . $theme_mode,
			'scp-design-' . $active_design,
		);
		if ( $is_preview ) {
			$root_classes[] = 'scp-is-preview';
		}

		ob_start();
		?>
		<div
			id="<?php echo $is_preview ? 'scp-preview-modal' : 'scp-popup-modal'; ?>"
			class="<?php echo esc_attr( implode( ' ', $root_classes ) ); ?>"
			dir="rtl"
			lang="fa"
			role="dialog"
			aria-modal="true"
			aria-labelledby="scp-modal-title"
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
					<svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
						<path d="M4.5 4.5L13.5 13.5M13.5 4.5L4.5 13.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>
					</svg>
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
									<svg class="scp-wheel-svg" viewBox="0 0 320 320" width="320" height="320" role="img" aria-label="گردونه درصد تخفیف"></svg>
									<div class="scp-wheel-hub" aria-hidden="true">
										<span>٪</span>
									</div>
								</div>
							</div>

						<?php elseif ( 'mystery_reveal' === $active_design ) : ?>
							<div class="scp-mystery-card" data-scp-mystery-card="1">
								<div class="scp-mystery-card__seal" aria-hidden="true">
									<span class="scp-mystery-card__question">؟٪</span>
									<span class="scp-mystery-card__caption">تخفیف پنهان</span>
								</div>
								<div class="scp-mystery-card__revealed" hidden>
									<span class="scp-mystery-card__percent" data-scp-result-percent="1"></span>
									<span class="scp-mystery-card__label">تخفیف اختصاصی</span>
								</div>
							</div>

						<?php elseif ( 'scratch_card' === $active_design ) : ?>
							<div class="scp-scratch-wrap" data-scp-scratch-wrap="1">
								<div class="scp-scratch-underlay">
									<span class="scp-scratch-percent" data-scp-result-percent="1">؟٪</span>
									<span class="scp-scratch-sub">کد تخفیف شما آماده است</span>
								</div>
								<canvas class="scp-scratch-canvas" width="300" height="170" aria-label="ناحیه خراش کارت تخفیف"></canvas>
								<div class="scp-scratch-lock" data-scp-scratch-lock="1">
									<span>برای فعال‌سازی کارت، فرم زیر را تکمیل کنید</span>
								</div>
								<button type="button" class="scp-scratch-auto-btn" data-scp-scratch-auto="1" hidden>
									خراش خودکار کارت (دسترس‌پذیر)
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
							<div class="scp-pick-grid" role="group" aria-label="انتخاب یکی از سه کارت هدیه">
								<?php
								$cards = array(
									1 => array( 'title' => 'کارت اول', 'tag' => 'گزینه الف' ),
									2 => array( 'title' => 'کارت دوم', 'tag' => 'گزینه ب' ),
									3 => array( 'title' => 'کارت سوم', 'tag' => 'گزینه ج' ),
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
										<span class="scp-pick-card__emblem" aria-hidden="true">٪</span>
										<span class="scp-pick-card__title"><?php echo esc_html( $card['title'] ); ?></span>
										<span class="scp-pick-card__reveal" data-scp-card-reveal="1" hidden></span>
									</button>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>

					<!-- Form & Result Column -->
					<div class="scp-panel">
						<div class="scp-header">
							<?php if ( '' !== trim( $content['promo_text'] ) ) : ?>
								<p class="scp-promo-line"><?php echo esc_html( $content['promo_text'] ); ?></p>
							<?php endif; ?>
							<h2 id="scp-modal-title" class="scp-title"><?php echo esc_html( $content['title'] ); ?></h2>
							<?php if ( '' !== trim( $content['subtitle'] ) ) : ?>
								<p class="scp-subtitle"><?php echo esc_html( $content['subtitle'] ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== trim( $content['description'] ) ) : ?>
								<p class="scp-description"><?php echo esc_html( $content['description'] ); ?></p>
							<?php endif; ?>
						</div>

						<!-- Claim Form View -->
						<form class="scp-form" data-scp-form="1" novalidate>
							<?php if ( ! empty( $general_cfg['require_email'] ) ) : ?>
								<div class="scp-field">
									<label for="scp-email-input" class="scp-label">
										<?php echo esc_html( $content['email_label'] ); ?>
									</label>
									<input
										id="scp-email-input"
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
									<label for="scp-phone-input" class="scp-label">
										<?php echo esc_html( $content['phone_label'] ); ?>
									</label>
									<input
										id="scp-phone-input"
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
