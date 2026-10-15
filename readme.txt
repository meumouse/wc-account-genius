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

== External services ==

This plugin connects to the MeuMouse licensing and distribution service (https://cloud.meumouse.com)
only after a license key is entered, to validate the license and check for updates. It sends the
license key, the site domain and URL, the environment type and the WordPress, PHP and plugin
versions. Terms of use and privacy policy: https://meumouse.com/ (exact links to be confirmed before release).

== Changelog ==

= 3.0.0 =
* Rebuilt from the ground up: REST API, Vue.js admin and customer panels, Tailwind CSS 4 design tokens.
* New: Canvas and Classic render modes for the customer panel.
* New: distribution through the Modular Distribution Service (MDS).
