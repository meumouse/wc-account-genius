=== Account Genius for WooCommerce ===
Contributors: meumouse
Tags: woocommerce, my account, customer panel, account page, dashboard
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 3.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Replaces the WooCommerce My Account page with a modern, fully customizable customer panel.

== Description ==

Account Genius rebuilds the WooCommerce My Account page as a fast customer panel built with Vue.js on
top of its own REST API. Render it inside your theme (Classic) or as a standalone screen without the
theme header and footer (Canvas), and restyle every component visually to match your design system.

= Customer panel =

* Dashboard with a welcome message, order statistics, recent orders and shortcuts.
* Orders with filters and pagination, order details with items, totals, addresses, updates and downloads.
* Downloads, addresses (with every checkout field your store uses), account details with profile
  picture, password change and saved payment methods.
* Login, registration and password recovery screens.
* Navigation on phones as a menu button, a bottom bar or scrolling tabs.
* WooCommerce messages shown as toasts, with the position, style and duration you choose.
* WooCommerce Subscriptions in the same design, with every action the customer can take.
* Endpoints of other plugins keep working inside the panel.
* Optional card vault: customers save cards protected by a vault password and fill in the checkout with
  them. Cards are encrypted in the customer's browser and the security code is never saved.

= Visual customizer =

* Presets to start from, then global styles (colors with dark variants, fonts, corners, spacing,
  shadows) and per-component styles (buttons, fields, cards, navigation, tables, badges, notices,
  toasts…).
* Live preview of your real My Account page with sample data, on desktop, tablet and phone, in light
  and dark colors. Click any element in the preview to edit it.
* Undo and redo, export and import between sites, and saved versions you can restore.

= Navigation =

* Reorder, rename, hide and restrict tabs by user role, with Boxicons or your own uploaded icons.
* Content tabs (text, HTML, shortcodes) and link tabs.

= For developers =

* REST API under `account-genius/v1`, documented hooks and JavaScript APIs to add screens, widgets,
  settings fields and styleable components without a build step. See `docs/extending.md` and the
  example add-on in the repository.

== Installation ==

1. Upload the plugin and activate it (WooCommerce must be active).
2. Go to Account Genius → Settings to choose the render mode, arrange the navigation and design the
   panel in Appearance.
3. Enter your license key under Account Genius → License to receive updates.

== Frequently Asked Questions ==

= Does it work with my theme? =

Yes. In Classic mode the panel replaces the My Account content inside your theme and adapts to the
width it gets; in Canvas mode it renders its own screen without the theme header and footer. Full
width mode turns the theme sidebar off on popular themes.

= What happens to plugins that add pages to My Account? =

Their pages keep working: the panel shows the content they render, and they appear in the navigation
automatically.

= I use version 2. Will my settings be kept? =

Yes. Settings, tabs, icons and colors are migrated on the first admin visit after the update, and the
version 2 data is kept untouched so you can roll back.

= Is it translated? =

Account Genius ships Brazilian Portuguese and Spanish translations. Tab labels and content can be
translated with WPML or Polylang.

= Is caching a problem? =

No. The My Account page is excluded from page caching and the panel scripts are excluded from
JavaScript optimizations in the most common cache plugins.

= Does the card vault store card numbers? =

Only encrypted, and only when you turn the Card vault feature on and accept its terms. The number,
the name on the card and the expiry are encrypted in the customer's browser with a key that needs
their vault password and a share the store keeps encrypted; the store can't read them and never
saves the security code. Saving card numbers may still affect your PCI DSS obligations, so ask your
acquirer or payment provider first, and prefer the gateway's own saved cards when it offers them.

== External services ==

This plugin connects to the MeuMouse licensing and distribution service (https://cloud.meumouse.com)
only after a license key is entered, to validate the license and check for updates. It sends the
license key, the site domain and URL, the environment type and the WordPress, PHP and plugin
versions. Terms of use and privacy policy: https://meumouse.com/ (exact links to be confirmed before release).

== Upgrade Notice ==

= 3.0.0 =
A complete rebuild. Requires PHP 8.1 and WordPress 6.8. Your version 2 settings are migrated
automatically and kept for rollback.

== Changelog ==

= 3.0.0 =
* Rebuilt from the ground up: REST API, Vue.js admin and customer panels, Tailwind CSS 4 design tokens.
* New: Canvas and Classic render modes for the customer panel.
* New: on phones, the Canvas dashboard works like an app: tab bar with a "More" sheet, a navigation bar with Back, bottom sheets for menus and screen transitions.
* New: on phones, the Classic panel opens with one compact card (menu, search, notifications), its menu opens as a bottom sheet and the optional tab bar floats above the theme's footer.
* New: visual customizer with presets, live preview, click-to-edit, undo/redo, import/export and saved versions.
* New: login, registration and password recovery screens.
* New: WooCommerce Subscriptions views.
* New: custom icon uploads (SVG sanitized) next to the Boxicons library.
* New: Account Genius block for block themes.
* New: card vault (optional): cards saved in an encrypted vault fill in the checkout card fields.
* New: WPML and Polylang support for tab texts; cache plugin compatibility.
* New: extension APIs for add-ons (PHP hooks and JavaScript).
* New: distribution through the Modular Distribution Service (MDS).
* Version 2 settings are migrated automatically.
* New: dashboard layout for Canvas mode (collapsible sidebar, top bar with search, cart, notifications, light/dark switch and account menu) and a cards layout for Classic mode.
* New: navigation groups, submenus, counters, badges and visibility conditions.
* New: dashboard widgets on a grid with per-widget widths: metrics with trends, spending chart, orders by status, items that need attention, next renewal, buy again.
* New: order list with status tabs, search, period and sort; order progress, shipment tracking and documents.
* New: profile page with signed-in devices and personal data requests.
* New: notifications, Ctrl K search, store announcements and pages built from blocks.
