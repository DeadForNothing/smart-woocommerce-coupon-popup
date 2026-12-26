# Smart Coupon Popup for WooCommerce

[![WordPress](https://img.shields.io/badge/WordPress-6.2%2B-21759B?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-7.0%E2%80%939.6-96588A?logo=woocommerce&logoColor=white)](https://woocommerce.com/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPL--2.0--or--later-green.svg)](LICENSE)
[![i18n](https://img.shields.io/badge/i18n-EN%20%7C%20FA%20(RTL)-0A7E8C)](languages/)

**Smart Coupon Popup for WooCommerce** is an interactive discount popup plugin that issues **real WooCommerce percentage coupons** (`WC_Coupon`) — with **8 game-style designs**, **independent email & usage restrictions**, **smart hourly cooldown tracking**, **full English (LTR) + Persian (RTL) localization**, and **HPOS compatibility**.

> [مستندات فارسی (Persian Documentation)](README.fa.md)

---

## Features

### 8 Interactive Popup Designs
| Slug | Style | Highlights |
| --- | --- | --- |
| `lucky_wheel` | Lucky Wheel | Dynamic SVG slices from configured values/range, smooth spin, winning slice highlight |
| `mystery_reveal` | Mystery Reveal | Sealed card with reveal animation showing discount & code |
| `scratch_card` | Scratch Card | HTML5 `<canvas>` foil (mouse & touch) + accessible keyboard auto-scratch button |
| `gift_box` | Mystery Gift Box | Ribboned gift box opening animation revealing percentage badge |
| `pick_gift` | Pick a Gift | Three selectable gift cards with randomized percentage reveal |
| `mystery_vault` | Mystery Vault | Metallic vault door with spinning dial unlock animation |
| `lucky_envelope` | Lucky Envelope | Three sealed colorful envelopes revealing a discount voucher |
| `discount_puzzle` | Discount Puzzle | Lightweight 2x2 tile swap puzzle + accessible keyboard auto-complete button |

### Real WooCommerce Coupon Engine
- Two mutually exclusive percentage selection modes:
  - **Method A (`specific`)**: Random pick from an explicit list (e.g. `5, 10, 15, 20, 25`).
  - **Method B (`range`)**: Random integer within `[min, max]` (e.g. `5%` to `30%`).
- Cryptographically random unique codes (`random_int()`) with custom prefix, length (`4–20`), and format (`alphanumeric`, `alphabetic`, `numeric`).
- Full native `WC_Coupon` options: expiry in `wp_timezone()`, minimum spend, individual use, exclude sale items, free shipping, product & category include/exclude lists.
- **Maximum discount cap (`_scp_max_discount_amount`)** enforced on percentage coupons via `woocommerce_coupon_get_discount_amount`.
- **Automatic order sync** for classic checkout, Store API / Block checkout, and order status transitions (HPOS-safe).

### Independent Email & Claim Restrictions
Every restriction operates independently:
- `general.require_email` — Require or skip email collection before issuing a coupon.
- `coupon.bind_to_email` — Lock each coupon to the claiming email (`email_restrictions`).
- `coupon.one_per_email` — Server-side duplicate check using normalized email SHA-256 hash across browsers and devices.
- `coupon.one_per_browser` — Optional cookie-backed browser claim limit.
- `coupon.usage_limit` & `coupon.usage_limit_per_user` — Independent modes: **Unlimited (`0`)**, **Once (`1`)**, or **Custom**.

### Smart Display Cooldown Scheduling
- Tracks **actual visible display timestamps** per visitor (`wp_scp_visitors` + cookie + WP user meta sync for logged-in accounts) using UTC Unix timestamps so PHP and JS agree in every timezone.
- Displaying or dismissing the popup never generates a coupon.
- Claiming a coupon never bypasses an active display cooldown.
- Global (`apply_cooldown_all_pages`) or per-page scope, plus optional cooldown enforcement on manual shortcode triggers (`shortcode_respect_cooldown`).

### Appearance, Themes, Preview & i18n
- **Light**, **Dark**, and **Auto** (`prefers-color-scheme`) modes.
- Full global appearance customization: solid/gradient/image background, custom text/accent/backdrop colors & opacity, button styling & hover colors, radius, shadow, width, padding, spacing, typography, animation style/duration, and close button style/size.
- Scoped button CSS isolation (`.scp-root .scp-modal-dialog button`) prevents theme style bleed.
- Hierarchical global + per-design text overrides with automatic inheritance for empty fields.
- Fullscreen responsive **Live Preview** overlay (Desktop, Tablet `768px`, Mobile `375px`) rendering unsaved form values with zero database or coupon side effects.
- **Bilingual out of the box**: English source strings (`smart-coupon-popup-for-woocommerce`), complete `languages/smart-coupon-popup-for-woocommerce-fa_IR.po` & `.mo`, `languages/smart-coupon-popup-for-woocommerce.pot`, automatic LTR/RTL direction, and locale-aware digits (`20%` vs `۲۰٪`).
- **Accessibility**: Focus trap, `Escape` close, `aria-live` announcements, `prefers-reduced-motion`, and keyboard-accessible alternatives for interactive widgets.

### Open-Source Typography & Custom Font Manager
- **100% GPL/OFL compatible**: All commercial fonts were removed. Includes official **Vazirmatn** (`SIL OFL 1.1`, default for Persian) and **Estedad** (`SIL OFL 1.1`), plus **System / WordPress Default** (default for English/LTR — zero extra font downloads).
- **Custom Fonts tab**: Add, edit, and delete custom font families directly inside the plugin:
  - Upload/select via the **WordPress Media Library** or paste a **direct URL**.
  - Optional format fields: `WOFF2`, `WOFF`, `TTF`, `OTF`, `EOT`, and `SVG` (at least one format per variant is required).
  - Full variant management for **weight (`100–900`)** and **style (`normal`, `italic`, `oblique`)**.
- **Separate font assignment** for the plugin **Admin Panel** and the **Frontend Popup**, with live preview samples.

### Admin Dashboard, Security & Privacy
- 10 admin tabs: Dashboard, General, Popup Design, **Fonts**, Discount Setup, Coupon Limits, Display Rules, Customers & Claims, Statistics, Advanced.
- UTF-8 BOM CSV export with spreadsheet formula-injection protection.
- JSON settings export/import, manual cleanup trigger, visitor cooldown reset, appearance reset (preserves texts), and factory reset.
- Nonce verification, capability checks (`manage_woocommerce` / `manage_options`), prepared SQL statements, salted HMAC-SHA256 hashes, and sliding-window transient rate limiting.
- WordPress Personal Data Exporter & Eraser integration (anonymizes PII while preserving aggregate analytics).
- Quick **Settings** action link on the Plugins screen.

---

## Requirements & Compatibility

- **WordPress**: `6.2+` (tested up to `7.2`)
- **PHP**: `7.4+` (syntax & unit tests verified on `PHP 8.5.5`)
- **WooCommerce**: `7.0+` (declared tested up to `9.6`, `Requires Plugins: woocommerce`)
- **HPOS**: Explicitly declared compatible (`custom_order_tables`)

If WooCommerce is inactive, the plugin safely disables frontend popups and coupon creation and displays an admin notice instead of throwing a fatal error.

---

## Installation

1. Copy the plugin folder into `wp-content/plugins/` (or upload the release `.zip` under **Plugins > Add New > Upload Plugin**).
2. Ensure **WooCommerce** is active.
3. Activate **Smart Coupon Popup for WooCommerce**.
4. Open **Coupon Popup** in the WordPress admin menu (or click **Settings** on the Plugins list).

On activation, the plugin creates `wp_scp_claims`, `wp_scp_events`, and `wp_scp_visitors`, saves default settings in your site's active language, and schedules the hourly `scp_hourly_maintenance` WP-Cron job.

---

## Shortcode Usage

```text
[smart_coupon_popup]
```

Supported attributes:

| Attribute | Default | Values |
| --- | --- | --- |
| `text` | Configured button text | Any text string |
| `style` | `solid` | `solid`, `outline`, `soft` |
| `size` | `md` | `sm`, `md`, `lg` |
| `align` | `center` | `right`, `center`, `left` |
| `bg_color` | `#B93822` | Hex color |
| `text_color` | `#FFFFFF` | Hex color |
| `icon` | `gift` | `gift`, `ticket`, `wheel`, `percent`, `none` |
| `class` | *(empty)* | Space-separated CSS classes |

Example:

```text
[smart_coupon_popup text="Spin for a Discount" style="outline" size="lg" align="center" icon="wheel"]
```

---

## Internationalization (i18n) & Translations

- **Text domain**: `smart-coupon-popup-for-woocommerce`
- **Domain path**: `/languages`
- **Included files**:
  - `languages/smart-coupon-popup-for-woocommerce.pot` — template containing all translatable strings
  - `languages/smart-coupon-popup-for-woocommerce-fa_IR.po` — complete Persian (Iran) translation source
  - `languages/smart-coupon-popup-for-woocommerce-fa_IR.mo` — compiled binary translation loaded automatically on `fa_IR` sites

The text domain is loaded on `init` (priority `0`), compatible with WordPress `6.7+`. Default popup texts are initialized in the active locale when activated or first run.

---

## REST API & AJAX Endpoints

REST namespace: `smart-coupon-popup/v1`

| Method | Route / AJAX Action | Purpose | Auth |
| --- | --- | --- | --- |
| `POST` | `/claim` / `scp_claim_coupon` | Validate & claim random WC coupon | `wp_rest` / `scp_frontend_nonce` + rate limit |
| `POST` | `/event` / `scp_track_event` | Record `impression`, `interaction`, `dismissal` | `wp_rest` / `scp_frontend_nonce` |
| `POST` | `/display` / `scp_record_display` | Record visible popup timestamp for cooldown | `wp_rest` / `scp_frontend_nonce` |
| `GET` | `/admin/claims` | Paginated admin claims query | `manage_woocommerce` / `manage_options` |
| `POST` | `wp_ajax_scp_admin_revoke_claim` | Revoke active claim & trash WC coupon | Admin nonce + capability |
| `POST` | `wp_ajax_scp_admin_preview_html` | Render safe live preview (no side effects) | Admin nonce + capability |

---

## Database & Uninstall Behavior

- **Custom tables**: `wp_scp_claims`, `wp_scp_events`, `wp_scp_visitors`
- **Options**: `scp_settings`, `scp_db_version`, `scp_last_cleanup`, `scp_display_reset_at`
- **User meta**: `_scp_last_displayed_at`, `_scp_page_displayed_map`
- **Coupon meta**: `_scp_generated`, `_scp_popup_design`, `_scp_max_discount_amount`, `_scp_revoked`

Deactivating the plugin only clears the hourly cron event. Uninstalling removes tables, options, user meta, and cron hooks **only** when **Delete all plugin tables and settings on uninstall** is enabled in **Advanced**.

---

## Project Structure

```text
smart-coupon-popup.php        # Main plugin bootstrap & headers
uninstall.php                 # Opt-in uninstall cleanup
readme.txt                    # WordPress.org Plugin Directory readme
README.md / README.fa.md      # English & Persian GitHub docs
CHANGELOG.md                  # Release history
LICENSE                       # GPL-2.0-or-later license text
languages/                    # .pot, fa_IR .po/.mo translations
assets/css/                   # Scoped admin & frontend styles (RTL + LTR)
assets/js/                    # Vanilla JS admin & frontend controllers
fonts/                        # Bundled local Persian font assets
includes/                     # Core classes (DB, settings, engine, tracker, rules, REST, cron, privacy, fonts)
includes/admin/               # Admin controller & 9 tab views
tests/                        # Standalone CLI PHP + SQLite test suite
```

---

## Development & Testing

```bash
# PHP syntax check
find . -name '*.php' -not -path './.git/*' -exec php -l {} \;

# JavaScript syntax check
node --check assets/js/scp-frontend.js
node --check assets/js/scp-admin.js

# Run standalone automated test suite (SQLite-backed wpdb + WC stubs)
php tests/run-tests.php
```

---

## Bundled Open-Source Fonts

All bundled fonts are licensed under **SIL Open Font License 1.1** (fully compatible with public distribution and WordPress.org):

- **Vazirmatn** (`fonts/vazirmatn/`, `OFL.txt`) — default for Persian (`fa_*`)
- **Estedad** (`fonts/estedad/`, `OFL.txt`) — optional open-source Persian font
- **System / WordPress Default** — default for English and other locales

---

## License

Licensed under the [GPL-2.0-or-later](LICENSE) license.
