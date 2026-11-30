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
| status | `{ key, label, tone, icon }`, tone ∈ neutral, success, info, warning, danger, icon: icon reference or `[]` (`Customer\Order_Statuses`: Features → Order statuses, `Account_Genius/Orders/Statuses`, then `Account_Genius/Customer/Status_Tone`) |
| ui | View manifest (`Ui\Views::payload()`): `{ sections: [{ id, area, props?, node?, wrap?, component?, size?, wide? }], columns: [{ key, label?, align?, custom? }], icons }` — see "Views described from PHP" below |
| payload | Nodes (`Ui::payload()`): `{ nodes: Node[], icons }`; a node is `{ component, props?, children?, action?, key? }` |

## Views described from PHP

The views of the panel are Vue, but the API says which sections they show (docs/extending.md,
"Changing the panel views from PHP"):

- `ui` (a view manifest) comes with GET `/customer/orders/{id}`, `/customer/account`,
  `/customer/payment-methods` (and its changes) and `/customer/subscriptions/{id}`; the boot payload
  carries `ui.views` for `shell`, `login`, `dashboard`, `orders`, `downloads` and `addresses`, plus
  `ui.screens` (`[{ id, endpoint }]`: screens add-ons describe in PHP) and `ui.widgets` (id → default
  size of their dashboard widgets).
- List items carry `ui` too when plugins add to them: orders (`ui.cells`: key → payload of the columns
  plugins added; `ui.meta`: payload of `orders.row.meta`), downloads and payment methods (`ui.actions`).
- The boot payload also has `order_groups` (`[{ id, label, statuses }]`: tabs of the order list; core
  tabs have an empty label) and, for visitors and the preview, `auth_providers` (`[{ id, label, labels,
  mark, type, position, contexts, start?, urls? }]`: sign-in buttons of `Auth\Providers`).
- Order actions may carry `icon`, `variant` and `node` (a payload with one button whose action calls a
  REST route: `Account_Genius/Orders/Actions`, `Account_Genius/Orders/Action_Meta`).

| Method | Route | Scope | Notes |
|---|---|---|---|
| GET | `/customer/screens/{id}` | customer | A screen an add-on registered (`Ui\Screens`): `{ id, title, description, ui }`; `value` is the endpoint value of the URL. 404 for unknown screens and screens the customer can't see. |
| DELETE | `/customer/connections/{id}` | customer | Unlinks a sign-in provider (`Auth\Providers`, `account.unlink`): `{ connections }`. 404 for providers that can't be unlinked. |

`GET /customer/dashboard` adds `widgets` (id → payload of the enabled widgets of `Ui\Widgets`);
`GET /customer/account` adds `connections` (`[{ id, label, mark, linked, detail, link_url, can_unlink }]`);
`GET /customer/payment-methods` adds `add_options` (`[{ gateway, label, mode: server | redirect |
component, url }]`) and, per method, `kind` (card or other), `type_label`, `icon` and `details`
(`Payments\Method_Types`). Blocks add-ons offer to sections tabs come in `GET /customer/tabs/{id}` with
`ui` (a payload) instead of their values. A sign-in refused by `Account_Genius/Auth/Login_Challenge`
answers `401 account_genius_login_challenge` with `data.challenge` (a payload).

## Panel

