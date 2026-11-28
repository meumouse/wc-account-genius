# Compatibility

How Account Genius 3 works with themes and plugins. "Verified" means checked on a real site during
development; "Handled" means code targets it but it was not run against that product yet (please
report problems); "Works as-is" means nothing specific is needed.

## How the panel coexists with the site

- **Classic mode** replaces the output of the `[woocommerce_my_account]` shortcode, so the theme
  header, footer and page template stay. The panel adapts to the width the theme gives it
  (container queries), from a narrow column to the full screen. "Full width" breaks out of the
  content column (`alignfull`) and turns the theme sidebar off where the theme has a filter for it.
- **Canvas mode** renders its own document (with `wp_head()` and `wp_footer()`), without the theme
  header or footer.
- The "Account Genius" block places the panel in a block layout (Site Editor templates).
- Endpoints added by other plugins render their own HTML inside the panel (`server` renderer) until
  an integration renders them in Vue, so their scripts and forms keep working.

## Screens

The Canvas dashboard reads the viewport (sidebar from 1024 px, a rail of icons until 1280 px, a
drawer below 1024 px); everything inside the panel reads the width the panel gets (container
queries), so the Classic panel adapts to the theme column. Checked without horizontal scrolling in
Chrome with emulated viewports: Canvas at 320 px (dashboard, orders, order, account, downloads,
addresses, payment methods), 768 and 1024 px (dashboard, orders, order, account, downloads) and
1280–1440 px; Classic in Twenty Twenty-Five at 375 and 1366 px. Still to check on real devices:
Safari on iOS and Samsung Internet.

## Themes

| Theme | Status | Notes |
|-------|--------|-------|
| Twenty Twenty-Five / block themes | Verified | Classic and Canvas modes, narrow content column and phone widths. |
| Astra | Handled | Sidebar off in full width (`astra_page_layout`). |
| GeneratePress | Handled | Sidebar off in full width (`generate_sidebar_layout`). |
| Kadence | Handled | Full-width layout (`kadence_post_layout`). |
| OceanWP | Handled | Full-width layout (`ocean_post_layout_class`). |
| Neve, Blocksy | Handled | Sidebar position filters. |
| Storefront | Handled | `storefront-full-width-content` body class. |
| Woodmart, Flatsome, Divi, Avada | Works as-is (expected) | Their My Account templates are replaced by the shortcode output; use Canvas mode if the theme adds its own account navigation around it. Theme-specific tweaks can hook `Account_Genius/Integrations/Full_Width_Page`. |

## Plugins

| Plugin | Status | Notes |
|--------|--------|-------|
| WooCommerce (HPOS and legacy storage) | Verified | Orders through the CRUD API only. |
| Brazilian Market on WooCommerce | Verified | CPF/CNPJ and person type fields in the address forms (WooCommerce address fields). |
| Headpress | Verified | Account pages reachable for administrators with `admin_bypass`; customers are sent to the headless front end by Headpress itself. |
| WooCommerce Subscriptions | Handled | Native Vue views (Subscriptions module): list (active / ended), detail with dates, auto-renew toggle, items with switch and remove, notes, downloads, related orders by type, early renewal dialog, gifts (purchaser and recipient) and every customer action Subscriptions offers. Elsewhere: an order's subscriptions, addresses that update subscriptions, saved cards that renew them (deletion moved or refused), notifications and search. Checked with 9.4. |
| WooCommerce Memberships, LearnDash, Dokan and other endpoint plugins | Works as-is | Their endpoints render their HTML inside the panel (`server`). |
| Payment gateways (Stripe, Pagar.me, Mercado Pago…) | Works as-is | "Add payment method" is rendered by WooCommerce (`server`); saved cards are listed and managed by the panel. |
| WPML (+ WooCommerce Multilingual) | Handled | Tab labels, content and link URLs are registered in String Translation; endpoint slugs and the My Account page follow WCML. |
| Polylang (+ Polylang for WooCommerce) | Handled | Tab texts registered with `pll_register_string()`; slugs and pages follow Polylang. |
| WP Rocket | Handled | My Account never cached; panel scripts excluded from combine, defer and delay. |
| LiteSpeed Cache | Handled | No-cache on panel pages; scripts excluded from optimization. |
| WP Super Cache, W3 Total Cache, WP Fastest Cache, Cache Enabler | Handled | `DONOTCACHEPAGE` on panel pages. |
| SiteGround Optimizer, Autoptimize | Handled | Panel scripts excluded from combining and minification. |
| Query Monitor | Verified | No conflicts. |

## Requirements

WordPress 6.8+, WooCommerce 9.0+, PHP 8.1+. The panels need JavaScript modules (all current
browsers).
