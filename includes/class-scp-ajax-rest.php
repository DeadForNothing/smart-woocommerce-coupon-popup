<?php
/**
 * Secure REST API and AJAX endpoints for frontend claims, analytics, and admin operations.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and handles REST and wp_ajax routes with nonce, capability, and input validation.
 */
class SCP_Ajax_Rest {

	const REST_NAMESPACE = 'smart-coupon-popup/v1';

	/**
	 * Register REST and AJAX hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );

		// Public AJAX fallbacks (useful when REST API is restricted by security plugins).
		add_action( 'wp_ajax_scp_claim_coupon', array( __CLASS__, 'ajax_claim_coupon' ) );
		add_action( 'wp_ajax_nopriv_scp_claim_coupon', array( __CLASS__, 'ajax_claim_coupon' ) );
		add_action( 'wp_ajax_scp_track_event', array( __CLASS__, 'ajax_track_event' ) );
		add_action( 'wp_ajax_nopriv_scp_track_event', array( __CLASS__, 'ajax_track_event' ) );
		add_action( 'wp_ajax_scp_record_display', array( __CLASS__, 'ajax_record_display' ) );
		add_action( 'wp_ajax_nopriv_scp_record_display', array( __CLASS__, 'ajax_record_display' ) );

		// Admin AJAX actions.
		add_action( 'wp_ajax_scp_admin_revoke_claim', array( __CLASS__, 'ajax_admin_revoke_claim' ) );
		add_action( 'wp_ajax_scp_admin_preview_html', array( __CLASS__, 'ajax_admin_preview_html' ) );
	}

	/**
	 * Register REST API endpoints.
	 */
	public static function register_rest_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/claim',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_claim_coupon' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/event',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_track_event' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/display',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_record_display' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/admin/claims',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_admin_claims' ),
				'permission_callback' => array( __CLASS__, 'can_manage_plugin' ),
			)
		);
	}

	/**
	 * Capability check for administrative REST calls.
	 *
	 * @return bool
	 */
	public static function can_manage_plugin() {
		return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
	}

	/**
	 * REST callback: claim a random discount coupon.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_claim_coupon( WP_REST_Request $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new WP_Error( 'scp_invalid_nonce', __( 'Security verification failed. Please refresh the page and try again.', 'smart-coupon-popup-for-woocommerce' ), array( 'status' => 403 ) );
		}

		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$result = SCP_Claim_Manager::process_claim( $params );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $result,
			),
			200
		);
	}

	/**
	 * REST callback: record popup impression/interaction/dismissal event.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_track_event( WP_REST_Request $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new WP_Error( 'scp_invalid_nonce', __( 'Invalid security session.', 'smart-coupon-popup-for-woocommerce' ), array( 'status' => 403 ) );
		}

		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		self::record_event_from_params( $params );

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	/**
	 * REST callback: record actual visible popup display timestamp for cooldown tracking.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_record_display( WP_REST_Request $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new WP_Error( 'scp_invalid_nonce', __( 'Invalid security session.', 'smart-coupon-popup-for-woocommerce' ), array( 'status' => 403 ) );
		}

		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$visitor_token = isset( $params['visitor_token'] ) ? sanitize_text_field( (string) $params['visitor_token'] ) : '';
		$page_key      = isset( $params['page_key'] ) ? sanitize_key( (string) $params['page_key'] ) : '';
		$recorded      = SCP_Visitor_Tracker::record_display( $visitor_token, $page_key );

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $recorded,
			),
			200
		);
	}

	/**
	 * REST callback: fetch paginated claims for admin.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function rest_admin_claims( WP_REST_Request $request ) {
		$args = array(
			'search'    => sanitize_text_field( (string) $request->get_param( 'search' ) ),
			'status'    => sanitize_key( (string) $request->get_param( 'status' ) ),
			'design'    => sanitize_key( (string) $request->get_param( 'design' ) ),
			'date_from' => sanitize_text_field( (string) $request->get_param( 'date_from' ) ),
			'date_to'   => sanitize_text_field( (string) $request->get_param( 'date_to' ) ),
			'orderby'   => sanitize_key( (string) $request->get_param( 'orderby' ) ),
			'order'     => sanitize_key( (string) $request->get_param( 'order' ) ),
			'page'      => max( 1, (int) $request->get_param( 'page' ) ),
			'per_page'  => max( 1, min( 100, (int) ( $request->get_param( 'per_page' ) ? $request->get_param( 'per_page' ) : 20 ) ) ),
		);

		$result = SCP_Database::query_claims( $args );
		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * AJAX fallback: claim a coupon.
	 */
	public static function ajax_claim_coupon() {
		check_ajax_referer( 'scp_frontend_nonce', 'nonce' );

		$input = array(
			'email'            => isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			'phone'            => isset( $_POST['phone'] ) ? wp_unslash( $_POST['phone'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			'design'           => isset( $_POST['design'] ) ? sanitize_key( wp_unslash( $_POST['design'] ) ) : 'lucky_wheel',
			'trigger_source'   => isset( $_POST['trigger_source'] ) ? sanitize_key( wp_unslash( $_POST['trigger_source'] ) ) : 'auto',
			'visitor_token'    => isset( $_POST['visitor_token'] ) ? sanitize_text_field( wp_unslash( $_POST['visitor_token'] ) ) : '',
			'privacy_accepted' => ! empty( $_POST['privacy_accepted'] ),
		);

		$result = SCP_Claim_Manager::process_claim( $input );
		if ( is_wp_error( $result ) ) {
			$data   = $result->get_error_data();
			$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 400;
			wp_send_json_error( array( 'message' => $result->get_error_message() ), $status );
		}

		wp_send_json_success( $result );
	}

	/**
	 * AJAX fallback: track popup impression/interaction/dismissal.
	 */
	public static function ajax_track_event() {
		check_ajax_referer( 'scp_frontend_nonce', 'nonce' );
		self::record_event_from_params(
			array(
				'event'         => isset( $_POST['event'] ) ? sanitize_key( wp_unslash( $_POST['event'] ) ) : '',
				'design'        => isset( $_POST['design'] ) ? sanitize_key( wp_unslash( $_POST['design'] ) ) : '',
				'visitor_token' => isset( $_POST['visitor_token'] ) ? sanitize_text_field( wp_unslash( $_POST['visitor_token'] ) ) : '',
			)
		);
		wp_send_json_success();
	}

	/**
	 * AJAX fallback: record actual visible popup display event for cooldown.
	 */
	public static function ajax_record_display() {
		check_ajax_referer( 'scp_frontend_nonce', 'nonce' );
		$visitor_token = isset( $_POST['visitor_token'] ) ? sanitize_text_field( wp_unslash( $_POST['visitor_token'] ) ) : '';
		$page_key      = isset( $_POST['page_key'] ) ? sanitize_key( wp_unslash( $_POST['page_key'] ) ) : '';
		$recorded      = SCP_Visitor_Tracker::record_display( $visitor_token, $page_key );
		wp_send_json_success( $recorded );
	}

	/**
	 * Admin AJAX: revoke an active claim and invalidate its WooCommerce coupon.
	 */
	public static function ajax_admin_revoke_claim() {
		if ( ! self::can_manage_plugin() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'smart-coupon-popup-for-woocommerce' ) ), 403 );
		}
		check_ajax_referer( 'scp_admin_nonce', 'nonce' );

		$claim_id = isset( $_POST['claim_id'] ) ? (int) $_POST['claim_id'] : 0;
		if ( $claim_id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid claim ID.', 'smart-coupon-popup-for-woocommerce' ) ), 400 );
		}

		if ( ! SCP_Claim_Manager::revoke_claim( $claim_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to revoke coupon code.', 'smart-coupon-popup-for-woocommerce' ) ), 500 );
		}

		wp_send_json_success( array( 'message' => __( 'Coupon code revoked successfully.', 'smart-coupon-popup-for-woocommerce' ) ) );
	}

	/**
	 * Admin AJAX: render live preview popup HTML for selected design/theme/font and unsaved settings without creating coupons.
	 */
	public static function ajax_admin_preview_html() {
		if ( ! self::can_manage_plugin() ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized access.', 'smart-coupon-popup-for-woocommerce' ) ), 403 );
		}
		check_ajax_referer( 'scp_admin_nonce', 'nonce' );

		$settings = SCP_Settings::get_all();

		if ( isset( $_POST['scp'] ) && is_array( $_POST['scp'] ) ) {
			// Apply unsaved form fields in memory only (never saved to DB).
			$settings['design'] = SCP_Settings::sanitize_design_payload( $_POST['scp'], $settings['design'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		} else {
			$design = isset( $_POST['design'] ) ? sanitize_key( wp_unslash( $_POST['design'] ) ) : $settings['design']['active_design'];
			$theme  = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : $settings['design']['theme_mode'];
			$font   = isset( $_POST['font'] ) ? sanitize_key( wp_unslash( $_POST['font'] ) ) : $settings['design']['font_family'];
			$accent = isset( $_POST['accent'] ) ? sanitize_hex_color( wp_unslash( $_POST['accent'] ) ) : $settings['design']['accent_color'];

			if ( array_key_exists( $design, SCP_Settings::get_designs() ) ) {
				$settings['design']['active_design'] = $design;
			}
			if ( in_array( $theme, array( 'light', 'dark', 'auto' ), true ) ) {
				$settings['design']['theme_mode'] = $theme;
			}
			if ( array_key_exists( $font, SCP_Fonts::get_families() ) ) {
				$settings['design']['font_family'] = $font;
			}
			if ( $accent ) {
				$settings['design']['accent_color'] = $accent;
			}
		}

		$active_design  = $settings['design']['active_design'];
		$font_family    = SCP_Fonts::get_family( $settings['design']['font_family'] );
		$content        = SCP_Settings::get_content_for_design( $active_design, $settings['design']['content'] );
		$html           = SCP_Display_Rules::get_popup_markup( $settings, true, $active_design );
		$appearance_css = SCP_Display_Rules::build_appearance_css( $settings );
		$font_css_vars  = sprintf(
			'--scp-font-family:%s;--scp-font-body-weight:%d;--scp-font-heading-weight:%d;',
			SCP_Fonts::get_css_stack( $font_family ),
			(int) $settings['design']['font_body_weight'],
			(int) $settings['design']['font_heading_weight']
		);

		wp_send_json_success(
			array(
				'html'          => $html,
				'appearanceCss' => $appearance_css,
				'fontVars'      => $font_css_vars,
				'design'        => $active_design,
				'designName'    => SCP_Settings::get_designs()[ $active_design ]['name'],
				'themeMode'     => $settings['design']['theme_mode'],
				'fontCss'       => $font_family['css_family'],
				'accentColor'   => $settings['design']['accent_color'],
				'wheelSlices'   => SCP_Discount_Engine::get_wheel_slices( $settings ),
				'requireEmail'  => ! empty( $settings['general']['require_email'] ),
				'collectPhone'  => ! empty( $settings['general']['collect_phone'] ),
				'phoneRequired' => ! empty( $settings['general']['phone_required'] ),
				'showPrivacy'   => ! empty( $settings['general']['show_privacy_check'] ),
				'strings'       => array(
					'invalidEmail'      => $content['invalid_email_msg'],
					'invalidPhone'      => $content['invalid_phone_msg'],
					'privacyRequired'   => __( 'Please accept the terms and privacy notice to continue.', 'smart-coupon-popup-for-woocommerce' ),
					'loading'           => ! empty( $content['loading_message'] ) ? $content['loading_message'] : __( 'Loading preview...', 'smart-coupon-popup-for-woocommerce' ),
					'copyButton'        => $content['copy_button'],
					'copiedMessage'     => $content['copied_message'],
					'genericError'      => $content['generic_error_msg'],
					'scratchHint'       => ! empty( $content['scratch_hint'] ) ? $content['scratch_hint'] : __( 'Scratch here', 'smart-coupon-popup-for-woocommerce' ),
					'scratchAutoBtn'    => ! empty( $content['keyboard_hint'] ) ? $content['keyboard_hint'] : __( 'Auto-scratch card (accessible)', 'smart-coupon-popup-for-woocommerce' ),
					'completionMessage' => ! empty( $content['completion_message'] ) ? $content['completion_message'] : '',
					'revealMessage'     => ! empty( $content['reveal_anim_message'] ) ? $content['reveal_anim_message'] : '',
					'openingMessage'    => ! empty( $content['opening_message'] ) ? $content['opening_message'] : '',
					'unlockingMessage'  => ! empty( $content['unlocking_message'] ) ? $content['unlocking_message'] : '',
					'discountSuffix'    => __( 'OFF', 'smart-coupon-popup-for-woocommerce' ),
					'percentSymbol'     => SCP_Claim_Manager::is_persian_locale() ? '٪' : '%',
					'previewCouponMsg'  => __( 'Preview {percent} discount code (not saved):', 'smart-coupon-popup-for-woocommerce' ),
					'previewExpiryMsg'  => __( 'This code is generated for visual preview only.', 'smart-coupon-popup-for-woocommerce' ),
					'puzzleIncomplete'  => __( 'Arrange the puzzle tiles from 1 to 4 or click the auto-complete button.', 'smart-coupon-popup-for-woocommerce' ),
					'puzzleSolved'      => __( 'Puzzle completed!', 'smart-coupon-popup-for-woocommerce' ),
				),
				'isPersian'     => SCP_Claim_Manager::is_persian_locale(),
				'animDuration'  => (int) $settings['design']['appearance']['animation_duration'],
			)
		);
	}

	/**
	 * Validate and persist an aggregated event counter.
	 *
	 * @param array $params Event payload.
	 */
	private static function record_event_from_params( $params ) {
		$event  = isset( $params['event'] ) ? sanitize_key( $params['event'] ) : '';
		$design = isset( $params['design'] ) ? sanitize_key( $params['design'] ) : SCP_Settings::get( 'design', 'active_design', 'lucky_wheel' );

		if ( 'dismissal' === $event ) {
			$visitor_token = isset( $params['visitor_token'] ) ? sanitize_text_field( (string) $params['visitor_token'] ) : '';
			SCP_Visitor_Tracker::record_dismissal( $visitor_token );
		}

		if ( ! SCP_Settings::get( 'general', 'track_statistics', true ) ) {
			return;
		}

		$event_map = array(
			'impression'  => 'impressions',
			'interaction' => 'interactions',
			'dismissal'   => 'dismissals',
		);

		if ( ! isset( $event_map[ $event ] ) ) {
			return;
		}
		if ( ! array_key_exists( $design, SCP_Settings::get_designs() ) ) {
			return;
		}

		SCP_Database::increment_event( $event_map[ $event ], $design );
	}
}
