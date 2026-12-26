<?php
/**
 * Font registry, open-source bundled Persian fonts (Vazirmatn, Estedad),
 * system default font stack, and custom uploaded/external font manager.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles bundled GPL-compatible fonts, custom @font-face uploads/URLs,
 * Media Library MIME support, and selective CSS loading.
 */
class SCP_Fonts {

	const SYSTEM_STACK_LTR = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif';
	const SYSTEM_STACK_RTL = 'Tahoma, "Segoe UI", Arial, sans-serif';

	/**
	 * Allowed custom font formats mapped to CSS format() identifiers and MIME types.
	 *
	 * @return array<string, array{label: string, css_format: string, mime: string}>
	 */
	public static function get_supported_formats() {
		return array(
			'woff2' => array(
				'label'      => 'WOFF2',
				'css_format' => 'woff2',
				'mime'       => 'font/woff2',
			),
			'woff'  => array(
				'label'      => 'WOFF',
				'css_format' => 'woff',
				'mime'       => 'font/woff',
			),
			'ttf'   => array(
				'label'      => 'TTF',
				'css_format' => 'truetype',
				'mime'       => 'font/ttf',
			),
			'otf'   => array(
				'label'      => 'OTF',
				'css_format' => 'opentype',
				'mime'       => 'font/otf',
			),
			'eot'   => array(
				'label'      => 'EOT',
				'css_format' => 'embedded-opentype',
				'mime'       => 'application/vnd.ms-fontobject',
			),
			'svg'   => array(
				'label'      => 'SVG',
				'css_format' => 'svg',
				'mime'       => 'image/svg+xml',
			),
		);
	}

	/**
	 * Register WordPress upload MIME hooks for administrators uploading custom fonts.
	 */
	public static function init() {
		add_filter( 'upload_mimes', array( __CLASS__, 'allow_font_upload_mimes' ) );
		add_filter( 'wp_check_filetype_and_ext', array( __CLASS__, 'verify_font_filetype' ), 10, 4 );
	}

