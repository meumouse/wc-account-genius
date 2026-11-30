# Extending Account Genius

Account Genius is API-first: PHP owns the data and the REST routes, the Vue panels render them.
Add-ons extend both sides without a build step. A complete working add-on is in
[`examples/account-genius-loyalty`](../examples/account-genius-loyalty/README.md).

## Adding a screen to the customer panel

1. **An endpoint** so `/my-account/<slug>/` resolves to the My Account page (reloads and links work):
   add it to `woocommerce_get_query_vars` and `woocommerce_account_menu_items`. The panel lists new
   menu items on its own (before "Log out") until the merchant places them on the Navigation screen.
2. **A Vue view for it**: add the endpoint to `Account_Genius/Customer/Vue_Endpoints`, then register
   the view from JavaScript with `registerRoute()`. Without this, the panel shows the HTML your
   `woocommerce_account_<endpoint>_endpoint` action prints (the `server` renderer), so existing
   plugins keep working untouched.
3. **Data**: a route class under `account-genius/v1` (`Account_Genius/Rest/Routes`, extending
   `Rest\Abstract_Route` with the `customer` scope) or your own REST namespace.
4. **Preview**: sample answers for your routes in `Account_Genius/Preview/Data`, so the appearance
   editor shows your screen with data.

## JavaScript API — customer panel

Push a callback to `window.accountGeniusAddons`; it runs when the panel starts (or at once if it
already did). Enqueue your script on the `Account_Genius/Frontend/Enqueue_Scripts` action.

```js
( window.accountGeniusAddons = window.accountGeniusAddons || [] ).push( function ( ag ) {
	ag.registerRoute( 'rewards', { setup: () => () => ag.vue.h( ag.ui.AgCard, { title: 'Rewards' } ) } );
} );
```

| Member | Description |
|--------|-------------|
| `version` | Plugin version. |
| `vue` | The panel's Vue (runtime only: use render functions, `vue.h`). |
| `app`, `router` | The Vue app and router. |
| `session` | Session store: `user`, `navigation`, `layout`, `settings(module)`, `endpointPath(key, value)`, `url(path)`. |
| `registerRoute(path, component, nav?)` | A view for a path inside the panel. `nav` names the navigation item to highlight. |
| `registerWidget(id, component)` | A dashboard widget; add the id to the layout options (`Account_Genius/Appearance/Layout`, `dashboard_widgets`) so the merchant can turn it on. |
| `registerNavItem({ id, label, path?, url?, icon?, position?, group?, parent?, badge?, count?, highlight? })` | A navigation item added from JavaScript. The path still needs an endpoint on the server. `group` defaults to the group of the item it lands after; `count` names a counter source. |
| `registerIconComponent(name, component)` | An icon component for `AgIcon`. |
| `registerNodeComponent(name, component)` | The component of a node name declared in `Account_Genius/Ui/Catalog` (see "Building panel UI from PHP"): it gets the node's props in camelCase, its child nodes in the default slot and, with a click action, an `onClick` listener. |
| `request(method, path, body?)` | JSON request to `account-genius/v1` (nonce included); throws `ApiError` with `fields` for 422 answers. |
| `useResource(loader, sources?)` | `{ data, loading, error, reload }` for a view. |
| `toasts` | `success()`, `error()`, `info()`, `warning()` (message, `{ title?, timeout? }`). Position, style and default duration follow the appearance layout; errors stay until dismissed. |
| `i18n` | `__`, `_n`, `sprintf` (wp.i18n). |
| `ui` | Panel components: `AgBadge`, `AgButton`, `AgCard`, `AgDescriptionList`, `AgEmptyState`, `AgIcon`, `AgNodeRenderer` (loads on demand), `AgNotice`, `AgPageHeader`, `AgSkeleton`, `AgStatTile`, `ViewState`. |

Styling: `ag:*` utility classes exist only when the panel itself uses them. Use the `ui` components
and the CSS variables (`var(--ag-color-primary)`, `var(--ag-card-radius)`…), which follow the
appearance. Your own variables come from `Account_Genius/Appearance/Components` (see below). Give
your root elements `data-ag-component="<target>"` so click-to-edit finds them.

