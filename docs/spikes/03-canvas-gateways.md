# Spike 3 — Canvas template and payment gateways

**Question:** does a Canvas document (no theme header or footer) keep the scripts gateways need on the
"add payment method" endpoint?

## Results

- `template_include` at priority 99 swaps the template on every account page, including block themes
  (checked on Twenty Twenty-Five through WP-CLI). The body gets `ag-panel ag-mode-canvas`.
- `Views/canvas.php` calls `wp_head()`, `wp_body_open()` and `wp_footer()`, so every enqueued script
  and style (gateways, analytics, cache plugins) still prints. Only the theme markup is gone.
- Classic mode short-circuits the `woocommerce_my_account` shortcode with `pre_do_shortcode_tag`, so
  WooCommerce doesn't render its templates before they are thrown away.

Browser check (Chrome, Twenty Twenty-Five): Canvas renders the panel full screen with no theme header,
template parts or footer, while 18 enqueued scripts and the admin bar still print. Classic renders
the panel inside the theme template, between the theme header and footer.

## Pending

The real gateway check (Stripe, Mercado Pago, Pagar.me) on `add-payment-method`. None of them is
installed on the dev site; it has Asaas, Banco Inter and PayPal Store API plugins built for headless
checkout. Phase 5 runs this check, when the `server` renderer exists: `add-payment-method` starts on
that renderer, so the gateway scripts load with the page exactly as they do today.
