# Extending Account Genius

Account Genius is API-first: PHP owns the data and the REST routes, the Vue panels render them.
Add-ons extend both sides without a build step. Working add-ons, written only in PHP, are in
`examples/`: [`account-genius-loyalty`](../examples/account-genius-loyalty/README.md) (screen, form,
dashboard widget, order list column and regions), [`account-genius-shipping-status`](../examples/account-genius-shipping-status/README.md)
(order statuses as progress steps, a list tab, an order action through the API) and
[`account-genius-social-login`](../examples/account-genius-social-login/README.md) (a sign-in provider,
"Connected accounts", a login challenge). Add-ons written in TypeScript can copy the types of the
JavaScript API and of the shapes PHP sends from [`examples/types/account-genius.d.ts`](../examples/types/account-genius.d.ts).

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
	ag.registerRoute( 'rewards', { setup: () => () => ag.vue.h( ag.ui.Card, { title: 'Rewards' } ) } );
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
| `registerIconComponent(name, component)` | An icon component for `Icon`. |
| `registerNodeComponent(name, component)` | The component of a node name declared in `Account_Genius/Ui/Catalog` (see "Building panel UI from PHP"): it gets the node's props in camelCase, its child nodes in the default slot and, with a click action, an `onClick` listener. |
| `registerSectionComponent(view, id, component)` | The component of a view section added with `View_Manifest::add_section()`, or of a native section it replaces (see "Changing the panel views from PHP"): it gets `data` (what the view loaded) and the section's props. |
| `registerPaymentAddComponent(gateway, component)` | The component that adds a payment method of a gateway inside the panel (`mode: component` of `Account_Genius/Payment_Methods/Add`): it gets `gateway` and emits `added` (the list reloads) or `cancel`. |
| `request(method, path, body?)` | JSON request to `account-genius/v1` (nonce included); throws `ApiError` with `fields` for 422 answers. |
| `useResource(loader, sources?)` | `{ data, loading, error, reload }` for a view. |
| `toasts` | `success()`, `error()`, `info()`, `warning()` (message, `{ title?, timeout? }`). Position, style and default duration follow the appearance layout; errors stay until dismissed. |
| `i18n` | `__`, `_n`, `sprintf` (wp.i18n). |
| `ui` | Panel components: `Badge`, `Button`, `Card`, `DescriptionList`, `EmptyState`, `Icon`, `UiNodeRenderer` (loads on demand), `Notice`, `PageHeader`, `Skeleton`, `StatTile`, `ViewState`. The 3.0.1 names with the `Ag` prefix (`AgCard`, `AgNodeRenderer`…) still work and are deprecated. |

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
	return ag.vue.h( ag.ui.UiNodeRenderer, { payload: resource.data.value, onReload: resource.reload } );
};
```

**Components** (`Ui\Catalog`; the factory has one method each): `stack` and `grid` (layout, container
queries), `card`, `section`, `heading`, `text`, `notice`, `badge`, `button`, `link`, `icon`,
`description_list`, `list`, `metric`, `stat_tile`, `progress`, `timeline`, `copy_field`,
`empty_state`, `divider`, `image` and `html` (markup allowed in posts, shown in `.ag-raw`). Props
follow the panel components (`Button`'s `icon_end`, `MetricCard`'s `trend_label`); `card` and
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

**Defaults**: `Account_Genius/Ui/Component_Defaults` gives every node of a component props it doesn't
set (`array( 'button' => array( 'size' => 'sm' ) )`). Colors and spacing stay in the appearance settings.

## Changing the panel views from PHP

Each view of the panel is a list of **sections** (Vue blocks with a stable id) placed in **areas**.
The `Account_Genius/Ui/View/{view}` filter receives them as a `MeuMouse\Account_Genius\Ui\View_Manifest`
and the context (`user_id`, the view's object, `preview` in the appearance editor, where objects are
absent):

```php
use MeuMouse\Account_Genius\Ui\Ui;
use MeuMouse\Account_Genius\Ui\View_Manifest;

