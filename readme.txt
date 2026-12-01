=== Account Genius for WooCommerce ===
Contributors: meumouse
Tags: woocommerce, my account, customer panel, account page, dashboard
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 3.0.2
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
only after a license key is entered, to validate the license and check for updates. A key that was
active in version 2 counts as entered: it is activated on the first admin load after the update. It sends the
license key, the site domain and URL, the environment type and the WordPress, PHP and plugin
versions. Terms of use and privacy policy: https://meumouse.com/ (exact links to be confirmed before release).

== Source code ==

The admin and customer panels ship as a compiled Vite build (`app/dist`). Their human-readable source
(Vue and TypeScript in `app/src`) and the build setup are public at
https://github.com/meumouse/wc-account-genius. To rebuild the assets: `npm install`, then
`npm run build:app`.

== Upgrade Notice ==

= 3.0.1 =
The phone number on registration is now a General setting and works without Joinotify. The choice
made in Sign in with WhatsApp is carried over.

= 3.0.0 =
A complete rebuild. Requires PHP 8.1 and WordPress 6.8. Your version 2 settings are migrated
automatically and kept for rollback.

== Changelog ==

= 3.0.2 =
* New: Option to keep the top bar of the Canvas dashboard fixed on phones.
* New: Choice and order of the bottom bar buttons on phones.
* New: Dashboard metric cards as a swipeable carousel on phones.
* Changed: Settings screens, feature dialogs and editor panels open from links in the address bar.
* Changed: Links, buttons and selects of the panel no longer show the theme's focus outline.
* Changed: The panel components of the add-on API drop the Ag prefix (ui.Card, ui.UiNodeRenderer).
* Deprecated: The Ag names of the add-on API components (ui.AgCard, ui.AgNodeRenderer).
* Fixed: Password reset links from the e-mail no longer show as invalid.
* Fixed: The phone top bar no longer covers the start of the page.
* Fixed: The switches of the layout editor show their labels.
* Fixed: The version 2 import notice goes away once the tab icons are reviewed.

= 3.0.1 =
* New: Phone number on registration (required, optional or not asked), without Joinotify.
* Changed: Registration phones must include the country code.
* Changed: The WhatsApp registration setting moved to General.

= 3.0.0 =
* Changed: Rebuilt on a REST API with Vue.js panels and Tailwind CSS 4.
* Changed: Requires PHP 8.1 and WordPress 6.8.
* Changed: Version 2 settings migrate automatically.
* Changed: The panel always replaces My Account.
* Changed: Canvas is the default render mode.
* Changed: Own admin menu with Settings, Tools and License screens.
* Changed: Optional modules moved to a Features screen.
* Changed: Updates delivered through MDS.
* Changed: An active version 2 license is activated on MDS automatically.
* Changed: Default primary color meets WCAG AA contrast.
* Changed: Forms and accessibility follow Modern Web Guidance.
* New: Canvas and Classic render modes.
* New: Dashboard layout for Canvas and cards layout for Classic.
* New: App-like phone layout with tab bar and bottom sheets.
* New: Navigation groups, submenus, counters, badges and visibility conditions.
* New: Editable URL slugs for WooCommerce tabs.
* New: Dashboard widgets on a grid.
* New: Order filters, progress, tracking, documents and invoices.
* New: Custom order status presentation.
* New: Review requests for purchased products.
* New: Profile page with signed-in devices and personal data requests.
* New: Profile pictures converted to AVIF or WebP.
* New: Notifications, Ctrl K search and store announcements.
* New: Pages built from blocks.
* New: WooCommerce Subscriptions views.
* New: Account menu in the site header.
* New: Login, registration and password recovery screens.
* New: Sign in with Google.
* New: Sign in and WhatsApp confirmation through Joinotify.
* New: Visual customizer with presets, live preview and saved versions.
* New: Store brand taken from the site title, tagline, logo and icon.
* New: Custom SVG icon uploads.
* New: Account Genius block for block themes.
* New: Encrypted card vault that fills checkout card fields.
* New: WPML and Polylang support for tab texts.
* New: Cache plugin compatibility.
* New: PHP and JavaScript extension APIs for add-ons.
* New: pt_BR and es_ES translations.
* Security: Security headers on the customer panel.
