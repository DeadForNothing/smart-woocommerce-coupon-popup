<?php
/**
 * Font registry and selective CSS loader for local Persian fonts.
 *
 * Inspects and maps the five bundled font families (Dana, Estedad, IRANSansX,
 * IRANYekan, Peyda) with exact file paths, weights, and WOFF2/WOFF support.
 *
 * @package SmartCouponPopup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles custom local font discovery, registration, and minimal loading.
 */
class SCP_Fonts {

	/**
	 * Return full metadata for all five bundled font families.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_families() {
		return array(
			'dana'      => array(
				'slug'        => 'dana',
				'css_family'  => 'SCP-Dana',
				'label'       => 'دانا (Dana FaNum)',
				'description' => 'فونت مدرن با خوانایی بالا و اعداد فارسی توکار',
				'weights'     => array(
					100 => array( 'label' => 'نازک (Thin)', 'woff2' => 'fonts/dana/woff2/w/DanaFaNum-Thin.woff2', 'woff' => 'fonts/dana/woff/w/DanaFaNum-Thin.woff' ),
					200 => array( 'label' => 'خیلی سبک (UltraLight)', 'woff2' => 'fonts/dana/woff2/w/DanaFaNum-UltraLight.woff2', 'woff' => 'fonts/dana/woff/w/DanaFaNum-UltraLight.woff' ),
					300 => array( 'label' => 'سبک (Light)', 'woff2' => 'fonts/dana/woff2/w/DanaFaNum-Light.woff2', 'woff' => 'fonts/dana/woff/w/DanaFaNum-Light.woff' ),
					400 => array( 'label' => 'معمولی (Regular)', 'woff2' => 'fonts/dana/woff2/w/DanaFaNum-Regular.woff2', 'woff' => 'fonts/dana/woff/w/DanaFaNum-Regular.woff' ),
					500 => array( 'label' => 'متوسط (Medium)', 'woff2' => 'fonts/dana/woff2/w/DanaFaNum-Medium.woff2', 'woff' => 'fonts/dana/woff/w/DanaFaNum-Medium.woff' ),
					600 => array( 'label' => 'نیمه‌ضخیم (DemiBold)', 'woff2' => 'fonts/dana/woff2/w/DanaFaNum-DemiBold.woff2', 'woff' => 'fonts/dana/woff/w/DanaFaNum-DemiBold.woff' ),
					700 => array( 'label' => 'ضخیم (Bold)', 'woff2' => 'fonts/dana/woff2/w/DanaFaNum-Bold.woff2', 'woff' => 'fonts/dana/woff/w/DanaFaNum-Bold.woff' ),
					800 => array( 'label' => 'خیلی ضخیم (ExtraBold)', 'woff2' => 'fonts/dana/woff2/w/DanaFaNum-ExtraBold.woff2', 'woff' => 'fonts/dana/woff/w/DanaFaNum-ExtraBold.woff' ),
					900 => array( 'label' => 'سیاه (Black)', 'woff2' => 'fonts/dana/woff2/w/DanaFaNum-Black.woff2', 'woff' => 'fonts/dana/woff/w/DanaFaNum-Black.woff' ),
					950 => array( 'label' => 'فوق‌ضخیم (ExtraBlack)', 'woff2' => 'fonts/dana/woff2/DanaFaNum-ExtraBlack.woff2', 'woff' => 'fonts/dana/woff/DanaFaNum-ExtraBlack.woff' ),
				),
				'formats'     => array( 'woff2', 'woff' ),
			),
			'estedad'   => array(
				'slug'        => 'estedad',
				'css_family'  => 'SCP-Estedad',
				'label'       => 'استعداد (Estedad FD)',
				'description' => 'فونت هندسی و خوش‌تراش با اعداد فارسی و لاتین متعادل',
				'weights'     => array(
					100 => array( 'label' => 'نازک (Thin)', 'woff2' => 'fonts/estedad/woff2/Estedad-FD-Thin.woff2' ),
					200 => array( 'label' => 'خیلی سبک (ExtraLight)', 'woff2' => 'fonts/estedad/woff2/Estedad-FD-ExtraLight.woff2' ),
					300 => array( 'label' => 'سبک (Light)', 'woff2' => 'fonts/estedad/woff2/Estedad-FD-Light.woff2' ),
					400 => array( 'label' => 'معمولی (Regular)', 'woff2' => 'fonts/estedad/woff2/Estedad-FD-Regular.woff2' ),
					500 => array( 'label' => 'متوسط (Medium)', 'woff2' => 'fonts/estedad/woff2/Estedad-FD-Medium.woff2' ),
					600 => array( 'label' => 'نیمه‌ضخیم (SemiBold)', 'woff2' => 'fonts/estedad/woff2/Estedad-FD-SemiBold.woff2' ),
					700 => array( 'label' => 'ضخیم (Bold)', 'woff2' => 'fonts/estedad/woff2/Estedad-FD-Bold.woff2' ),
					800 => array( 'label' => 'خیلی ضخیم (ExtraBold)', 'woff2' => 'fonts/estedad/woff2/Estedad-FD-ExtraBold.woff2' ),
					900 => array( 'label' => 'سیاه (Black)', 'woff2' => 'fonts/estedad/woff2/Estedad-FD-Black.woff2' ),
				),
				'formats'     => array( 'woff2' ),
			),
			'irsansx'   => array(
				'slug'        => 'irsansx',
				'css_family'  => 'SCP-IRANSansX',
				'label'       => 'ایران‌سنس X (IRANSansX FaNum)',
				'description' => 'استاندارد رابط کاربری فارسی برای متن‌ها و فرم‌ها',
				'weights'     => array(
					100 => array( 'label' => 'نازک (Thin)', 'woff2' => 'fonts/irsansx/Woff2/IRANSansXFaNum-ThinD4.woff2', 'woff' => 'fonts/irsansx/Woff/IRANSansXFaNum-ThinD4.woff' ),
					200 => array( 'label' => 'خیلی سبک (UltraLight)', 'woff2' => 'fonts/irsansx/Woff2/IRANSansXFaNum-UltraLightD4.woff2', 'woff' => 'fonts/irsansx/Woff/IRANSansXFaNum-UltraLightD4.woff' ),
					300 => array( 'label' => 'سبک (Light)', 'woff2' => 'fonts/irsansx/Woff2/IRANSansXFaNum-LightD4.woff2', 'woff' => 'fonts/irsansx/Woff/IRANSansXFaNum-LightD4.woff' ),
					400 => array( 'label' => 'معمولی (Regular)', 'woff2' => 'fonts/irsansx/Woff2/IRANSansXFaNum-RegularD4.woff2', 'woff' => 'fonts/irsansx/Woff/IRANSansXFaNum-RegularD4.woff' ),
					500 => array( 'label' => 'متوسط (Medium)', 'woff2' => 'fonts/irsansx/Woff2/IRANSansXFaNum-MediumD4.woff2', 'woff' => 'fonts/irsansx/Woff/IRANSansXFaNum-MediumD4.woff' ),
					600 => array( 'label' => 'نیمه‌ضخیم (DemiBold)', 'woff2' => 'fonts/irsansx/Woff2/IRANSansXFaNum-DemiBoldD4.woff2', 'woff' => 'fonts/irsansx/Woff/IRANSansXFaNum-DemiBoldD4.woff' ),
					700 => array( 'label' => 'ضخیم (Bold)', 'woff2' => 'fonts/irsansx/Woff2/IRANSansXFaNum-BoldD4.woff2', 'woff' => 'fonts/irsansx/Woff/IRANSansXFaNum-BoldD4.woff' ),
					800 => array( 'label' => 'خیلی ضخیم (ExtraBold)', 'woff2' => 'fonts/irsansx/Woff2/IRANSansXFaNum-ExtraBoldD4.woff2', 'woff' => 'fonts/irsansx/Woff/IRANSansXFaNum-ExtraBoldD4.woff' ),
					900 => array( 'label' => 'سیاه (Black)', 'woff2' => 'fonts/irsansx/Woff2/IRANSansXFaNum-BlackD4.woff2', 'woff' => 'fonts/irsansx/Woff/IRANSansXFaNum-BlackD4.woff' ),
					950 => array( 'label' => 'فوق‌ضخیم (ExtraBlack)', 'woff2' => 'fonts/irsansx/Woff2/IRANSansXFaNum-ExtraBlackD4.woff2', 'woff' => 'fonts/irsansx/Woff/IRANSansXFaNum-ExtraBlackD4.woff' ),
				),
				'formats'     => array( 'woff2', 'woff' ),
			),
			'iryekan'   => array(
				'slug'        => 'iryekan',
				'css_family'  => 'SCP-IRANYekan',
				'label'       => 'ایران‌یکان (IRANYekan FaNum)',
				'description' => 'فونت متقارن و تمیز مناسب فروشگاه‌های اینترنتی',
				'weights'     => array(
					100 => array( 'label' => 'نازک (Thin)', 'woff' => 'fonts/iryekan/woff/iranyekanwebthinfanum.woff' ),
					300 => array( 'label' => 'سبک (Light)', 'woff' => 'fonts/iryekan/woff/iranyekanweblightfanum.woff' ),
					400 => array( 'label' => 'معمولی (Regular)', 'woff' => 'fonts/iryekan/woff/iranyekanwebregularfanum.woff' ),
					500 => array( 'label' => 'متوسط (Medium)', 'woff' => 'fonts/iryekan/woff/iranyekanwebmediumfanum.woff' ),
					700 => array( 'label' => 'ضخیم (Bold)', 'woff' => 'fonts/iryekan/woff/iranyekanwebboldfanum.woff' ),
					800 => array( 'label' => 'خیلی ضخیم (ExtraBold)', 'woff' => 'fonts/iryekan/woff/iranyekanwebextraboldfanum.woff' ),
					900 => array( 'label' => 'سیاه (Black)', 'woff' => 'fonts/iryekan/woff/iranyekanwebblackfanum.woff' ),
					950 => array( 'label' => 'فوق‌ضخیم (ExtraBlack)', 'woff' => 'fonts/iryekan/woff/iranyekanwebextrablackfanum.woff' ),
				),
				'formats'     => array( 'woff' ),
			),
			'peyda'     => array(
				'slug'        => 'peyda',
				'css_family'  => 'SCP-Peyda',
				'label'       => 'پیدا (PeydaWeb)',
				'description' => 'فونت نمایشی و تیترپسند با شخصیت متمایز',
				'weights'     => array(
					100 => array( 'label' => 'نازک (Thin)', 'woff2' => 'fonts/peyda/woff2/PeydaWeb-Thin.woff2', 'woff' => 'fonts/peyda/woff/PeydaWeb-Thin.woff' ),
					200 => array( 'label' => 'خیلی سبک (ExtraLight)', 'woff2' => 'fonts/peyda/woff2/peydaWeb-extralight.woff2', 'woff' => 'fonts/peyda/woff/peydaWeb-extralight.woff' ),
					300 => array( 'label' => 'سبک (Light)', 'woff2' => 'fonts/peyda/woff2/peydaWeb-light.woff2', 'woff' => 'fonts/peyda/woff/peydaWeb-light.woff' ),
					400 => array( 'label' => 'معمولی (Regular)', 'woff2' => 'fonts/peyda/woff2/PeydaWeb-Regular.woff2', 'woff' => 'fonts/peyda/woff/PeydaWeb-Regular.woff' ),
					500 => array( 'label' => 'متوسط (Medium)', 'woff2' => 'fonts/peyda/woff2/PeydaWeb-Medium.woff2', 'woff' => 'fonts/peyda/woff/PeydaWeb-Medium.woff' ),
					600 => array( 'label' => 'نیمه‌ضخیم (SemiBold)', 'woff2' => 'fonts/peyda/woff2/PeydaWeb-SemiBold.woff2', 'woff' => 'fonts/peyda/woff/PeydaWeb-SemiBold.woff' ),
					700 => array( 'label' => 'ضخیم (Bold)', 'woff2' => 'fonts/peyda/woff2/PeydaWeb-Bold.woff2', 'woff' => 'fonts/peyda/woff/PeydaWeb-Bold.woff' ),
					800 => array( 'label' => 'خیلی ضخیم (ExtraBold)', 'woff2' => 'fonts/peyda/woff2/PeydaWeb-ExtraBold.woff2', 'woff' => 'fonts/peyda/woff/PeydaWeb-ExtraBold.woff' ),
					900 => array( 'label' => 'سیاه (Black)', 'woff2' => 'fonts/peyda/woff2/PeydaWeb-Black.woff2', 'woff' => 'fonts/peyda/woff/PeydaWeb-Black.woff' ),
				),
				'formats'     => array( 'woff2', 'woff' ),
			),
		);
	}

	/**
	 * Get a single font family definition safely.
	 *
	 * @param string $slug Font slug.
	 * @return array<string, mixed>
	 */
	public static function get_family( $slug ) {
		$families = self::get_families();
		return isset( $families[ $slug ] ) ? $families[ $slug ] : $families['dana'];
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
		$weights = array_keys( $family['weights'] );
		$weight  = (int) $weight;

		if ( in_array( $weight, $weights, true ) ) {
			return $weight;
		}

		$closest = $weights[0];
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
	 * Build @font-face CSS rules ONLY for the requested font family and weights.
	 *
	 * Passing specific weights ensures browsers only declare and fetch needed faces,
	 * avoiding unnecessary font asset loads.
	 *
	 * @param string     $slug    Font family slug.
	 * @param array<int> $weights Optional subset of weights to declare. Empty loads all weights for that family.
	 * @return string
	 */
	public static function build_font_face_css( $slug, $weights = array() ) {
		$family = self::get_family( $slug );
		$css    = '';
		$base   = trailingslashit( SCP_PLUGIN_URL );

		$target_weights = empty( $weights ) ? array_keys( $family['weights'] ) : array_unique( array_map( 'intval', $weights ) );

		foreach ( $target_weights as $weight ) {
			$resolved = self::resolve_weight( $slug, $weight );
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
	 * Build CSS for the frontend popup using only the selected body and heading weights.
	 *
	 * @param string $slug           Selected font slug.
	 * @param int    $body_weight    Selected body weight.
	 * @param int    $heading_weight Selected heading weight.
	 * @return string
	 */
	public static function build_frontend_css( $slug, $body_weight = 400, $heading_weight = 700 ) {
		$family         = self::get_family( $slug );
		$body_weight    = self::resolve_weight( $slug, $body_weight );
		$heading_weight = self::resolve_weight( $slug, $heading_weight );
		$medium_weight  = self::resolve_weight( $slug, 500 );

		$weights = array_unique( array( $body_weight, $medium_weight, $heading_weight ) );
		$css     = self::build_font_face_css( $slug, $weights );

		$css .= sprintf(
			".scp-root, .scp-trigger-wrap { --scp-font-family: '%s', Tahoma, sans-serif; --scp-font-body-weight: %d; --scp-font-heading-weight: %d; }\n",
			esc_attr( $family['css_family'] ),
			$body_weight,
			$heading_weight
		);

		return $css;
	}

	/**
	 * Build @font-face CSS for all 5 fonts in admin preview so live font switching works immediately.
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
