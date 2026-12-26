# Changelog

All notable changes to **Smart Coupon Popup for WooCommerce** are documented in this file.

## [1.3.0] - 2026-12-26

### Added
- Official open-source **Vazirmatn** (`FD`, WOFF2, SIL OFL 1.1) as the default Persian font, bundled with `fonts/vazirmatn/OFL.txt`.
- Official `fonts/estedad/OFL.txt` license file for bundled open-source **Estedad**.
- **System / WordPress Default** font stack as the default English/LTR typeface (zero font downloads).
- Dedicated **Fonts** admin tab with a complete **Custom Font Manager** (add, edit, delete custom font families).
- Support for optional `WOFF2`, `WOFF`, `TTF`, `OTF`, `EOT`, and `SVG` files via **WordPress Media Library** upload or **direct URL**.
- Full variant management for **font weight (`100–900`)** and **font style (`normal`, `italic`, `oblique`)** per custom font.
- Separate font assignment dropdowns for the **Admin Panel** and **Frontend Popup** with live preview samples.
- Admin-only `upload_mimes` and `wp_check_filetype_and_ext` support for uploading font files in the Media Library.

### Removed
- Removed all four commercial font families (`Dana`, `IRANSansX`, `IRANYekan`, `Peyda`) for full WordPress.org GPL/OFL compliance.

### Changed
- Updated `languages/smart-coupon-popup-for-woocommerce.pot`, `smart-coupon-popup-for-woocommerce-fa_IR.po`, and `smart-coupon-popup-fa_IR.mo` (743 strings, 100% translated).

## [1.2.0] - 2026-12-26

### Added
- Full WordPress internationalization (i18n) with English source strings under text domain `smart-coupon-popup-for-woocommerce`.
- Complete `languages/` package: `smart-coupon-popup.pot`, `smart-coupon-popup-for-woocommerce-fa_IR.po`, and compiled `smart-coupon-popup-fa_IR.mo` (691 strings, 100% translated and verified).
- Automatic LTR/RTL layout switching and locale-aware digit/percent formatting across PHP, CSS, and JavaScript.
- WordPress.org standard `readme.txt`, GPL-2.0 `LICENSE`, bilingual `README.md` (English) + `README.fa.md` (Persian), and `CHANGELOG.md`.
- Quick **Settings** action link on the WordPress Plugins list screen.
- Three new interactive popup designs: `mystery_vault`, `lucky_envelope`, and `discount_puzzle` (8 designs total).
- Fullscreen responsive Live Preview overlay (Desktop, Tablet `768px`, Mobile `375px`) rendering unsaved changes with zero coupon or cooldown side effects.
- Global appearance customization (`design.appearance`), scoped button CSS isolation, and **Reset Default Appearance** preserving saved text content.
- Hierarchical global + per-design content management with automatic fallback inheritance.

### Fixed
- Fixed UTC vs local timezone mismatch between PHP (`SCP_Visitor_Tracker`, `SCP_Cron`, `SCP_Claim_Manager`, `SCP_Database`) and JavaScript (`Date.now()`) on non-UTC sites such as `Asia/Tehran`.
- Updated `uninstall.php` to also remove `scp_display_reset_at` and visitor user meta (`_scp_last_displayed_at`, `_scp_page_displayed_map`) when opt-in uninstall cleanup is enabled.
- Added spreadsheet formula-injection protection to CSV exports.
- Added `Secure` attribute on HTTPS cookies set from frontend JavaScript.
- Normalized Persian/Arabic digits when parsing Method A discount percentage input in admin settings.
- Replaced HTML string concatenation in admin preview error rendering with safe DOM `textContent`.
- Moved `load_plugin_textdomain()` and default initialization to the `init` hook for WordPress 6.7+ compatibility.
- Respected configured `animation_duration` when closing the popup modal.
- Fixed Persian half-space typo (`پیش‌نمایش پاپ‌آپ`).

## [1.1.0]

### Added
- `wp_scp_visitors` table and `SCP_Visitor_Tracker` for real hourly cooldown scheduling and WP user meta sync.
- Independent configuration for `require_email`, `bind_to_email`, `one_per_email`, `usage_limit`, and `usage_limit_per_user` (including unlimited `0`).
- REST `/display` and AJAX `scp_record_display` endpoints plus optional shortcode cooldown enforcement.
- Admin summary and manual reset for visitor display-cooldown records without deleting claim history.

## [1.0.0]

### Added
- Initial release with 5 interactive popup designs (`lucky_wheel`, `mystery_reveal`, `scratch_card`, `gift_box`, `pick_gift`).
- Light, Dark, and Auto color modes plus 5 local Persian font families.
- Real WooCommerce percentage coupon generation with random selection (specific values or range), max discount cap, and order redemption sync.
- 9-tab admin dashboard, analytics charts, UTF-8 CSV export, WP-Cron maintenance, and WordPress personal data exporter/eraser integration.
