# Spike 2 — Router history over My Account endpoints

**Question:** can the customer panel use real URLs (`/my-account/orders/`, `/my-account/view-order/123/`)
with `createWebHistory`, so deep links, reloads and e-mail links keep working?

## Results

- WordPress keeps resolving every WooCommerce endpoint to the account page, and `is_account_page()` is
  true on all of them. The panel mounts on any endpoint URL and the router picks the route from the
  path (checked with WP-CLI, simulating the page query).
- The router base is the page path, sent in the boot payload as `baseUrl`.
- **Finding:** `get_permalink()` / `wc_get_page_permalink()` can't be used for the base. On the dev site,
  the Headpress link rewriter turns the My Account permalink into `https://shop.example/account`.
  Other rewriters (CDN, multilingual and headless plugins) can do the same. `Frontend\Assets::base_path()` builds the path from
  `home_url( get_page_uri() )` instead, with the `Account_Genius/Frontend/Base_Path` filter for edge
  cases.
- Vue Router matches with or without the trailing slash WooCommerce uses.

## Browser check (Chrome, 15/10/2026, Headpress `admin_bypass` turned on for the test only)

- Clicking "Orders" changes the URL to `/my-account/orders/` without a page load (a `window` marker
  survives), and the active nav item follows the route.
- Loading `/my-account/view-order/123/` directly mounts the panel on the `endpoint` route with
  `endpoint = view-order` and `value = 123`.

## Pending

- WPML/Polylang translated endpoint slugs (phase 7). Phase 5 sends the endpoint slugs from
  `WC()->query->get_query_vars()` in the payload instead of hard-coding them.
