=== Smart Coupon Popup for WooCommerce ===
Contributors: realbroken
Tags: woocommerce, coupon, popup, spin wheel, discount
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Interactive WooCommerce popups issuing real random percentage coupons with 8 designs, smart cooldowns, custom fonts, and full RTL/LTR support.

== Description ==

**Smart Coupon Popup for WooCommerce** helps store owners convert visitors and guest shoppers with interactive discount popups that generate **real WooCommerce coupons** (`WC_Coupon`) instead of fake front-end codes.

It works out of the box in **English (LTR)** and **Persian (RTL)**, includes complete `fa_IR` translations (`languages/smart-coupon-popup-for-woocommerce-fa_IR.po` / `.mo`) plus a `.pot` template for adding more languages, and declares compatibility with **WooCommerce High-Performance Order Storage (HPOS)**.

= Key Features =

* **8 Interactive Popup Designs**
  1. Lucky Wheel (`lucky_wheel`) with dynamic SVG slices
  2. Mystery Reveal (`mystery_reveal`)
  3. Scratch Card (`scratch_card`) with HTML5 canvas + keyboard auto-scratch accessibility
  4. Mystery Gift Box (`gift_box`)
  5. Pick a Gift (`pick_gift`)
  6. Mystery Vault (`mystery_vault`)
  7. Lucky Envelope (`lucky_envelope`)
  8. Discount Puzzle (`discount_puzzle`) with touch & keyboard auto-complete accessibility
* **Real WooCommerce Percentage Coupons**
  * Choose between **Specific values** (e.g. `5, 10, 15, 20, 25`) or a **Min/Max range** (e.g. `5%` to `30%`).
  * Custom prefix, random code length (`4–20`), and character set (`alphanumeric`, `alphabetic`, `numeric`).
  * Supports minimum cart spend, maximum discount cap (`_scp_max_discount_amount`), individual use, exclude sale items, free shipping, and product/category include/exclude rules.
  * Automatic order redemption tracking on classic checkout and Store API / Block checkout.
* **Independent Email & Coupon Restriction Controls**
  * `require_email`: Require or skip email collection before issuing a coupon.
  * `bind_to_email`: Optionally lock each coupon to the claiming email (`email_restrictions`).
  * `one_per_email`: Server-side duplicate claim prevention using normalized email hashes across browsers and devices.
  * `one_per_browser`: Optional cookie-backed browser claim limit.
  * `usage_limit` & `usage_limit_per_user`: Independent modes for unlimited (`0`), once (`1`), or custom count.
* **Smart Display Cooldown Scheduling**
  * Tracks actual visible popup display timestamps per visitor (`wp_scp_visitors` + cookie + WP user meta sync for logged-in users).
  * Dismissing the popup never creates a coupon, and claiming a coupon never bypasses the active cooldown.
  * Global or per-page cooldown scope, plus optional cooldown enforcement on manual shortcode buttons.
* **Full Appearance Customization & Live Safe Preview**
  * Light, Dark, and Auto (`prefers-color-scheme`) modes.
  * Customize backgrounds (solid, gradient, image), colors, backdrop opacity, buttons, border radius, shadows, spacing, typography, animation style/duration, and close button style/size.
  * Scoped button CSS isolation to prevent theme style conflicts.
  * Hierarchical global + per-design text overrides with automatic inheritance.
  * Fullscreen responsive preview (Desktop, Tablet, Mobile) without creating real coupons or triggering cooldowns.
* **100% GPL/OFL-Compatible Typography & Custom Font Manager**
  * Built-in open-source Persian fonts: **Vazirmatn** (default for Persian) and **Estedad** — both SIL Open Font License 1.1 with bundled `OFL.txt` files.
  * **System / WordPress Default** font stack (default for English / LTR — zero font downloads).
  * Built-in **Custom Fonts** tab: add custom font families via **WordPress Media Library upload** or **direct URL** supporting optional `WOFF2`, `WOFF`, `TTF`, `OTF`, `EOT`, and `SVG` files, with full weight (`100–900`) and style (`normal`, `italic`, `oblique`) management.
  * Assign fonts **separately** for the plugin **Admin Panel** and the **Frontend Popup**.