add_filter( 'Account_Genius/Ui/View/order', function ( View_Manifest $view, array $context ) {
	$view->hide( 'downloads' )
		->move( 'tracking', 'main', array( 'before' => 'items' ) )
		->set_props( 'items', array( 'title' => __( 'Products', 'my-plugin' ) ) )
		->insert( Ui::notice( array( 'tone' => 'info', 'text' => __( 'Ships tomorrow.', 'my-plugin' ) ) ), array( 'after' => 'tracker' ) )
		->wrap( 'note', Ui::card( array( 'title' => __( 'Your note', 'my-plugin' ) ) ) );
	return $view;
}, 10, 2 );
```

| Method | Does |
|--------|------|
| `hide( $id )`, `show( $id )` | Hide or show a section. |
| `move( $id, $area, $position )` | Move a section to an area; `$position`: `before`/`after` a section, or `at` (`start`, `end`). |
| `set_props( $id, $props )` | Change public props of a native section (`title`); props of a node section. |
| `insert( $node, $position, $id )` | Add a node: `before`/`after` a section (its area) or `area` + `at`; `size` on the dashboard (full, two_thirds, half, third), `wide` on the account cards. |
| `wrap( $id, $node )` | Draw a section inside a container node (card, section, stack, notice). |
| `replace( $id, $node )` | Put a node in place of a section. |
| `add_section( $id, $position, $props )` | A section drawn by a Vue component you register with `registerSectionComponent( view, id, component )` (it gets `data`, what the view loaded, and the props). Registering a component with a native id replaces that section. |
| `add_column( $key, $label, $cell, $args )`, `hide_column()`, `set_column_label()` | Orders table: `$cell( WC_Order $order )` returns the node of each row; `before`/`after` another column. |

Section ids may carry the view prefix (`order.items`); unknown ids are ignored, so a plugin written for
another version never breaks a view.

| View | Areas | Sections (public props: `title` unless noted) |
|------|-------|-----------------------------------------------|
| `order` | header, top, main, sidebar, bottom | `status` (header), `tracker`, `actions` (top, no props), `items` (main), `invoices`, `tracking`, `billing_address`, `shipping_address`, `note` (sidebar), `downloads`, `updates`, `subscriptions` (bottom) |
| `orders` | top, main | `tabs`, `filters`, `list` (no props); columns `number`, `date`, `status`, `total`, `actions` |
| `account` | top, cards, bottom | `profile` (top), `personal`, `whatsapp`, `google`, `addresses`, `security`, `privacy` (cards) |
| `subscription` | header, top, main, sidebar, bottom | `status`, `notices`, `actions`, `details`, `items`, `billing_address`, `shipping_address`, `downloads`, `updates`, `related_orders` |
| `dashboard` | before, widgets, after | the enabled widgets (`welcome`, `stats`, `recent_orders`…), with `title` on card widgets |
| `payment_methods` | header, main | `add` (header), `list` |
| `downloads`, `addresses` | main | `list` |
| `login` | before_form, register_fields, after_form, footer | nodes only |
| `shell` | announcements | nodes only (every page, under the store announcement) |

**Regions** are fixed spots that take nodes without touching the manifest:
`Account_Genius/Ui/Region/{region}` returns nodes (`$nodes`, `$context`).

| Region | Where |
|--------|-------|
| `shell.announcements` | Top of every page. |
| `auth.login.before_form`, `auth.login.after_form`, `auth.register.after_fields`, `auth.footer` | Sign-in and registration screens. |
| `dashboard.before`, `dashboard.after` | Around the dashboard widgets. |
| `orders.before_list` | Above the order list. |
| `orders.row.meta` | Each order row (context `order`). |
| `order.header.actions`, `order.main.before_items`, `order.main.after_items`, `order.sidebar`, `order.after` | Order view (context `order`). |
| `downloads.before`, `downloads.item.actions` | Downloads (per file: context `download`). |
| `addresses.after` | Addresses. |
| `payment_methods.before`, `payment_methods.method.actions`, `payment_methods.after` | Saved methods (per method: context `token`). |
| `account.cards`, `account.security`, `account.after` | Account details. |
| `subscription.sidebar`, `subscription.after` | Subscription view (context `subscription`). |

Add-on screens register their own views with `Account_Genius/Ui/Views/Register`
(`$views->register( 'my-view', array( 'areas' => …, 'sections' => …, 'regions' => … ) )`).

## Screens, widgets and forms from PHP

A complete add-on written only in PHP is in
[`examples/account-genius-loyalty`](../examples/account-genius-loyalty/README.md).

**Screens** (`MeuMouse\Account_Genius\Ui\Screens`): a whole panel page from a callback.

```php
add_action( 'Account_Genius/Ui/Screens', function ( Screens $screens ) {
	$screens->register( 'loyalty', array(
		'label'       => __( 'Loyalty points', 'my-plugin' ),
		'icon'        => 'gift',
		'description' => __( 'One point for each unit spent.', 'my-plugin' ),
		'render'      => fn( WP_User $user, array $query ) => array( Ui::metric( … ) ),
	) );
} );
```

The core adds the My Account endpoint (`endpoint`, default the id; rewrite rules flushed once), the
menu item and a navigation tab the merchant edits like the module ones, the Vue renderer and
`GET /customer/screens/{id}` (`?value=` is the endpoint value: `/loyalty/42/`). `title` (default the
label) and `visible` (`fn( WP_User $user ): bool`) are optional. `$query['preview']` is true in the
appearance editor: return sample data. Each screen is the view `screen-{id}` (its nodes are the
sections `content-1`, `content-2`…, plus the region `screen.{id}.after`), so other plugins change it
too. Without the panel, WooCommerce shows the nodes as plain HTML.

**Dashboard widgets** (`Ui\Widgets`): `add_action( 'Account_Genius/Ui/Widgets', fn( Widgets $widgets ) =>
$widgets->register( 'loyalty', array( 'label' => …, 'size' => 'third', 'render' => fn( int $user_id, array
$context ) => array( … ) ) ) )`. The widget joins the options of the Dashboard screen; its nodes come
with `GET /customer/dashboard` (`widgets.{id}`), so it never slows the first screen.

**Forms**: `Ui::form( $fields, $submit_label, $props )->action( Ui::request( 'POST', 'my-plugin/v1/x',
array( 'then' => 'reload' ) ) )`. Fields: `key`, `type` (text, email, number, tel, url, password,
date, textarea, select, checkbox, toggle, hidden), `label`, `hint`, `placeholder`, `required`, `value`,
`checked`, `options` (`value`, `label`). The values go in the request body (merged with the action's
`body`); a 422 answer with `data.fields` (field => message) shows each message under its field.

**Islands**: `echo account_genius_render_ui( $nodes );` in markup a plugin prints itself (its own
endpoint content, a shortcode). Inside the panel the element becomes the panel's components; elsewhere
it shows plain HTML of the nodes.

**Blocks for "sections" tabs**: `Account_Genius/Tabs/Section_Types` adds blocks the merchant picks in
the tab editor, next to text, cards, FAQ, call to action and links:

```php
add_filter( 'Account_Genius/Tabs/Section_Types', function ( array $types ) {
	$types['coupon'] = array(
		'label'  => __( 'Coupon', 'my-plugin' ),
		'fields' => array( array( 'key' => 'code', 'type' => 'text', 'label' => __( 'Code', 'my-plugin' ) ) ),
		'render' => fn( array $values, WP_User $user ) => array( Ui::copy_field( $values['code'] ) ),
	);
	return $types;
} );
```

`fields` are settings field definitions (drawn like module settings, values sanitized by type); the
values stay on the server and the panel gets the nodes of `render`.

## Sign-in providers (social login)

Other ways to sign in (a social login plugin, an SSO) register on `Account_Genius/Auth/Providers`
(`MeuMouse\Account_Genius\Auth\Providers`). Google and WhatsApp are providers too:

```php
add_action( 'Account_Genius/Auth/Providers', function ( Providers $providers ) {
	$providers->register( 'facebook', array(
		'label'   => __( 'Continue with Facebook', 'my-plugin' ),
		'labels'  => array( 'register' => __( 'Sign up with Facebook', 'my-plugin' ), 'account' => 'Facebook' ),
		'mark'    => array( 'source' => 'boxicons', 'name' => 'facebook', 'pack' => 'brands' ),
		'url'     => fn( string $context ) => my_plugin_login_url( $context ), // login or register
		'ready'   => fn() => my_plugin_is_configured(),
		'account' => array(
			'linked' => fn( int $user_id ) => my_plugin_linked_email( $user_id ), // '' when not linked
			'link'   => fn( int $user_id ) => my_plugin_login_url( 'link' ),
			'unlink' => fn( int $user_id ) => my_plugin_unlink( $user_id ),     // true or WP_Error
		),
	) );
} );
```

| Argument | Use |
|----------|-----|
| `label`, `labels` | Button text; `labels.register` on the registration screen, `labels.account` in "Connected accounts". |
| `mark` | Icon reference (brand logos: Boxicons `brands` pack), a Boxicons name, or `google` / `whatsapp`. |
| `url` or `start` | `url( $context )` is the page the button opens; `start` is a REST route (relative to the REST root) the panel POSTs `context` to, answering `url` (keep state server-side, like Google's PKCE flow). |
| `position`, `order`, `contexts` | `above` (default) or `below` the form; order among the providers; `login` and/or `register`. |
| `type` | `component` for providers the panel draws itself (WhatsApp's code form). |
| `ready` | Hide the button while the provider can't work. |
| `account` | A row of the "Connected accounts" card of the account details: what is linked, a link URL, unlinking (`DELETE /customer/connections/{id}`). |

**Second step**: `Account_Genius/Auth/Login_Challenge` (`$error`, `$user`) runs once the password
matched, inside the panel's sign-in: return a `WP_Error` to refuse it (a second factor, a confirmation);
nodes in its `challenge` data show under the message.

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
| `Account_Genius/Frontend/Frame_Ancestors` | `$ancestors` | Sources allowed to frame the panel (CSP `frame-ancestors`, `'self'` by default, plus `X-Frame-Options: SAMEORIGIN` while only the site may). Add the origin of an app that embeds My Account; an empty array sends no framing headers. |
| `Account_Genius/Frontend/Base_Path` | `$path` | Path the panel router is mounted on. |
| `Account_Genius/Frontend/Server_Endpoint` | `$endpoint` | Endpoint rendered by PHP for the request. |
| `Account_Genius/Customer/Boot_Payload` | `$payload`, `$user` | Data printed with the panel (add yours here). |
| `Account_Genius/Customer/Icon_Refs` | `$icon_refs`, `$modules` | Icons sent with the panel (runtime icons are never bundled), e.g. a brand logo: `array( 'source' => 'boxicons', 'name' => 'whatsapp', 'pack' => 'brands' )`. |
| `Account_Genius/Customer/Navigation` | `$items`, `$user` | Navigation items of a user. |
| `Account_Genius/Customer/Vue_Endpoints` | `$endpoints` | Endpoints the panel renders in Vue. |
| `Account_Genius/Navigation/Count_Sources` | `$sources` | Counters a tab can show: `key => array( 'label', 'callback' => fn( int $user_id ): int )`. |
| `Account_Genius/Navigation/Conditions` | `$conditions` | Visibility rules a tab can require: `key => array( 'label', 'callback' => fn( WP_User $user ): bool )`. |
| `Account_Genius/Customer/Endpoint_Keys` | `$keys` | Endpoints whose slug the panel needs. |
| `Account_Genius/Customer/Status_Tone` | `$tone`, `$status`, `$order` | Badge tone of an order status (applied after `Account_Genius/Orders/Statuses`). |
| `Account_Genius/Orders/Statuses` | `$statuses` | How each order status shows in the panel, WooCommerce's and those of plugins (key without "wc-" => `label`, `tone`, `icon`, `group`: tab of the order list, `step`: null or `array( 'after' => 'processing', 'label' => 'Shipped' )` to make it a step of the order progress, `stopped`: ends the progress). The merchant sets the same in Features → Order statuses; this filter runs after. When an order enters a status the time is kept (`_account_genius_status_dates`) and becomes the date of its step. |
| `Account_Genius/Orders/Status_Groups` | `$groups` | Tabs of the order list after "All": id => label (`open`, `completed`, `closed` have an empty label: the panel translates them). Statuses join a tab through their `group`. |
| `Account_Genius/Orders/Actions` | `$actions`, `$order` | Actions of an order in the panel, after WooCommerce's (`woocommerce_my_account_my_orders_actions`): `id`, `label` and `url`, or `request` (`method`, `path` under the REST root, `body`) for an action that calls a route without leaving the page (e.g. "Confirm receipt"). |
| `Account_Genius/Orders/Action_Meta` | `$meta`, `$id`, `$order` | How an order action looks and works: `icon`, `variant` (primary, secondary, outline, ghost, danger), `confirm` (question asked first) and `request` (turns a link action into an API one). Actions with a request reach the panel as a button node and reload the order afterwards. |
| `Account_Genius/Customer/Dashboard` | `$data`, `$user_id` | Data of GET /customer/dashboard (add the data your widget reads). |
| `Account_Genius/Orders/Tracker` | `$tracker`, `$order` | Steps at the top of an order (add shipped, delivered…). |
| `Account_Genius/Orders/Tracking` | `$tracking`, `$order` | Tracking numbers of an order: carrier, number, url, date. |
| `Account_Genius/Orders/Documents` | `$documents`, `$order` | Other documents of an order (receipts, certificates), shown as buttons: label, url. |
| `Account_Genius/Orders/Detail` | `$detail`, `$order` | Detail of GET /customer/orders/{id} (the Subscriptions module adds `subscriptions`). |
| `Account_Genius/Address/Response` | `$address`, `$user_id`, `$type`, `$context` | An address form: prefill `fields[].value`, explain what saving does (`notice`), add checkboxes (`options`: key, label, default) and send the customer elsewhere on leaving or after saving (`return_to`: `endpoint`, `value`). `$context` is the query of the page the form was opened on; after a save it has `saved`. |
| `Account_Genius/Payment_Methods/Method` | `$method`, `$token` | A saved payment method in the panel (add fields; the Subscriptions module adds `subscriptions`, `subscriptions_elsewhere`, `can_delete`, `delete_warning`). |
| `Account_Genius/Payment_Methods/Can_Delete` | `$allowed`, `$token`, `$user_id` | Refuse deleting a saved payment method: return a `WP_Error` (with a status). |
| `Account_Genius/Card_Vault/Write_Config` | `$allowed` | Return false to keep Account Genius from writing `ACCOUNT_GENIUS_VAULT_KEY` into wp-config.php (the merchant adds the line shown in the module's settings instead). |
| `Account_Genius/Card_Vault/Brands` | `$brands` | Card brands of the card vault (`id => label`; ids follow `app/src/shared/cards/brands.ts`). |
| `Account_Genius/Card_Vault/Checkout_Adapters` | `$adapters` | How the checkout finds a gateway's card fields: `gateway_id => array( 'number' => '#my-number', 'holder' => …, 'expiry' => … or 'month' and 'year' => …, 'cvv' => …, 'expiry_format' => 'MM/YY' \| 'MM / YY' \| 'MM/YYYY' )`, CSS selectors inside the gateway's fields box. Missing keys fall back to the generic detection (`autocomplete="cc-*"`, common names). |
| `Account_Genius/Payment_Methods/Types` | `$types` | How saved methods of each token type show (`WC_Payment_Token::get_type()` => `label`, `icon`, `card`: card face with brand and last digits, `details`: `fn( WC_Payment_Token $token ): string[]` lines under the name). CC and eCheck are built in; gateways add theirs (PayPal agreements, automatic Pix). |
| `Account_Genius/Payment_Methods/Brands` | `$brands` | Card brands with their own colors: slug of the token's `card_type` => `label`, `from`, `to`. They become properties of the "Payment cards" component of the appearance editor (`--ag-payment-card-<brand>-from` / `-to`), so the merchant can change them. |
| `Account_Genius/Payment_Methods/Add` | `$options` | Ways to add a method, one per gateway: `gateway`, `label`, `mode` (`server`: the "add payment method" page, where the gateway's scripts load; `redirect`: `url`; `component`: the component registered with `registerPaymentAddComponent()`, opened in a dialog) and `url`. Several options turn the "Add payment method" button into a menu. |
| `Account_Genius/Notifications/Customer_Note` | `$notification`, `$order` | Notification of a note the store sent; `$order` may be another order type (a subscription). |
| `Account_Genius/Search/Results` | `$results`, `$term`, `$user_id` | Groups of the panel search (add yours). |
| `Account_Genius/Subscriptions/Detail` | `$detail`, `$subscription` | Detail of GET /customer/subscriptions/{id}. |
| `Account_Genius/Reviews/Pending` | `$pending`, `$user_id` | Products a customer is asked to review (Reviews module): `product_id`, `name`, `image`, `url`, `order` (`id`, `number`), `date`. |
| `Account_Genius/Subscriptions/Confirmations` | `$confirmations` | Confirmation asked before a subscription action: action id => message (`cancel`, `suspend`; empty skips it). |
| `Account_Genius/Orders/Invoices` | `$invoices`, `$order` | Invoices of an order, shown in an "Invoice" card: `id` and `title` (required), `description`, `date` (WC_DateTime, DateTimeInterface, timestamp or UTC string), `reference` (`label`, `value`: copyable, e.g. an NF-e access key) and `documents` (label, url). Bling ERP fills it with the authorized NF-e and NFS-e. |
| `Account_Genius/Tabs/Localize` | `$tab` | A tab before it reaches customers (translations). |
| `Account_Genius/Tabs/Content` | `$html`, `$tab` | Rendered HTML of a content tab. |
| `Account_Genius/Tabs/Module_Endpoints` | `$endpoints` | Endpoints an active module brings to the navigation: menu key => `label`, `icon` (Boxicons name), `module`, `slug_option` (WooCommerce option of the URL slug), `count` (counter source the new tab starts with). Each gets a tab before "Log out", edited like the WooCommerce tabs (URL slug included) and added again if removed. The Subscriptions module adds `subscriptions`, the Reviews module `reviews`. |
| `Account_Genius/Appearance/Tokens` | `$tokens` | Global design tokens. |
| `Account_Genius/Appearance/Components` | `$components` | Styleable components: `label`, `targets`, `properties` (`--ag-<id>-<key>`). |
| `Account_Genius/Appearance/Layout` | `$options` | Layout options (e.g. dashboard widgets). |
| `Account_Genius/Appearance/Presets` | `$presets` | Ready-made looks. |
| `Account_Genius/Appearance/Site_Brand` | `$brand` | The site brand the panel falls back to when the brand options are empty: `name`, `tagline` (Settings → General), `logo`, `logo_id` (site logo), `icon` (site icon), `links`. |
| `Account_Genius/Preview/Data` | `$data` | Sample answers of the appearance preview, keyed by route path. |
| `Account_Genius/Security/Client_IP` | `$ip` | Client IP for rate limits (behind proxies). |
| `Account_Genius/Avatar/Image_Options` | `$options`, `$user_id` | How an uploaded profile picture is processed: `size` (side of the stored square, default 512), `mime` (`image/avif`, `image/webp`; `''` keeps the uploaded format), `quality` (1–100: 64 for AVIF, 80 for WebP) and `sizes` (smaller squares generated with it, default `96`, `192`). |
| `Account_Genius/Account/Details` | `$details`, `$user_id` | Account details GET /customer/account answers (add yours). |
| `Account_Genius/Account/Save_Errors` | `$errors`, `$input`, `$user_id` | Refuse account details: field => message. `$input['phone']` is the number normalized (`+` and digits), absent when not sent. |
| `Account_Genius/Auth/Register_Args` | `$args` | Extra fields POST /auth/register accepts (REST argument schema). |
| `Account_Genius/Auth/Register_Errors` | `$errors`, `$input` | Refuse a registration: add errors to the `WP_Error`, with `array( 'field' => 'phone' )` as data to show one under its field. `$input['source']` is `form` for the registration form, or the sign in service (`google`) for accounts it creates (`Auth_Service::register_external()`): ask for form fields only when it is `form`. |
| `Account_Genius/Auth/Register_Meta` | `$meta`, `$input` | User meta saved with a new account (`meta_input`: before `user_register` and `woocommerce_created_customer`). |
| `Account_Genius/Whatsapp_Login/Allow_User` | `$allowed`, `$user` | Whether an account may sign in with a WhatsApp code (default: not accounts with `manage_options`). |
| `Account_Genius/Whatsapp_Login/Phone_Meta_Keys` | `$keys` | User meta keys an account is found by from its WhatsApp number (`user_phone`, then Joinotify's `Joinotify/Otp_Login/Phone_Meta_Keys`). |
| `Account_Genius/Whatsapp_Login/Resend_After` | `$seconds` | Wait between two codes to the same number (default 60). |
| `Account_Genius/Ui/View/{view}` | `$manifest`, `$context` | Sections of a panel view (`View_Manifest`): hide, move, rename, wrap, replace, insert nodes, add table columns. See "Changing the panel views from PHP". |
| `Account_Genius/Ui/Region/{region}` | `$nodes`, `$context` | Nodes added at a fixed spot of a view (list in "Changing the panel views from PHP"). |
| `Account_Genius/Ui/Component_Defaults` | `$defaults` | Props every node of a component gets unless it sets them: component => props. |
| `Account_Genius/Tabs/Section_Types` | `$types` | Blocks add-ons offer to "sections" tabs: type => `label`, `fields` (settings field definitions), `render` (`fn( array $values, WP_User $user ): array` of nodes). |
| `Account_Genius/Ui/Catalog` | `$components` | Components nodes built in PHP may use: name => `props` (name => spec), `children`, `action` (true or the action types). Declare the components you register with `registerNodeComponent()` here. |
| `Account_Genius/Customer/Url_Notices` | `$notices` | Notices a redirect may show through `?ag_notice=<code>` (`Customer\Notices::url()`): code => `array( 'tone' => 'success'\|'info'\|'warning'\|'error', 'message' => … )`. For flows that end outside a WooCommerce session, such as a REST route the browser is sent to. |
| `Account_Genius/Google_Login/Allow_User` | `$allowed`, `$user` | Whether an account may sign in with Google or link a Google account (default: not accounts with `manage_options`). |
| `Account_Genius/Google_Login/Endpoints` | `$endpoints` | Google's OAuth endpoints (`authorize`, `token`), e.g. for tests. |
| `Account_Genius/Auth/Login_Challenge` | `$error`, `$user` | Ask for a second step once the password matched in the panel's sign-in: return a `WP_Error` (its `challenge` data: nodes shown under the message). |
| `Account_Genius/Google_Login/Redirect_Uri` | `$uri` | Redirect URI sent to Google (default: the `/auth/google/callback` route); it must match the one registered in Google Cloud. |
| `Account_Genius/Site_Menu/Items` | `$items`, `$user` | Items of the site account menu (shortcode `[account_genius_menu]`, Elementor widget) for a customer: `id`, `label`, `url`, `new_tab`, `icon` (icon reference), `count` (counter source), `danger`. |
| `Account_Genius/Site_Menu/View` | `$view`, `$user` | Data of the site account menu template before it renders: `id`, `atts`, `user`, `items`, `icons`, `account_url`, `register`. `$user` is null for visitors. |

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
| `Account_Genius/Reviews/Created` | `$comment_id`, `$user_id`, `$product` | A customer reviewed a product from the panel (a WooCommerce product review, maybe held for moderation). |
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
| `Account_Genius/Ui/Views/Register` | `$views` | Register panel views PHP can change (`Ui\Views::register()`). |
| `Account_Genius/Ui/View_Built` | `$manifest`, `$context` | A view manifest is ready (after the region and view filters). |
| `Account_Genius/Ui/Screens` | `$screens` | Register panel screens described in PHP (`Ui\Screens::register()`). |
| `Account_Genius/Ui/Widgets` | `$widgets` | Register dashboard widgets described in PHP (`Ui\Widgets::register()`). |
| `Account_Genius/Auth/Providers` | `$providers` | Register ways to sign in other than the password (`Auth\Providers::register()`, see "Sign-in providers"). |
