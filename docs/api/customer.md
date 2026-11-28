# Customer API — `account-genius/v1`

Routes used by the customer panel. Authentication is the WordPress cookie plus the REST nonce
(`X-WP-Nonce`, printed with the panel as `accountGeniusCustomer.nonce`). Every response is
`Cache-Control: no-store, private` and `X-Robots-Tag: noindex`. Response schemas are served by
`OPTIONS /wp-json/account-genius/v1/<route>`.

Errors are `WP_Error` JSON: `{ code, message, data: { status, fields? } }`. Validation errors are
`422 account_genius_validation_failed` with `data.fields` (field key → message). Objects of other
customers answer `404 account_genius_not_found`, never `403`.

## Shared shapes

| Shape | Fields |
|---|---|
| money | `{ amount: number, formatted: string }` (store currency format, plain text) |
| date | `{ iso: string, formatted: string } \| null` (site date format) |
| status | `{ key, label, tone }`, tone ∈ neutral, success, info, warning, danger (`Account_Genius/Customer/Status_Tone`) |

## Panel

| Method | Route | Scope | Notes |
|---|---|---|---|
| GET | `/customer/bootstrap` | public | Boot payload: `user` (null for visitors), `navigation` (items with `path`, `url`, `renderer`: vue / server / link, `group` (title of the group), `parent` (submenu), `badge`, `count` (counter source), `highlight`), `endpoints` (WooCommerce slugs), `modules` (public settings), `layout`, `icons` (render data keyed like `iconKey()`), `auth` (visitors), `notices` (queued WooCommerce notices), `store`, `urls`. Filter: `Account_Genius/Customer/Boot_Payload`. |
| GET | `/customer/navigation/counts` | customer | `{ counts: { [source]: int } }`: values of the counters the user's navigation shows (only those sources are computed). Sources: `Account_Genius/Navigation/Count_Sources`. |
| GET | `/customer/dashboard` | customer | `buy_again: [{ id, name, url, image, price, add_to_cart_url }]` (products of paid orders, 8 at most) and `{ stats: { orders, total_spent: money, downloads, pending_payment, subscriptions? (WooCommerce Subscriptions), trends: { orders, spent } }, spending: [{ month, label, total, formatted, orders }] (12 months, paid orders), spending_total: money, status_breakdown: [status + count], attention: [{ id, type, tone, title, text, action: { label, url } }] (unpaid orders, expiring cards, missing billing address, subscriptions on hold), next_renewal: { id, number, name, date, days, total, url } \| null, recent_orders: OrderSummary[] }`. A trend is `{ current, previous, change }` (last 30 days against the 30 before; `change` in percent, null without a base). Aggregates are cached per customer until one of their orders or payment methods changes. Filter: `Account_Genius/Customer/Dashboard`. |
| GET | `/customer/orders` | customer | `page`, `per_page` (≤ 50), `status` (one or several, comma-separated), `search` (order number or product name, matched in PHP over the newest 500 orders), `period` (`30d`, `90d`, `1y`), `order` (`desc`, `asc`). Returns `OrderSummary[]` with `X-WP-Total` / `X-WP-TotalPages`. Honors `woocommerce_my_account_my_orders_query`. |
| GET | `/customer/orders/statuses` | customer | `{ statuses: [status + count], total }`: the tabs of the order list (from the cached dashboard aggregates). |
| GET | `/customer/orders/{id}` | customer | Order: summary + `items`, `totals`, `payment_method`, `customer_note`, `billing_address` / `shipping_address` (lines), `notes`, `downloads`, `tracker` (`state`: active, completed, cancelled, refunded, failed; `steps`: key, label, date, done — filter `Account_Genius/Orders/Tracker`), `tracking` (carrier, number, url, date — WooCommerce Shipment Tracking and `Account_Genius/Orders/Tracking`), `documents` (label, url — `Account_Genius/Orders/Documents`), `invoices` (id, title, description, date, reference: { label, value } \| null, documents: [{ label, url }] — `Account_Genius/Orders/Invoices`). |
| GET | `/customer/downloads` | customer | `Download[]`: `{ id, product: { id, name, url }, name, url, order_id, remaining, expires }` |
| GET | `/customer/addresses` | customer | `{ billing: { type, title, lines }, shipping?: … }` (shipping only when the store ships to an address). |
| GET | `/customer/addresses/{billing\|shipping}` | customer | `country` (optional) builds the fields for another country. Returns `{ type, country, fields: [{ key, label, type, required, placeholder, autocomplete, width, options, value, reload }] }`. Fields come from `WC_Countries::get_address_fields()` (plugins' fields included). |
| PUT | `/customer/addresses/{billing\|shipping}` | customer | Body: values by field key. WooCommerce validation and hooks (`woocommerce_after_save_address_validation`, `woocommerce_customer_save_address`). Rate limit 30 / 10 min. |
| GET | `/customer/account` | customer | `{ first_name, last_name, display_name, email, phone (billing), registered }` |
| GET | `/customer/notifications` | customer | `{ items: [{ id, type, title, text, url, icon, tone, read, date: { iso, formatted, relative } }], unread }`, newest first (50 kept per customer, user meta). Sources: order status changes, notes to the customer, `do_action( 'Account_Genius/Notifications/Push', $user_id, $notification )`. Off with General → `notifications`. |
| POST | `/customer/notifications/read` | customer | `id` marks one notification as read; no id marks all. Returns the list. |
| GET | `/customer/search` | customer | `q` (2 to 100 characters): `{ orders: OrderSummary[] (5), downloads: Download[] (5) }` for the command palette. Rate limited (120/hour). |
| GET | `/customer/sessions` | customer | `{ sessions: [{ id, current, login, expires, ip (masked), browser, os, device }] }`, the current session first. Off with General → `show_sessions`. |
| DELETE | `/customer/sessions` | customer | Signs out every other device: `{ closed, sessions }`. Rate limited (10/hour). |
| POST | `/customer/privacy/{export\|erase}` | customer | Creates a WordPress personal data request and sends the confirmation e-mail: `{ sent, type }`; 409 when one is already waiting, 403 when the General setting (`privacy_export`, `privacy_erasure`) is off. Rate limited (3/hour). |
| PUT | `/customer/account` | customer | Same fields + `current_password`, `new_password`. Returns the details + `password_changed` (reload the page after a change: the cookie was renewed). Hooks: `woocommerce_save_account_details_errors`, `woocommerce_save_account_details`. Rate limit 10 / 10 min. |
| POST | `/customer/avatar` | customer | Multipart `file` (JPG, PNG, GIF, WebP, size from the avatar settings). Returns `{ url }`. 403 when the module is off. Rate limit 10 / hour. |
| DELETE | `/customer/avatar` | customer | Removes the picture. Returns `{ url }` (default avatar). |
| GET | `/customer/payment-methods` | customer | `{ methods: [{ id, type, gateway, label, brand, last4, expires, is_default }], can_add, add_url }` |
| DELETE | `/customer/payment-methods/{id}` | customer | Returns the remaining methods. Rate limit 20 / 10 min. |
| POST | `/customer/payment-methods/{id}/default` | customer | Returns the methods. |
| GET | `/customer/tabs/{id}` | customer | Content and sections tabs: `{ id, label, type: content \| sections, html (content tabs, shortcodes rendered), sections (blocks: text with `html`, cards, faq, cta, links), icons }`. 404 for tabs the user can't see. |
| GET | `/customer/subscriptions` | customer | Subscriptions module (WooCommerce Subscriptions): `[{ id, number, status, total, recurring, start, next_payment, end, item_count, actions }]`. |
| GET | `/customer/subscriptions/{id}` | customer | Summary plus `items`, `totals`, `payment_method`, `billing_address`, `shipping_address`, `related_orders` (order list shape). 404 for subscriptions of other users. |

Order actions (`actions: [{ id, label, url }]`) are the URLs WooCommerce builds
(`wc_get_account_orders_actions()`: pay, cancel…, plus `order-again` for completed orders), nonces
included: the panel follows them with a full page load. Subscription actions work the same way
(`wcs_get_all_user_actions_for_subscription()`: cancel, suspend, reactivate, renew early, change
payment method); WooCommerce Subscriptions processes them and redirects back with a notice.

### WhatsApp number (module `whatsapp_login`)

| Method | Route | Body | Notes |
|---|---|---|---|
| POST | `/customer/whatsapp/code` | `phone` | Sends a code (Joinotify) to confirm a number of the customer: their current one or a new one. 422 when invalid or another account uses it, 429 within 60 s of the last code or after 5 / hour per customer. |
| POST | `/customer/whatsapp/confirm` | `phone`, `code` | Saves the number (`billing_phone`, `joinotify_user_phone`) and marks it confirmed (`account_genius_whatsapp_verified`). Returns `{ number, verified, verified_at }`. 422 on a wrong code. |

GET `/customer/account` carries the same `whatsapp` state. A confirmation counts while the stored number is still the confirmed one; signing in with a WhatsApp code also confirms the number.

## Authentication

Auth routes require the REST nonce even for visitors (login CSRF), are never cached and are rate
limited per IP and per account.

| Method | Route | Body | Notes |
|---|---|---|---|
| POST | `/auth/login` | `login`, `password`, `remember` | Username or e-mail. `woocommerce_process_login_errors` and `authenticate` filters apply. 401 on bad credentials, 429 after 10 / 5 min per IP or 5 / 15 min per account. Reload the page on success. |
| POST | `/auth/register` | `email`, `username`, `password` (+ `phone`, `marketing_consent` with module `whatsapp_login`) | Follows the WooCommerce registration settings (generated username / password) and `wc_create_new_customer()`. With `whatsapp_login`, `phone` (international) is required, optional or not asked (`register_phone`), must not belong to another account, is confirmed with `phone_code` (see `/auth/whatsapp/register-code`), and is saved as `billing_phone` and `joinotify_user_phone` before `user_register`; `marketing_consent` reaches Joinotify's consent (Cloud Sync) when the store asks for it (`boot.modules.whatsapp_login.consent`). 403 when registration is closed, 422 with `fields` on invalid data. 5 / hour per IP. |
| POST | `/auth/lost-password` | `login` | Sends the WooCommerce "Reset password" e-mail. Same answer for unknown accounts. |
| POST | `/auth/reset-password` | `login`, `key`, `password` | From the e-mail link (`?key=&login=` on the lost-password endpoint). `validate_password_reset` applies. |
| POST | `/auth/logout` | — | Returns `{ redirect }` (`woocommerce_logout_default_redirect_url`). |
| POST | `/auth/whatsapp/request` | `phone` | Module `whatsapp_login` (needs Joinotify). `phone` is international (`+5511961234567`). Sends a code to the WhatsApp of the one account whose `billing_phone` / `joinotify_user_phone` is that number (formatting ignored; the national number also matches). Returns `{ phone, expires_in, resend_in, code_length }` (`phone` masked). 404 when no single account has it, 403 for accounts that manage the site (`Account_Genius/Whatsapp_Login/Allow_User`), 422 on an invalid number, 429 within 60 s of the last code (`data.retry_after`) or after 10 / 15 min per IP or 5 / hour per number, 503 when Joinotify can't deliver (details in the WooCommerce log). |
| POST | `/auth/whatsapp/register-code` | `phone` | Sends a code to the number of a registration (module `whatsapp_login`); POST `/auth/register` then carries it as `phone_code` (when `verify_register` is on and Joinotify can deliver). A confirmed number survives other field errors for 30 minutes (no new code on the next try). 422 when the number is invalid or taken. |
| POST | `/auth/whatsapp/verify` | `phone`, `code`, `remember` | Signs in with the code (Joinotify drops it after 5 wrong attempts or when it expires). 422 `fields.code` on a wrong or expired code, 429 after 10 / 5 min per IP. Reload the page on success. |