## JavaScript API — checkout card fillers

The card vault fills the card fields of the chosen payment method on the checkout. When CSS
selectors (`Account_Genius/Card_Vault/Checkout_Adapters`) can't describe a gateway's form, fill it
yourself: assign a function to `window.accountGeniusCardFillers[gatewayId]` from a script loaded on
the checkout. It gets `{ container, card }` (`card`: `number`, `holder`, `exp_month`, `exp_year`;
never a security code) and returns `true` (or a promise of it) when it filled the fields.

```js
( window.accountGeniusCardFillers = window.accountGeniusCardFillers || {} ).my_gateway = function ( { container, card } ) {
	myGatewayForm.setCard( card.number, card.holder, card.exp_month, card.exp_year );
	return true;
};
```

Fields inside an iframe (hosted fields) can't be filled by any script; the button doesn't show for
them.

## Building panel UI from PHP

The panel stays a Vue app, but PHP can describe what it shows: a tree of **nodes** (a catalog name,
snake_case props, child nodes and an action) that the panel draws with its own components, so the
result follows the appearance settings like any core screen. Build nodes with
`MeuMouse\Account_Genius\Ui\Ui` and send them through `Ui::payload()`, which validates them and adds
the SVG data of their icons:

```php
use MeuMouse\Account_Genius\Ui\Ui;

// In a customer route (Account_Genius/Rest/Routes) or your own REST route:
return Ui::payload( array(
	Ui::card( array( 'title' => __( 'Your points', 'my-plugin' ) ), array(
		Ui::metric( array( 'label' => __( 'Balance', 'my-plugin' ), 'value' => 1250, 'icon' => 'gift' ) ),
		Ui::button( __( 'Redeem', 'my-plugin' ), array( 'icon' => 'check' ) )->action( Ui::request( 'POST', 'my-plugin/v1/redeem', array(
			'confirm' => __( 'Redeem 1,000 points?', 'my-plugin' ),
			'then'    => 'reload',
		) ) ),
	) ),
) );
```

```js
// In a view registered with registerRoute(): draw the payload, fetch again on "reload".
var resource = ag.useResource( function () { return ag.request( 'GET', 'customer/points' ); } );
return function () {
	return ag.vue.h( ag.ui.AgNodeRenderer, { payload: resource.data.value, onReload: resource.reload } );
};
```

**Components** (`Ui\Catalog`; the factory has one method each): `stack` and `grid` (layout, container
queries), `card`, `section`, `heading`, `text`, `notice`, `badge`, `button`, `link`, `icon`,
`description_list`, `list`, `metric`, `stat_tile`, `progress`, `timeline`, `copy_field`,
`empty_state`, `divider`, `image` and `html` (markup allowed in posts, shown in `.ag-raw`). Props
follow the panel components (`AgButton`'s `icon_end`, `AgMetricCard`'s `trend_label`); `card` and
`section` take nodes in `actions` (and `footer`). Icons are Boxicons names (`gift`) or icon references.
`Ui::component( 'my-plugin/x', $props )` uses a component an add-on registered (below).

**Actions** (`->action()` on `button`, `link`; `metric` takes `open` and `navigate` only):