	/**
	 * Permit font file extensions in the WordPress Media Library for administrators.
	 *
	 * @param array<string, string> $mimes Existing MIME map.
	 * @return array<string, string>
	 */
	public static function allow_font_upload_mimes( $mimes ) {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			return $mimes;
		}
		foreach ( self::get_supported_formats() as $ext => $meta ) {
			if ( ! isset( $mimes[ $ext ] ) ) {
				$mimes[ $ext ] = $meta['mime'];
			}
		}
		return $mimes;
	}

	/**
	 * Help WordPress recognize font file extensions whose finfo MIME varies across PHP builds.
	 *
	 * @param array       $data     File type data (ext, type, proper_filename).
	 * @param string      $file     Full path to temp file.
	 * @param string      $filename Original file name.
	 * @param array|false $mimes    Allowed MIME types.
	 * @return array
	 */
	public static function verify_font_filetype( $data, $file, $filename, $mimes ) {
		if ( ! empty( $data['ext'] ) && ! empty( $data['type'] ) ) {
			return $data;
		}
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			return $data;
		}
		$ext     = strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) );
		$formats = self::get_supported_formats();
		if ( isset( $formats[ $ext ] ) ) {
			$data['ext']  = $ext;
			$data['type'] = $formats[ $ext ]['mime'];
		}
		return $data;
	}

	/**
	 * Return built-in GPL-compatible font families (open-source Persian + system default).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_builtin_families() {
		return array(
			'system'    => array(
				'slug'        => 'system',
				'css_family'  => '',
				'label'       => __( 'System / WordPress Default', 'smart-coupon-popup-for-woocommerce' ),
				'description' => __( 'Zero font file downloads; uses your device and WordPress default typeface.', 'smart-coupon-popup-for-woocommerce' ),
				'is_system'   => true,
				'is_custom'   => false,
				'weights'     => array(),
				'formats'     => array(),
			),
			'vazirmatn' => array(
				'slug'        => 'vazirmatn',
				'css_family'  => 'SCP-Vazirmatn',
				'label'       => __( 'Vazirmatn (Open Source, FD)', 'smart-coupon-popup-for-woocommerce' ),
				'description' => __( 'Default open-source Persian typeface (SIL OFL 1.1) with crisp Persian numerals.', 'smart-coupon-popup-for-woocommerce' ),
				'is_system'   => false,
				'is_custom'   => false,
				'weights'     => array(
					100 => array( 'label' => __( 'Thin', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/vazirmatn/woff2/Vazirmatn-FD-Thin.woff2' ),
					200 => array( 'label' => __( 'ExtraLight', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/vazirmatn/woff2/Vazirmatn-FD-ExtraLight.woff2' ),
					300 => array( 'label' => __( 'Light', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/vazirmatn/woff2/Vazirmatn-FD-Light.woff2' ),
					400 => array( 'label' => __( 'Regular', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/vazirmatn/woff2/Vazirmatn-FD-Regular.woff2' ),
					500 => array( 'label' => __( 'Medium', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/vazirmatn/woff2/Vazirmatn-FD-Medium.woff2' ),
					600 => array( 'label' => __( 'SemiBold', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/vazirmatn/woff2/Vazirmatn-FD-SemiBold.woff2' ),
					700 => array( 'label' => __( 'Bold', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/vazirmatn/woff2/Vazirmatn-FD-Bold.woff2' ),
					800 => array( 'label' => __( 'ExtraBold', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/vazirmatn/woff2/Vazirmatn-FD-ExtraBold.woff2' ),
					900 => array( 'label' => __( 'Black', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/vazirmatn/woff2/Vazirmatn-FD-Black.woff2' ),
				),
				'formats'     => array( 'woff2' ),
			),
			'estedad'   => array(
				'slug'        => 'estedad',
				'css_family'  => 'SCP-Estedad',
				'label'       => __( 'Estedad (Open Source, FD)', 'smart-coupon-popup-for-woocommerce' ),
				'description' => __( 'Geometric open-source Persian typeface (SIL OFL 1.1) with balanced Persian and Latin numerals.', 'smart-coupon-popup-for-woocommerce' ),
				'is_system'   => false,
				'is_custom'   => false,
				'weights'     => array(
					100 => array( 'label' => __( 'Thin', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/estedad/woff2/Estedad-FD-Thin.woff2' ),
					200 => array( 'label' => __( 'ExtraLight', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/estedad/woff2/Estedad-FD-ExtraLight.woff2' ),
					300 => array( 'label' => __( 'Light', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/estedad/woff2/Estedad-FD-Light.woff2' ),
					400 => array( 'label' => __( 'Regular', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/estedad/woff2/Estedad-FD-Regular.woff2' ),
					500 => array( 'label' => __( 'Medium', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/estedad/woff2/Estedad-FD-Medium.woff2' ),
					600 => array( 'label' => __( 'SemiBold', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/estedad/woff2/Estedad-FD-SemiBold.woff2' ),
					700 => array( 'label' => __( 'Bold', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/estedad/woff2/Estedad-FD-Bold.woff2' ),
					800 => array( 'label' => __( 'ExtraBold', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/estedad/woff2/Estedad-FD-ExtraBold.woff2' ),
					900 => array( 'label' => __( 'Black', 'smart-coupon-popup-for-woocommerce' ), 'woff2' => 'fonts/estedad/woff2/Estedad-FD-Black.woff2' ),
				),
				'formats'     => array( 'woff2' ),
			),
		);
	}

	/**
	 * Return saved user-defined custom fonts normalized for rendering and selection.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_custom_families() {
		$raw = class_exists( 'SCP_Settings' ) ? SCP_Settings::get( 'fonts', 'custom', array() ) : array();
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$result = array();
		foreach ( $raw as $id => $entry ) {
			if ( ! is_array( $entry ) || empty( $entry['name'] ) || empty( $entry['variants'] ) || ! is_array( $entry['variants'] ) ) {
				continue;
			}
			$clean_id    = sanitize_key( $id );
			$slug        = 'custom_' . $clean_id;
			$css_family  = ! empty( $entry['css_family'] ) ? self::sanitize_css_family( $entry['css_family'] ) : self::sanitize_css_family( 'SCP-Custom-' . $clean_id );
			$formats_all = array();
			$weights_map = array();

			foreach ( $entry['variants'] as $variant ) {
				if ( ! is_array( $variant ) || empty( $variant['files'] ) || ! is_array( $variant['files'] ) ) {
					continue;
				}
				$w = (int) ( isset( $variant['weight'] ) ? $variant['weight'] : 400 );
				$w = max( 100, min( 900, $w ) );
				$weights_map[ $w ] = array( 'label' => (string) $w );
				foreach ( array_keys( self::get_supported_formats() ) as $fmt ) {
					if ( ! empty( $variant['files'][ $fmt ] ) ) {
						$formats_all[ $fmt ] = $fmt;
					}
				}
			}

			if ( empty( $formats_all ) ) {
				continue;
			}

			ksort( $weights_map );
			$result[ $slug ] = array(
				'slug'        => $slug,
				'custom_id'   => $clean_id,
				'css_family'  => $css_family,
				'label'       => $entry['name'],
				'description' => __( 'Custom user font', 'smart-coupon-popup-for-woocommerce' ),
				'fallback'    => ! empty( $entry['fallback'] ) ? $entry['fallback'] : 'sans-serif',
				'is_system'   => false,
				'is_custom'   => true,
				'weights'     => $weights_map,
				'variants'    => array_values( $entry['variants'] ),
				'formats'     => array_values( $formats_all ),
			);
		}

		return $result;
	}

	/**
	 * Return all available font families (built-in open-source + user custom fonts).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_families() {
		return array_merge( self::get_builtin_families(), self::get_custom_families() );
	}

	/**
	 * Resolve the automatic default font slug based on active WordPress locale.
	 * Persian sites default to Vazirmatn; English and other sites default to WordPress System font.
	 *
	 * @return string
	 */
	public static function get_locale_default_slug() {
		if ( class_exists( 'SCP_Claim_Manager' ) && SCP_Claim_Manager::is_persian_locale() ) {
			return 'vazirmatn';
		}
		return 'system';
	}

	/**
	 * Resolve a stored font slug (supporting 'default' auto mode).
	 *
	 * @param string $slug Requested slug or 'default'.
	 * @return string
	 */
	public static function resolve_slug( $slug ) {
		$slug = sanitize_key( (string) $slug );
		if ( '' === $slug || 'default' === $slug ) {
			return self::get_locale_default_slug();
		}
		$families = self::get_families();
		if ( isset( $families[ $slug ] ) ) {
			return $slug;
		}
		// Graceful fallback for sites upgraded from legacy commercial font slugs.
		return self::get_locale_default_slug();
	}

	/**
	 * Get a single font family definition safely.
	 *
	 * @param string $slug Font slug or 'default'.
	 * @return array<string, mixed>
	 */
	public static function get_family( $slug ) {
		$resolved = self::resolve_slug( $slug );
		$families = self::get_families();
		return isset( $families[ $resolved ] ) ? $families[ $resolved ] : $families['system'];
	}

	/**
	 * Return CSS font-family stack for a given family definition.
	 *
	 * @param array<string, mixed> $family Font family metadata.
	 * @return string
	 */
	public static function get_css_stack( $family ) {
		$sys = is_rtl() ? self::SYSTEM_STACK_RTL : self::SYSTEM_STACK_LTR;
		if ( ! empty( $family['is_system'] ) || empty( $family['css_family'] ) ) {
			return $sys;
		}
		$fallback = ! empty( $family['fallback'] ) ? self::sanitize_fallback( $family['fallback'] ) : $sys;
		return "'" . esc_attr( $family['css_family'] ) . "', " . $fallback;
	}

	/**
	 * Resolve closest available weight for a font family.
	 *
	 * @param string $slug   Font slug.
	 * @param int    $weight Requested weight.
	 * @return int
	 */
	public static function resolve_weight( $slug, $weight ) {
		$family  = self::get_family( $slug );
		$weight  = max( 100, min( 900, (int) $weight ) );
		if ( ! empty( $family['is_system'] ) || empty( $family['weights'] ) ) {
			return $weight;
		}
		$weights = array_keys( $family['weights'] );
		if ( in_array( $weight, $weights, true ) ) {
			return $weight;
		}
		$closest  = $weights[0];
		$min_diff = PHP_INT_MAX;
		foreach ( $weights as $available ) {
			$diff = abs( $available - $weight );
			if ( $diff < $min_diff ) {
				$min_diff = $diff;
				$closest  = $available;
			}
		}
		return (int) $closest;
	}

	/**
	 * Sanitize a CSS font-family name so it cannot break out of CSS declarations.
	 *
	 * @param string $name Raw family name.
	 * @return string
	 */
	public static function sanitize_css_family( $name ) {
		$clean = preg_replace( '/[^A-Za-z0-9\-_ ]/', '', (string) $name );
		$clean = trim( preg_replace( '/\s+/', ' ', $clean ) );
		return '' !== $clean ? substr( $clean, 0, 64 ) : 'SCP-Custom-Font';
	}

	/**
	 * Allowlist CSS fallback stacks.
	 *
	 * @param string $fallback Fallback keyword.
	 * @return string
	 */
	public static function sanitize_fallback( $fallback ) {
		$allowed = array( 'sans-serif', 'serif', 'monospace', 'Tahoma, sans-serif' );
		if ( in_array( $fallback, $allowed, true ) ) {
			return $fallback;
		}
		return is_rtl() ? self::SYSTEM_STACK_RTL : self::SYSTEM_STACK_LTR;
	}

	/**
	 * Validate a custom font file URL (http/https only, no javascript:/data:).
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
	public static function sanitize_font_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		$clean = esc_url_raw( $url, array( 'http', 'https' ) );
		return is_string( $clean ) ? $clean : '';
	}

	/**
	 * Build @font-face CSS rules for a built-in OR custom font family.
	 *
	 * @param string     $slug    Font family slug (or 'default').
	 * @param array<int> $weights Optional subset of weights for built-in fonts. Empty loads all.
	 * @return string
	 */
	public static function build_font_face_css( $slug, $weights = array() ) {
		$family = self::get_family( $slug );
		if ( ! empty( $family['is_system'] ) ) {
			return '';
		}

		// Custom uploaded/external font with full weight/style/format support.
		if ( ! empty( $family['is_custom'] ) && ! empty( $family['variants'] ) ) {
			return self::build_custom_font_face_css( $family );
		}

		$css  = '';
		$base = trailingslashit( SCP_PLUGIN_URL );

		$target_weights = empty( $weights ) ? array_keys( $family['weights'] ) : array_unique( array_map( 'intval', $weights ) );

		foreach ( $target_weights as $weight ) {
			$resolved = self::resolve_weight( $family['slug'], $weight );
			if ( ! isset( $family['weights'][ $resolved ] ) ) {
				continue;
			}
			$entry = $family['weights'][ $resolved ];
			$srcs  = array();

			if ( ! empty( $entry['woff2'] ) && file_exists( SCP_PLUGIN_DIR . $entry['woff2'] ) ) {
				$srcs[] = "url('" . esc_url_raw( $base . $entry['woff2'] ) . "') format('woff2')";
			}
			if ( ! empty( $entry['woff'] ) && file_exists( SCP_PLUGIN_DIR . $entry['woff'] ) ) {
				$srcs[] = "url('" . esc_url_raw( $base . $entry['woff'] ) . "') format('woff')";
			}

			if ( empty( $srcs ) ) {
				continue;
			}

			$css .= sprintf(
				"@font-face{font-family:'%s';font-style:normal;font-weight:%d;font-display:swap;src:%s;}\n",
				esc_attr( $family['css_family'] ),
				$resolved,
				implode( ',', $srcs )
			);
		}

		return $css;
	}

	/**
	 * Build @font-face declarations for a custom font family covering woff2, woff, ttf, otf, eot, and svg.
	 *
	 * @param array<string, mixed> $family Normalized custom family metadata.
	 * @return string
	 */
	private static function build_custom_font_face_css( $family ) {
		$css         = '';
		$formats     = self::get_supported_formats();
		$valid_style = array( 'normal', 'italic', 'oblique' );

		foreach ( $family['variants'] as $variant ) {
			if ( empty( $variant['files'] ) || ! is_array( $variant['files'] ) ) {
				continue;
			}
			$weight = max( 100, min( 900, (int) ( isset( $variant['weight'] ) ? $variant['weight'] : 400 ) ) );
			$style  = isset( $variant['style'] ) && in_array( $variant['style'], $valid_style, true ) ? $variant['style'] : 'normal';

			$eot_rule = '';
			$srcs     = array();

			foreach ( array( 'eot', 'woff2', 'woff', 'ttf', 'otf', 'svg' ) as $ext ) {
				$url = isset( $variant['files'][ $ext ] ) ? self::sanitize_font_url( $variant['files'][ $ext ] ) : '';
				if ( '' === $url ) {
					continue;
				}
				if ( 'eot' === $ext ) {
					$eot_rule = "src:url('" . $url . "');";
					$srcs[]   = "url('" . $url . "?#iefix') format('embedded-opentype')";
				} else {
					$srcs[] = "url('" . $url . "') format('" . $formats[ $ext ]['css_format'] . "')";
				}
			}

			if ( empty( $srcs ) ) {
				continue;
			}

			$css .= sprintf(
				"@font-face{font-family:'%s';font-style:%s;font-weight:%d;font-display:swap;%ssrc:%s;}\n",
				esc_attr( $family['css_family'] ),
				$style,
				$weight,
				$eot_rule,
				implode( ',', $srcs )
			);
		}

		return $css;
	}

	/**
	 * Build CSS for the frontend popup using only the selected font family and weights.
	 *
	 * @param string $slug           Selected font slug or 'default'.
	 * @param int    $body_weight    Selected body weight.
	 * @param int    $heading_weight Selected heading weight.
	 * @return string
	 */
	public static function build_frontend_css( $slug, $body_weight = 400, $heading_weight = 700 ) {
		$family         = self::get_family( $slug );
		$body_weight    = self::resolve_weight( $family['slug'], $body_weight );
		$heading_weight = self::resolve_weight( $family['slug'], $heading_weight );
		$medium_weight  = self::resolve_weight( $family['slug'], 500 );

		$weights = array_unique( array( $body_weight, $medium_weight, $heading_weight ) );
		$css     = self::build_font_face_css( $family['slug'], $weights );
		$stack   = self::get_css_stack( $family );

		$css .= sprintf(
			".scp-root, .scp-trigger-wrap { --scp-font-family: %s; --scp-font-body-weight: %d; --scp-font-heading-weight: %d; }\n",
			$stack,
			$body_weight,
			$heading_weight
		);

		return $css;
	}

	/**
	 * Build scoped CSS for the plugin admin UI using the selected admin font family.
	 *
	 * @param string $admin_slug Selected admin font slug or 'default'.
	 * @return string
	 */
	public static function build_admin_ui_css( $admin_slug = 'default' ) {
		$family = self::get_family( $admin_slug );
		$css    = self::build_font_face_css( $family['slug'], array( 400, 500, 700 ) );
		$stack  = self::get_css_stack( $family );
		$css   .= sprintf( ".scp-admin-wrap { --scp-adm-font-family: %s; }\n", $stack );
		return $css;
	}

	/**
	 * Build @font-face CSS for all available fonts in admin preview so live switching works immediately.
	 *
	 * @return string
	 */
	public static function build_admin_preview_css() {
		$css = '';
		foreach ( array_keys( self::get_families() ) as $slug ) {
			$css .= self::build_font_face_css( $slug, array( 400, 500, 700, 800 ) );
		}
		return $css;
	}
}