* **Admin Dashboard, Claims, Analytics & Privacy**
  * 10 dedicated admin tabs with real database metrics, daily bar chart, monthly summary, design comparison, claim filtering, manual revocation, UTF-8 CSV export (with formula-injection protection), and JSON settings import/export.
  * Built-in WordPress Personal Data Exporter and Eraser integration (anonymizes PII while preserving aggregate stats).
  * Hourly WP-Cron expiry sync and optional cleanup of expired unused coupons (used coupons are protected by default).
* **Shortcode Support**
  * Place `[smart_coupon_popup]` anywhere in Gutenberg, Elementor, or classic editor.
  * Customizable attributes: `text`, `style` (`solid`, `outline`, `soft`), `size` (`sm`, `md`, `lg`), `align` (`right`, `center`, `left`), `bg_color`, `text_color`, `icon` (`gift`, `ticket`, `wheel`, `percent`, `none`), and `class`.
* **Internationalization & Accessibility**
  * English source strings with text domain `smart-coupon-popup-for-woocommerce`.
  * Complete Persian (`fa_IR`) `.po`/`.mo` translation included.
  * Automatic RTL/LTR direction handling for both admin and storefront popups.
  * Focus trap, Escape key dismissal, `prefers-reduced-motion`, and accessible keyboard alternatives for interactive widgets.

= Bundled Open-Source Font Licenses =

All commercial/proprietary fonts have been removed. Only open-source SIL Open Font License 1.1 fonts are bundled:

* **Vazirmatn** (`fonts/vazirmatn/`, SIL OFL 1.1 — Copyright The Vazirmatn Project Authors)
* **Estedad** (`fonts/estedad/`, SIL OFL 1.1 — Copyright The Estedad Project Authors)

= Source Code & Bug Reports =

Development, issue tracking, and contributions are hosted on GitHub:
https://github.com/DeadForNothing/smart-woocommerce-coupon-popup

== Installation ==

1. Upload the `smart-woocommerce-coupon-popup` folder to `/wp-content/plugins/`, or upload the `.zip` archive via **Plugins > Add New > Upload Plugin**.
2. Make sure **WooCommerce** is installed and activated.
3. Activate **Smart Coupon Popup for WooCommerce**. On activation, the plugin creates `wp_scp_claims`, `wp_scp_events`, and `wp_scp_visitors`, initializes default settings in your site locale, and schedules the hourly `scp_hourly_maintenance` event.
4. Go to **Coupon Popup** in the WordPress admin menu (or click **Settings** on the Plugins screen) to choose your popup design, discount rules, coupon limits, and display schedule.

== Frequently Asked Questions ==

= Does this plugin work without WooCommerce? =
If WooCommerce is inactive, the plugin safely pauses frontend popups and coupon generation and displays an admin notice instead of triggering a fatal error.

= Are the generated coupon codes real WooCommerce coupons? =
Yes. Every claim creates a native `WC_Coupon` post with `discount_type = percent`, expiration timestamp in your WordPress timezone, and all configured restrictions.

= Is it compatible with WooCommerce HPOS? =
Yes. HPOS compatibility (`custom_order_tables`) is explicitly declared via `Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility()`.

= Can visitors claim coupons without entering an email address? =
Yes. Set **Require customer email** to **No** under **Coupon Limits**. No email restriction will be added to the generated coupon.

= Does it support both English and Persian? =
Yes. All plugin strings are internationalized under the `smart-coupon-popup-for-woocommerce` text domain. The admin UI and popups switch between LTR and RTL automatically based on your WordPress site language, and complete `fa_IR` `.po`/`.mo` files are included in `languages/`.

= What happens when I deactivate or uninstall the plugin? =
Deactivating only unschedules the hourly maintenance cron event and preserves all settings, coupons, and history. Uninstalling deletes plugin tables, options (`scp_settings`, `scp_db_version`, `scp_last_cleanup`, `scp_display_reset_at`), visitor user meta, and cron hooks **only** if **Delete all plugin tables and settings on uninstall** is explicitly enabled in **Advanced**.