| Method | Route | Scope | Notes |
|---|---|---|---|
| GET | `/customer/bootstrap` | public | Boot payload: `user` (null for visitors), `navigation` (items with `path`, `url`, `renderer`: vue / server / link, `group` (title of the group), `parent` (submenu), `badge`, `count` (counter source), `highlight`), `endpoints` (WooCommerce slugs), `modules` (public settings), `layout`, `icons` (render data keyed like `iconKey()`), `auth` (visitors), `notices` (queued WooCommerce notices), `store`, `urls`. Filter: `Account_Genius/Customer/Boot_Payload`. |
| GET | `/customer/navigation/counts` | customer | `{ counts: { [source]: int } }`: values of the counters the user's navigation shows (only those sources are computed). Sources: `Account_Genius/Navigation/Count_Sources`. |
| GET | `/customer/dashboard` | customer | `buy_again: [{ id, name, url, image, price, add_to_cart_url }]` (products of paid orders, 8 at most) and `{ stats: { orders, total_spent: money, downloads, pending_payment, subscriptions? (WooCommerce Subscriptions), trends: { orders, spent } }, spending: [{ month, label, total, formatted, orders }] (12 months, paid orders), spending_total: money, status_breakdown: [status + count], attention: [{ id, type, tone, title, text, action: { label, url } }] (unpaid orders, expiring cards, missing billing address, subscriptions on hold), next_renewal: { id, number, name, date, days, total, url } \| null, recent_orders: OrderSummary[] }`. A trend is `{ current, previous, change }` (last 30 days against the 30 before; `change` in percent, null without a base). Aggregates are cached per customer until one of their orders or payment methods changes. Filter: `Account_Genius/Customer/Dashboard`. |
| GET | `/customer/orders` | customer | `page`, `per_page` (≤ 50), `status` (one or several, comma-separated), `search` (order number or product name, matched in PHP over the newest 500 orders), `period` (`30d`, `90d`, `1y`), `order` (`desc`, `asc`). Returns `OrderSummary[]` with `X-WP-Total` / `X-WP-TotalPages`. Honors `woocommerce_my_account_my_orders_query`. |
| GET | `/customer/orders/statuses` | customer | `{ statuses: [status + count], total }`: the tabs of the order list (from the cached dashboard aggregates). |
| GET | `/customer/orders/{id}` | customer | Order: summary + `items`, `totals`, `payment_method`, `customer_note`, `billing_address` / `shipping_address` (lines), `notes`, `downloads`, `tracker` (`state`: active, completed, cancelled, refunded, failed; `steps`: key, label, date, done — filter `Account_Genius/Orders/Tracker`), `tracking` (carrier, number, url, date — WooCommerce Shipment Tracking and `Account_Genius/Orders/Tracking`), `documents` (label, url — `Account_Genius/Orders/Documents`), `invoices` (id, title, description, date, reference: { label, value } \| null, documents: [{ label, url }] — `Account_Genius/Orders/Invoices`), `subscriptions` (Subscriptions module: the subscriptions the order created, renewed or changed, list shape). Filter: `Account_Genius/Orders/Detail`. |
| GET | `/customer/downloads` | customer | `Download[]`: `{ id, product: { id, name, url }, name, url, order_id, remaining, expires }` |
| GET | `/customer/addresses` | customer | `{ billing: { type, title, lines }, shipping?: … }` (shipping only when the store ships to an address). |
| GET | `/customer/addresses/{billing\|shipping}` | customer | `country` (optional) builds the fields for another country; `context` (optional object, e.g. `context[subscription]=123`) is the query of the page the form was opened on, for modules. Returns `{ type, country, fields: [{ key, label, type, required, placeholder, autocomplete, width, options, value, reload }], notice, options: [{ key, label, default }], return_to: { endpoint, value } \| null }`. Fields come from `WC_Countries::get_address_fields()` (plugins' fields included); `notice`, `options` and `return_to` come from modules (`Account_Genius/Address/Response`). |
| PUT | `/customer/addresses/{billing\|shipping}` | customer | Body: values by field key, plus `context` (as above) and `options` (`{ key: bool }`, the form's checkboxes). WooCommerce validation and hooks (`woocommerce_after_save_address_validation`, `woocommerce_customer_save_address`), then `Account_Genius/Address/Saved`. Returns the form (with `return_to` when a module sends the customer elsewhere). Rate limit 30 / 10 min. |
| GET | `/customer/account` | customer | `{ first_name, last_name, display_name, email, phone, registered }`. `phone` is the account's own number, international (`+5511987654321`, user meta `user_phone`); before the customer saves one, their billing phone in international form. |
| GET | `/customer/notifications` | customer | `{ items: [{ id, type, title, text, url, icon, tone, read, date: { iso, formatted, relative } }], unread }`, newest first (50 kept per customer, user meta). Sources: order status changes, notes to the customer, `do_action( 'Account_Genius/Notifications/Push', $user_id, $notification )`. Off with General → `notifications`. |
| POST | `/customer/notifications/read` | customer | `id` marks one notification as read; no id marks all. Returns the list. |
| GET | `/customer/search` | customer | `q` (2 to 100 characters): `{ orders: OrderSummary[] (5), downloads: Download[] (5), subscriptions?: SubscriptionSummary[] (5, Subscriptions module) }` for the command palette. Filter: `Account_Genius/Search/Results`. Rate limited (120/hour). |
| GET | `/customer/sessions` | customer | `{ sessions: [{ id, current, login, expires, ip (masked), browser, os, device }] }`, the current session first. Off with General → `show_sessions`. |
| DELETE | `/customer/sessions` | customer | Signs out every other device: `{ closed, sessions }`. Rate limited (10/hour). |
| POST | `/customer/privacy/{export\|erase}` | customer | Creates a WordPress personal data request and sends the confirmation e-mail: `{ sent, type }`; 409 when one is already waiting, 403 when the General setting (`privacy_export`, `privacy_erasure`) is off. Rate limited (3/hour). |
| PUT | `/customer/account` | customer | Same fields + `current_password`, `new_password`. `phone` changes only when sent (empty removes it; 422 when it isn't an international number, or with `whatsapp_login` when another account uses it); it is saved as `user_phone`, never as the billing phone. Returns the details + `password_changed` (reload the page after a change: the cookie was renewed). Hooks: `woocommerce_save_account_details_errors`, `Account_Genius/Account/Save_Errors`, `woocommerce_save_account_details`, `Account_Genius/Account/Phone_Changed`. Rate limit 10 / 10 min. |
| POST | `/customer/avatar` | customer | Multipart `file` (JPG, PNG, GIF, WebP or AVIF; any size the server accepts, up to 40 megapixels). Stored as a centered 512 px square in the avatar `output_format` (AVIF by default, WebP otherwise or when the server can't write AVIF), without metadata, plus 96 and 192 px copies. Returns `{ url }`. 403 when the module is off; 422 when the image is refused or can't be processed. Rate limit 10 / hour. |
| DELETE | `/customer/avatar` | customer | Removes the picture. Returns `{ url }` (default avatar). |
| GET | `/customer/payment-methods` | customer | `{ methods: [{ id, type, gateway, label, brand, last4, expires, is_default }], can_add, add_url }`. With the Subscriptions module each method adds `subscriptions` (how many renew with it), `subscriptions_elsewhere` (how many renew with the customer's other methods of its gateway), `can_delete` and `delete_warning`. Filter: `Account_Genius/Payment_Methods/Method`. |
| DELETE | `/customer/payment-methods/{id}` | customer | Returns the remaining methods and `notices: [{ tone, message }]` (what else changed). Modules may refuse (`Account_Genius/Payment_Methods/Can_Delete`): the Subscriptions module answers 409 for a card that renews a subscription when the customer has no other card of its gateway, and moves the subscriptions to that other card otherwise. Rate limit 20 / 10 min. |
| POST | `/customer/payment-methods/{id}/default` | customer | Returns the methods (and `notices`). |
| POST | `/customer/payment-methods/{id}/subscriptions` | customer | Subscriptions module: renew with this card the subscriptions that renew with the customer's other cards of its gateway (offered after a card becomes the default). Returns the methods with a notice. Rate limit 20 / 10 min. |
| GET | `/customer/tabs/{id}` | customer | Content and sections tabs: `{ id, label, type: content \| sections, html (content tabs, shortcodes rendered), sections (blocks: text with `html`, cards, faq, cta, links), icons }`. 404 for tabs the user can't see. |
| GET | `/customer/subscriptions` | customer | Subscriptions module (WooCommerce Subscriptions): `SubscriptionSummary[]`, newest first, gifts the customer received included: `{ id, number, name (first product, "and N more"), status, current (active, pending, on hold or pending cancellation), total, recurring, start, next_payment, end, trial_end (while a trial runs), manual, item_count, gift: { role: purchaser \| recipient, name } \| null, actions: [{ id, label, url, confirm }] }`. |
| GET | `/customer/subscriptions/{id}` | customer | Summary plus `dates: [{ key, label, date }]` (start, last order, next payment, end, trial end: the ones set; `wcs_subscription_details_table_dates_to_display`), `auto_renew: { enabled, can_toggle, staging } \| null` (when the store offers the toggle), `items` (order item shape plus `line`, the total with the period, and `actions`: switch, remove), `totals` (without the payment method), `payment_method` (empty without a next payment), `billing_address`, `shipping_address`, `billing_email`, `billing_phone`, `notes` (to the customer), `downloads`, `downloads_more`, `related_orders` (order list shape plus `relation: { key: parent \| renewal \| early_renewal \| switch \| resubscribe, label }`, newest 20), `related_orders_total`, `early_renewal: { pay_url, checkout_url, totals, next_payment, payment } \| null` (when the store renews early in a dialog). 404 for subscriptions the user can't see (`view_order`: the subscriber or a gift's recipient). Filter: `Account_Genius/Subscriptions/Detail`. |
| POST | `/customer/subscriptions/{id}/auto-renew` | customer | Body `{ enabled }`: turns automatic renewal on or off, where WooCommerce Subscriptions offers the toggle (same checks and order note). 409 when it can't be changed, has no payment method that renews automatically, or the site is a staging copy. Returns the subscription. Rate limit 20 / 10 min. |

Order actions (`actions: [{ id, label, url }]`) are the URLs WooCommerce builds
(`wc_get_account_orders_actions()`: pay, cancel…, plus `order-again` for completed orders), nonces
included: the panel follows them with a full page load. Subscription actions work the same way
(`wcs_get_all_user_actions_for_subscription()`: cancel, suspend, reactivate, resubscribe, renew
early, change payment method, change address), as do item actions (switch, remove); WooCommerce
Subscriptions processes them and redirects back with a notice. Links it builds on the current URL
(which is the API route during a REST request) are rebased on the subscription page, and HTML
escaping is removed. Actions with a `confirm` text (cancel, suspend, remove;
`Account_Genius/Subscriptions/Confirmations`) are confirmed in a dialog first. "Renew now" opens a
dialog with `early_renewal` when the store renews early in a dialog: "Pay now" follows `pay_url`,
which Subscriptions processes with its own lock and nonce.

### WhatsApp number (module `whatsapp_login`)

| Method | Route | Body | Notes |
|---|---|---|---|
| POST | `/customer/whatsapp/code` | `phone` | Sends a code (Joinotify) to confirm a number of the customer: their current one or a new one. 422 when invalid or another account uses it, 429 within 60 s of the last code or after 5 / hour per customer. |
| POST | `/customer/whatsapp/confirm` | `phone`, `code` | Saves the number as the account phone (`user_phone`, and Joinotify's `joinotify_user_phone`) and marks it confirmed (`account_genius_whatsapp_verified`). Returns `{ number, verified, verified_at }`. 422 on a wrong code. |

### Google account (module `google_login`)

| Method | Route | Body | Notes |
|---|---|---|---|
| POST | `/customer/google/link` | — | Starts linking a Google account to the customer: returns `{ url }` of Google's consent screen (open it in the same tab). Google comes back to `/auth/google/callback`, which links the account and redirects to the account details with `?ag_notice=google_linked` (or the error code). 403 for accounts that manage the site, 503 while the module is not configured. 10 / 5 min per IP. |
| DELETE | `/customer/google/link` | — | Removes the linked Google account. Returns `{ google: null }`. |

GET `/customer/account` carries `google`: `{ email, linked_at }` (a date) or `null`.

GET `/customer/account` carries the same `whatsapp` state. The number is the account phone: a new phone saved with PUT `/customer/account` updates Joinotify's copy and needs a new confirmation (a confirmation counts while the number is still the confirmed one); signing in with a WhatsApp code also confirms the number.

### Card vault (module `card_vault`)

Cards saved for the checkout to fill in. The browser derives keys from the vault password
(PBKDF2-SHA256 + HKDF), encrypts the cards (AES-GCM) and sends ciphertexts plus metadata; the
server never gets a card number nor the password, only an auth hash it keeps as an HMAC. See
`app/src/shared/cards/vault-crypto.ts` and `docs/PLANO-COFRE-CARTOES.md`. Every route answers 503
`account_genius_vault_unavailable` until the merchant accepts the terms (and outside HTTPS).
Writes need `session`: the vault session returned by commit, unlock and password change (an HMAC
token bound to the login session, valid while the vault stays open, `lock_minutes`).

| Method | Route | Body | Notes |
|---|---|---|---|
| GET | `/customer/card-vault` | — | `{ ready, configured, kdf: { salt, iterations } \| null, cards: [{ id, brand, last4, exp_month, exp_year, expires, expired, nickname, created, last_used, sealed: { iv, data } }], locked_until, max_cards }`. Cards used last come first. |
| POST | `/customer/card-vault/setup` | `auth_hash`, `salt`, `iterations` | Starts a vault (base64: 32-byte auth hash, 16–64-byte salt; at least 100,000 iterations). Returns `{ server_share }`. 409 when a vault exists. 5 / hour. |
| POST | `/customer/card-vault/setup/commit` | `auth_hash`, `wrapped_dek` | Confirms it with the vault key wrapped by the KEK. Returns the vault and `session`. |
| POST | `/customer/card-vault/unlock` | `auth_hash` | Returns the vault, `server_share`, `wrapped_dek` and `session`. 403 `account_genius_vault_wrong_password` with `data.remaining`; five in a row lock it for 15 minutes and ten in 24 hours for a day (423 `account_genius_vault_locked` with `data.locked_until`; e-mail and notification). 10 / 15 min per IP. |
| POST | `/customer/card-vault/cards` | `session`, `id` (UUID v4, part of the AAD), `sealed`, `brand`, `last4`, `exp_month`, `exp_year`, `nickname` | Saves a card. 422 for an expired card, a brand the store refuses or a full vault (`max_cards`). 20 / 10 min. |
| PATCH | `/customer/card-vault/cards/{id}` | `session` and `nickname`, or a new `sealed` with its metadata | |
| DELETE | `/customer/card-vault/cards/{id}` | `session` | |
| POST | `/customer/card-vault/cards/{id}/used` | `session` | Marks the card used at checkout. |
| POST | `/customer/card-vault/password` | `session`, `auth_hash` (current), `new_auth_hash`, `salt`, `iterations`, `wrapped_dek` | The same vault key wrapped under the new password; wrong current passwords count like unlock. 5 / hour. |
| POST | `/customer/card-vault/reset/code` | — | E-mails a six-digit code (15 minutes) for customers without a known account password. Returns `{ sent, email }` (masked). 3 / hour. |
| DELETE | `/customer/card-vault` | `password` (account) or `code` | Deletes the vault and every card. 403 on a wrong proof. |

## Authentication

Auth routes require the REST nonce even for visitors (login CSRF), are never cached and are rate
limited per IP and per account.

| Method | Route | Body | Notes |
|---|---|---|---|
| POST | `/auth/login` | `login`, `password`, `remember` | Username or e-mail. `woocommerce_process_login_errors` and `authenticate` filters apply. 401 on bad credentials, 429 after 10 / 5 min per IP or 5 / 15 min per account. Reload the page on success. |
| POST | `/auth/register` | `email`, `username`, `password`, `phone` (+ `phone_code`, `marketing_consent` with module `whatsapp_login`) | Follows the WooCommerce registration settings (generated username / password) and `wc_create_new_customer()`. `phone` (international: `+` and the digits) is required, optional or not asked (General setting `register_phone`, `boot.auth.register_phone`) and is saved as `user_phone` before `user_register` (the billing phone is left to the address). With `whatsapp_login` it must not belong to another account, is confirmed with `phone_code` (see `/auth/whatsapp/register-code`) and is copied to `joinotify_user_phone`; `marketing_consent` reaches Joinotify's consent (Cloud Sync) when the store asks for it (`boot.modules.whatsapp_login.consent`). 403 when registration is closed, 422 with `fields` on invalid data. 5 / hour per IP. |
| POST | `/auth/lost-password` | `login` | Sends the WooCommerce "Reset password" e-mail. Same answer for unknown accounts. |
| POST | `/auth/reset-password` | `login`, `key`, `password` | From the e-mail link (`?key=&login=` on the lost-password endpoint). `validate_password_reset` applies. |
| POST | `/auth/logout` | — | Returns `{ redirect }` (`woocommerce_logout_default_redirect_url`). |
| POST | `/auth/whatsapp/request` | `phone` | Module `whatsapp_login` (needs Joinotify). `phone` is international (`+5511961234567`). Sends a code to the WhatsApp of the one account whose `user_phone` / `billing_phone` / `joinotify_user_phone` is that number (formatting ignored; the national number also matches). Returns `{ phone, expires_in, resend_in, code_length }` (`phone` masked). 404 when no single account has it, 403 for accounts that manage the site (`Account_Genius/Whatsapp_Login/Allow_User`), 422 on an invalid number, 429 within 60 s of the last code (`data.retry_after`) or after 10 / 15 min per IP or 5 / hour per number, 503 when Joinotify can't deliver (details in the WooCommerce log). |
| POST | `/auth/whatsapp/register-code` | `phone` | Sends a code to the number of a registration (module `whatsapp_login`); POST `/auth/register` then carries it as `phone_code` (when `verify_register` is on and Joinotify can deliver). A confirmed number survives other field errors for 30 minutes (no new code on the next try). 422 when the number is invalid or taken. |
| POST | `/auth/whatsapp/verify` | `phone`, `code`, `remember` | Signs in with the code (Joinotify drops it after 5 wrong attempts or when it expires). 422 `fields.code` on a wrong or expired code, 429 after 10 / 5 min per IP. Reload the page on success. |
| POST | `/auth/google/start` | `remember` | Module `google_login`. Returns `{ url }` of Google's consent screen (OpenID Connect, `openid email profile`, PKCE S256, `prompt=select_account`); the flow (verifier, nonce) waits 10 minutes in a single-use transient keyed by the `state`, bound to the browser by the HTTP-only cookie `account_genius_google` (SameSite Lax). 403 when already signed in, 503 while the client id or secret is missing or the site is not on HTTPS (localhost excepted). 10 / 5 min per IP. |
| GET | `/auth/google/callback` | `code`, `state` (or `error`) | The redirect URI registered in Google Cloud: public (the browser arrives without a nonce; the state and its cookie protect the flow). Exchanges the code, checks the ID token (`iss`, `aud`/`azp`, `exp`, `iat`, `nonce`, `hd` against `allowed_domains`) and signs in the account linked to the Google id (`sub`), else the account with the verified e-mail (`link_existing`: link it or ask for the password first), else a new account (`allow_register` and WooCommerce's registration setting; generated username and password, the name with `import_name`). Accounts with `manage_options` are refused (`Account_Genius/Google_Login/Allow_User`). Answers 302 to My Account (the account details for a link) with `?ag_notice=<code>` on anything to say: `google_canceled`, `google_expired`, `google_failed`, `google_rate_limited`, `google_unverified`, `google_domain`, `google_forbidden`, `google_no_account`, `google_link_password`, `google_mismatch`, `google_taken`, `google_linked`. No Google token is stored. 20 / 5 min per IP. |