| Factory | Does |
|---------|------|
| `Ui::open( $url, $new_tab )` | Opens a URL (http, https, mailto, tel). |
| `Ui::navigate( $endpoint, $value )` | Goes to a panel screen by its My Account endpoint (`view-order`, 42), following the merchant's slugs. |
| `Ui::request( $method, $path, $options )` | Calls a REST route of this site (path relative to the REST root, any namespace; nonce included). Options: `body`, `confirm` (a title, or `title`, `message`, `confirm_label`, `danger`), `then` (`none`, `reload`: the host fetches again; `replace`: the route answers a new payload; `redirect`: the route answers `redirect`), `success` (toast; otherwise the answer's `message`). Errors show the route's message. |
| `Ui::modal( $title, $nodes, $options )` | Opens a dialog with more nodes (`description`, `size`: sm, md, lg); a bottom sheet on phones. |
| `Ui::copy( $value, $message )` | Copies a value and confirms with a toast. |

**Validation** (`Ui\Sanitizer`): unknown components and props are dropped, as are nodes missing a
required prop; text is sent as text (never HTML); URLs are escaped; requests can't leave the site's
REST root; trees stop at 12 levels and 500 nodes. With `WP_DEBUG`, every drop is logged (WooCommerce →
Status → Logs, source `account-genius`).

**Your own components**: declare them with their props on `Account_Genius/Ui/Catalog` and register
the Vue component with `registerNodeComponent()`:

```php
add_filter( 'Account_Genius/Ui/Catalog', function ( array $components ) {
	$components['my-plugin/points'] = array(
		'props'    => array( 'balance' => array( 'type' => 'int', 'required' => true ) ),
		'children' => false,
		'action'   => array( 'navigate' ),
	);
	return $components;
} );
```

Prop types: `string`, `text` (keeps line breaks), `int`, `number`, `bool`, `scalar`, `enum`
(`values`), `icon`, `url` (`protocols`), `html`, `nodes`, `numbers`, `items` (`fields`) and `link`.

## JavaScript API — admin panel

Same pattern with `window.accountGeniusAdminAddons`, enqueued on `Account_Genius/Admin/Enqueue_Scripts`.

| Member | Description |
|--------|-------------|
| `version`, `vue` | Plugin version, Vue. |
| `registerFieldComponent(type, component)` | Component for a settings field type an add-on declares in PHP (receives `field` and `v-model`). |
| `request(method, path, body?)` | JSON request to `account-genius/v1`. |
| `i18n` | `__`, `_n`, `sprintf`. |

## Modules

A module is a feature the merchant can turn on or off (Account Genius → Features), with its own
settings rendered from a schema (no Vue code). Implement `Modules\Module_Interface` (usually by
extending `Modules\Abstract_Module`) and register it:

```php
add_action( 'Account_Genius/Modules/Register', function( $registry ) {
	$registry->add( new My_Module() );
} );
```

`requirements()` takes integration keys (`woocommerce-subscriptions`, `woocommerce-memberships`,
`joinotify`, `wpml`, `polylang`, or your own through `Account_Genius/Dependencies`); `routes()` lists route
classes registered while the module is on; `boot()` runs only when it is available and enabled.
A key registered with its `plugin` file and WordPress.org slug (`wporg`) gets "Install" / "Activate"
buttons on the module card of the Features screen. `notice()` returns `{ tone: info|warning, message }`
for that card (what the module depends on), or an empty array.

## PHP hooks

### Filters

| Hook | Arguments | Use |
|------|-----------|-----|
| `Account_Genius/Capability` | `$capability` | Capability that manages the plugin (default `manage_account_genius`). |
| `Account_Genius/Dependencies` | `$known` | Integration keys modules may require (`label`, `check`; `plugin` and `wporg` to install them from WordPress.org). |
| `Account_Genius/Rest/Routes` | `$classes` | Route classes under `account-genius/v1`. |
| `Account_Genius/Admin/Bootstrap` | `$payload` | Admin bootstrap payload. |
| `Account_Genius/Settings/Fields/{module}` | `$fields`, `$module` | Settings fields of a module (extend an existing module). |
| `Account_Genius/Modules/Validate_Toggle` | `$error`, `$id`, `$enabled` | Refuse turning a module on or off (return a `WP_Error`). |
| `Account_Genius/Frontend/Is_Panel_Request` | `$is_panel` | Whether the request renders the panel. |
| `Account_Genius/Frontend/Panel_Enabled` | `$enabled` | Whether the panel replaces My Account (false brings the WooCommerce templates back). |
| `Account_Genius/Frontend/Render_Mode` | `$mode` | `canvas` or `classic`. |
| `Account_Genius/Frontend/Base_Path` | `$path` | Path the panel router is mounted on. |
| `Account_Genius/Frontend/Server_Endpoint` | `$endpoint` | Endpoint rendered by PHP for the request. |
| `Account_Genius/Customer/Boot_Payload` | `$payload`, `$user` | Data printed with the panel (add yours here). |
| `Account_Genius/Customer/Icon_Refs` | `$icon_refs`, `$modules` | Icons sent with the panel (runtime icons are never bundled), e.g. a brand logo: `array( 'source' => 'boxicons', 'name' => 'whatsapp', 'pack' => 'brands' )`. |
| `Account_Genius/Customer/Navigation` | `$items`, `$user` | Navigation items of a user. |
| `Account_Genius/Customer/Vue_Endpoints` | `$endpoints` | Endpoints the panel renders in Vue. |
| `Account_Genius/Navigation/Count_Sources` | `$sources` | Counters a tab can show: `key => array( 'label', 'callback' => fn( int $user_id ): int )`. |
| `Account_Genius/Navigation/Conditions` | `$conditions` | Visibility rules a tab can require: `key => array( 'label', 'callback' => fn( WP_User $user ): bool )`. |
| `Account_Genius/Customer/Endpoint_Keys` | `$keys` | Endpoints whose slug the panel needs. |
| `Account_Genius/Customer/Status_Tone` | `$tone`, `$status`, `$order` | Badge tone of an order status. |
| `Account_Genius/Customer/Dashboard` | `$data`, `$user_id` | Data of GET /customer/dashboard (add the data your widget reads). |
| `Account_Genius/Orders/Tracker` | `$tracker`, `$order` | Steps at the top of an order (add shipped, delivered…). |
| `Account_Genius/Orders/Tracking` | `$tracking`, `$order` | Tracking numbers of an order: carrier, number, url, date. |
| `Account_Genius/Orders/Documents` | `$documents`, `$order` | Other documents of an order (receipts, certificates), shown as buttons: label, url. |
| `Account_Genius/Orders/Detail` | `$detail`, `$order` | Detail of GET /customer/orders/{id} (the Subscriptions module adds `subscriptions`). |
| `Account_Genius/Address/Response` | `$address`, `$user_id`, `$type`, `$context` | An address form: prefill `fields[].value`, explain what saving does (`notice`), add checkboxes (`options`: key, label, default) and send the customer elsewhere on leaving or after saving (`return_to`: `endpoint`, `value`). `$context` is the query of the page the form was opened on; after a save it has `saved`. |
| `Account_Genius/Payment_Methods/Method` | `$method`, `$token` | A saved payment method in the panel (add fields; the Subscriptions module adds `subscriptions`, `subscriptions_elsewhere`, `can_delete`, `delete_warning`). |
| `Account_Genius/Payment_Methods/Can_Delete` | `$allowed`, `$token`, `$user_id` | Refuse deleting a saved payment method: return a `WP_Error` (with a status). |
| `Account_Genius/Card_Vault/Brands` | `$brands` | Card brands of the card vault (`id => label`; ids follow `app/src/shared/cards/brands.ts`). |
| `Account_Genius/Card_Vault/Checkout_Adapters` | `$adapters` | How the checkout finds a gateway's card fields: `gateway_id => array( 'number' => '#my-number', 'holder' => …, 'expiry' => … or 'month' and 'year' => …, 'cvv' => …, 'expiry_format' => 'MM/YY' \| 'MM / YY' \| 'MM/YYYY' )`, CSS selectors inside the gateway's fields box. Missing keys fall back to the generic detection (`autocomplete="cc-*"`, common names). |
| `Account_Genius/Notifications/Customer_Note` | `$notification`, `$order` | Notification of a note the store sent; `$order` may be another order type (a subscription). |
| `Account_Genius/Search/Results` | `$results`, `$term`, `$user_id` | Groups of the panel search (add yours). |
| `Account_Genius/Subscriptions/Detail` | `$detail`, `$subscription` | Detail of GET /customer/subscriptions/{id}. |
| `Account_Genius/Subscriptions/Confirmations` | `$confirmations` | Confirmation asked before a subscription action: action id => message (`cancel`, `suspend`; empty skips it). |
| `Account_Genius/Orders/Invoices` | `$invoices`, `$order` | Invoices of an order, shown in an "Invoice" card: `id` and `title` (required), `description`, `date` (WC_DateTime, DateTimeInterface, timestamp or UTC string), `reference` (`label`, `value`: copyable, e.g. an NF-e access key) and `documents` (label, url). Bling ERP fills it with the authorized NF-e and NFS-e. |
| `Account_Genius/Tabs/Localize` | `$tab` | A tab before it reaches customers (translations). |
| `Account_Genius/Tabs/Content` | `$html`, `$tab` | Rendered HTML of a content tab. |
| `Account_Genius/Tabs/Module_Endpoints` | `$endpoints` | Endpoints an active module brings to the navigation: menu key => `label`, `icon` (Boxicons name), `module`, `slug_option` (WooCommerce option of the URL slug). Each gets a tab before "Log out", edited like the WooCommerce tabs (URL slug included) and added again if removed. The Subscriptions module adds `subscriptions`. |
| `Account_Genius/Appearance/Tokens` | `$tokens` | Global design tokens. |
| `Account_Genius/Appearance/Components` | `$components` | Styleable components: `label`, `targets`, `properties` (`--ag-<id>-<key>`). |
| `Account_Genius/Appearance/Layout` | `$options` | Layout options (e.g. dashboard widgets). |
| `Account_Genius/Appearance/Presets` | `$presets` | Ready-made looks. |
| `Account_Genius/Preview/Data` | `$data` | Sample answers of the appearance preview, keyed by route path. |
| `Account_Genius/Security/Client_IP` | `$ip` | Client IP for rate limits (behind proxies). |
| `Account_Genius/Account/Details` | `$details`, `$user_id` | Account details GET /customer/account answers (add yours). |
| `Account_Genius/Account/Save_Errors` | `$errors`, `$input`, `$user_id` | Refuse account details: field => message. `$input['phone']` is the number normalized (`+` and digits), absent when not sent. |
| `Account_Genius/Auth/Register_Args` | `$args` | Extra fields POST /auth/register accepts (REST argument schema). |
| `Account_Genius/Auth/Register_Errors` | `$errors`, `$input` | Refuse a registration: add errors to the `WP_Error`, with `array( 'field' => 'phone' )` as data to show one under its field. `$input['source']` is `form` for the registration form, or the sign in service (`google`) for accounts it creates (`Auth_Service::register_external()`): ask for form fields only when it is `form`. |
| `Account_Genius/Auth/Register_Meta` | `$meta`, `$input` | User meta saved with a new account (`meta_input`: before `user_register` and `woocommerce_created_customer`). |
| `Account_Genius/Whatsapp_Login/Allow_User` | `$allowed`, `$user` | Whether an account may sign in with a WhatsApp code (default: not accounts with `manage_options`). |
| `Account_Genius/Whatsapp_Login/Phone_Meta_Keys` | `$keys` | User meta keys an account is found by from its WhatsApp number (`user_phone`, then Joinotify's `Joinotify/Otp_Login/Phone_Meta_Keys`). |
| `Account_Genius/Whatsapp_Login/Resend_After` | `$seconds` | Wait between two codes to the same number (default 60). |
| `Account_Genius/Ui/Catalog` | `$components` | Components nodes built in PHP may use: name => `props` (name => spec), `children`, `action` (true or the action types). Declare the components you register with `registerNodeComponent()` here. |
| `Account_Genius/Customer/Url_Notices` | `$notices` | Notices a redirect may show through `?ag_notice=<code>` (`Customer\Notices::url()`): code => `array( 'tone' => 'success'\|'info'\|'warning'\|'error', 'message' => … )`. For flows that end outside a WooCommerce session, such as a REST route the browser is sent to. |
| `Account_Genius/Google_Login/Allow_User` | `$allowed`, `$user` | Whether an account may sign in with Google or link a Google account (default: not accounts with `manage_options`). |
| `Account_Genius/Google_Login/Endpoints` | `$endpoints` | Google's OAuth endpoints (`authorize`, `token`), e.g. for tests. |
| `Account_Genius/Google_Login/Redirect_Uri` | `$uri` | Redirect URI sent to Google (default: the `/auth/google/callback` route); it must match the one registered in Google Cloud. |

### Actions

| Hook | Arguments | Use |
|------|-----------|-----|
| `Account_Genius/Notifications/Push` | `$user_id`, `$notification` | Send a notification to a customer's bell: `title` (required), `text`, `url`, `icon` (Boxicons name), `tone` (neutral, info, success, warning, danger). |


| Hook | Arguments | When |
|------|-----------|------|
| `Account_Genius/Modules/Register` | `$registry` | Register modules. |
| `Account_Genius/Modules/Loaded` | `$registry` | Every module registered, active ones booted. |
| `Account_Genius/Modules/Toggled` | `$id`, `$enabled` | A module was turned on or off. |
| `Account_Genius/Settings/Saved` | `$module`, `$new`, `$old`, `$changed` | Module settings changed. |
| `Account_Genius/Settings/Reset` | `$module` | Settings reset. |
| `Account_Genius/Tabs/Saved` | `$tabs` | Navigation saved. |
| `Account_Genius/Endpoints/Slug_Changed` | `$key`, `$slug` | The URL slug of a WooCommerce tab changed (saved in the WooCommerce settings). |
| `Account_Genius/Appearance/Saved` | `$appearance` | Appearance saved. |
| `Account_Genius/Address/Saved` | `$user_id`, `$type`, `$values`, `$context`, `$options` | An address was saved from the panel (act on the form's context and checked options). |
| `Account_Genius/Payment_Methods/Deleted` | `$token`, `$user_id` | A saved payment method was deleted from the panel; WooCommerce notices added here reach the response. |
| `Account_Genius/Card_Vault/Created` | `$user_id` | A customer created a card vault. |
| `Account_Genius/Card_Vault/Card_Added` | `$card`, `$user_id` | A card was saved in a vault (metadata only: brand, last digits, expiry, nickname). |
| `Account_Genius/Card_Vault/Unlock_Failed` | `$user_id`, `$failures` | A wrong vault password was typed (`$failures` in the last 24 hours). |
| `Account_Genius/Card_Vault/Reset` | `$user_id` | A customer reset their card vault (every card deleted). |
| `Account_Genius/Subscriptions/Auto_Renew_Changed` | `$subscription`, `$enabled`, `$user_id` | Automatic renewal of a subscription was turned on or off from the panel. |
| `Account_Genius/Frontend/Enqueue_Scripts` | `$handle` | Customer panel enqueued: enqueue add-on scripts. |
| `Account_Genius/Admin/Enqueue_Scripts` | `$handle` | Admin panel enqueued. |
| `Account_Genius/Integrations/Full_Width_Page` | — | A full-width My Account page was requested from the theme (Classic mode). |
| `Account_Genius/Core/Upgraded` | `$from`, `$to` | Plugin data installed or upgraded. |
| `Account_Genius/Core/Deactivated` | — | Plugin deactivated. |
| `Account_Genius/Migration/V2_Migrated` | `$report` | Version 2 data migrated. |
| `Account_Genius/Auth/Before_Register` | `$input` | Right before an account is created through the panel. |
| `Account_Genius/Auth/Registered` | `$customer_id`, `$input` | An account was created through the panel. |
| `Account_Genius/Account/Phone_Changed` | `$user_id`, `$phone`, `$previous` | The account phone (`user_phone`, international; empty when removed) changed: profile, WhatsApp confirmation or data erasure. |
| `Account_Genius/Whatsapp_Login/Verified` | `$user_id`, `$phone` | A customer confirmed their WhatsApp number with a code (profile, registration or a WhatsApp sign in). |
| `Account_Genius/Whatsapp_Login/Signed_In` | `$user`, `$phone` | A customer signed in with a WhatsApp code (after `wp_login`). |
| `Account_Genius/Google_Login/Signed_In` | `$user`, `$identity`, `$created` | A customer signed in with Google (after `wp_login`); `$identity` holds the checked claims (`sub`, `email`, `email_verified`, `given_name`, `family_name`, `picture`, `hd`), `$created` whether the account was created by this sign in. |
| `Account_Genius/Google_Login/Linked` | `$user_id`, `$identity` | A Google account was linked to a customer (first sign in, verified e-mail match or the account details). |
| `Account_Genius/Google_Login/Unlinked` | `$user_id` | A customer removed their Google account (account details or data erasure). |