== Screenshots ==

1. Admin Dashboard with real-time campaign KPIs and recent claims.
2. Popup Design tab with 8 interactive styles, global appearance controls, and per-design text overrides.
3. Fullscreen responsive Live Preview overlay (Desktop, Tablet, Mobile).
4. Independent coupon limits and email restriction settings.
5. Smart hourly display cooldown scheduling and shortcode configuration.
6. Customer claims table with search, filters, manual revocation, and CSV export.

== Changelog ==

= 1.3.0 =
* Removed all commercial font bundles (`Dana`, `IRANSansX`, `IRANYekan`, `Peyda`) for full WordPress.org GPL/OFL compatibility.
* Added open-source **Vazirmatn** (FD, WOFF2, SIL OFL 1.1) as the default Persian font, kept open-source **Estedad** (SIL OFL 1.1), and added **System / WordPress Default** as the default English font.
* Added dedicated **Fonts** admin tab with a full **Custom Font Manager**: add/edit/delete custom font families via **WordPress Media Library** upload or **direct URL**, optional `WOFF2`/`WOFF`/`TTF`/`OTF`/`EOT`/`SVG` format support, and multiple variants (weight `100–900` and style `normal`/`italic`/`oblique`).
* Added separate font assignment selectors for the plugin **Admin Panel** and **Frontend Popup** with live preview samples.
* Updated `languages/smart-coupon-popup-for-woocommerce.pot`, `smart-coupon-popup-for-woocommerce-fa_IR.po`, and `.mo` (743 strings, 100% translated).

= 1.2.0 =
* Added full WordPress internationalization (i18n) with English source strings, `languages/smart-coupon-popup-for-woocommerce.pot`, and complete Persian (`fa_IR`) `.po`/`.mo` translations.
* Added automatic LTR/RTL layout switching and locale-aware digits/percent formatting across PHP, CSS, and JavaScript.
* Fixed UTC vs local timezone mismatch in visitor cooldown tracking, expiry comparisons, cron cleanup cutoffs, and stats queries.
* Updated `uninstall.php` to also remove `scp_display_reset_at` and visitor display user meta when full cleanup is enabled.
* Added Settings quick action link on the Plugins screen, CSV formula-injection escaping, HTTPS `Secure` flag on JS cookies, Persian digit normalization in discount setup, and DOM-safe preview error rendering.
* Added 3 interactive popup styles (`mystery_vault`, `lucky_envelope`, `discount_puzzle`) for 8 total designs.
* Added fullscreen responsive live preview overlay with unsaved-form rendering and zero side effects.
* Added global appearance customization, scoped button CSS isolation, and hierarchical per-design content inheritance.

= 1.1.0 =
* Added `wp_scp_visitors` table and `SCP_Visitor_Tracker` for real hourly cooldown scheduling and logged-in user meta sync.
* Decoupled `require_email`, `bind_to_email`, `one_per_email`, `usage_limit`, and `usage_limit_per_user` (including unlimited `0`).
* Added REST `/display` and AJAX `scp_record_display` endpoints plus optional shortcode cooldown enforcement.
* Added manual reset for visitor display-cooldown records without deleting claim history.

= 1.0.0 =
* Initial release with 5 interactive popup designs, light/dark/auto themes, local Persian fonts, native WooCommerce percentage coupon generation, live preview, analytics dashboard, CSV export, cron cleanup, and WordPress privacy exporter/eraser integration.

== Upgrade Notice ==

= 1.3.0 =
Replaces commercial fonts with open-source Vazirmatn (default for Persian) and WordPress System font (default for English), and adds a full Custom Fonts Manager supporting Media Library uploads and direct URLs for WOFF2, WOFF, TTF, OTF, EOT, and SVG.

= 1.2.0 =
Adds full English/Persian i18n, automatic RTL/LTR support, timezone/cooldown accuracy fixes, 3 new interactive popup designs, fullscreen live preview, and comprehensive appearance customization.
