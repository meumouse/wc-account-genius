# AGENTS.md — Account Genius guide for AI agents and developers

Canonical entry point for working on Account Genius 3. Read it before editing anything. The phased
roadmap lives in [`docs/PLANO-V3.md`](docs/PLANO-V3.md); spike conclusions live in [`docs/spikes/`](docs/spikes/).
The architecture follows the Headpress plugin (same author): `/admin` for the PHP backend, `/app` for
the Vue frontend, REST routes as the only contract between them.

> **Free software, distributed through MeuMouse.** GPLv2 or later, shipped through the Modular
> Distribution Service (MDS) with the MDS PHP SDK. The license gates **updates and version downloads
> only**, never a feature. WordPress.org review rules still guide the code: no remote code, no external
> request before the owner enables the feature that makes it, no tracking, and no minified asset
> without its source (the zip ships only the Vite build `app/dist`; the source is public on GitHub,
> linked from the "Source code" section of `readme.txt`, which must stay in step).
> Check with Plugin Check: `wp plugin check wc-account-genius --use-pcpignore` (or the
> ".pcpignore" option of its screen). `.pcpignore` lists what never reaches the zip and must follow
> `scripts/build.mjs`. What remains is the MDS updater (`Update URI`, `License`) and the "wc" slug, by
> design: the plugin is not hosted on WordPress.org.

---

## 0. Golden rules

1. **API first.** Every capability is a REST endpoint (`account-genius/v1`) before it is a screen. The
   admin panel and the customer panel are clients of the same contracts; PHP renders mount points
   only (exception: the `server` renderer for third-party My Account endpoints).
2. **Components, not raw HTML.** Views compose components from `app/src/shared/ui`; native controls
   (`<button>`, `<input>`, `<select>`, `<textarea>`, `<table>`, `<a>`) exist only inside the component
   that owns them. Missing a piece? Create a reusable component.
3. **Tokens, not values.** Customer panel components read design tokens (CSS variables) only, so the
   appearance settings can restyle everything. No hard-coded colors, radii or shadows in views.
4. **Tailwind, not CSS.** The only `.css` files are the Tailwind entries in `app/src/styles/`. Variant
   maps live in `.ts` files next to their component (see `shared/ui/button.ts`).
5. **Extend, don't edit the core.** Features are modules; add-ons use `Account_Genius/...` hooks and the
   JS registry. If an add-on would need to edit the core, add the extension point.
6. **Match the surrounding code.** Style, naming and comment density follow the neighboring file.
7. **Don't invent APIs.** Confirm a symbol exists (repository, WooCommerce source, node_modules) before
   using it. Boxicons 3 names differ from Boxicons 2 (`bx-log-out` has no direct equivalent).
8. **Everything in the repository is written in English** (identifiers, comments, docblocks, commit
   messages, source strings). Users get pt_BR and es_ES through the i18n pipeline. The roadmaps in
   `docs/PLANO-V3.md`, `docs/PLANO-PAINEL-CLIENTE.md` (dashboard-style customer panel, phases
   PC1–PC8) and `docs/PLANO-EXTENSIBILIDADE.md` (inserting and modifying Vue panel components
   through PHP hooks on the API, plus integration registries; phases EX1–EX7),
   `docs/PLANO-COFRE-CARTOES.md` (encrypted card vault with checkout autofill and the 3D card;
   phases CV1–CV7) and `docs/PLANO-MODERN-WEB.md` (Chrome's Modern Web Guidance applied to the
   front end: forms, accessibility, native overlays, motion; waves MW1–MW3) are the only Portuguese
   documents, written for the product owner.
9. **No authorship or tool attribution** in commits, PRs, docblocks or changelogs.
10. **Don't commit, push, publish or run destructive commands** without an explicit request.
11. **`legacy/v2/` is read-only reference** for the migration (phase 1). It is never loaded or shipped.
12. **Reuse before you add.** Before writing a component, composable, type, helper, PHP service or REST
    route, look for one that already covers it (`shared/ui`, `shared/composables`, `shared/*.ts`,
    `admin/src`) and use it, extend it with a prop, variant or slot, or move the shared part into a
    common piece both callers use. Two copies of the same structure (two page headers, two
    description lists) are a bug to fold, not a pattern to follow.

---

## 1. Requirements

PHP 8.1+, WordPress 6.8+, WooCommerce 9.0+ (HPOS and cart/checkout blocks declared compatible).
Tooling: Node 24, Composer 2. Avoid PHP functions newer than 8.1 (`array_find`, `json_validate`…):
they parse on 8.1 but fatal at runtime, and `npm run lint:php` can't catch them.

## 2. Layout

```
wc-account-genius.php      Bootstrap: PHP check, autoload, MDS SDK loader, Plugin::boot()
admin/                     PHP backend — PSR-4 MeuMouse\Account_Genius\ => admin/src/
  src/Core/                Plugin (kernel), Container, Activator/Deactivator/Upgrader, Capabilities,
                           Compatibility, Dependencies, License (MDS), Logger, Vite_Manifest, Functions.php
  src/Settings/            Field, Field_Types, Schema_Registry, Repository (schema-driven settings)
  src/Modules/             Module_Interface, Abstract_Module, Module_Registry + modules (General,
                           Dashboard, Avatar, Subscriptions, Whatsapp_Login, Google_Login,
                           Order_Statuses, Reviews, Card_Vault)
  src/Rest/                Abstract_Route, Route_Registry, Middleware/, Routes/{Admin,Customer,Auth}/
  src/Security/            Rate_Limiter
  src/Account/             Tab_Repository (navigation tabs), Tab_Endpoints (rewrite endpoints, menu)
  src/Appearance/          Token/Component/Layout_Schema, Css_Compiler, Repository, Appearance_Service,
                           Preset_Registry, History (saved versions)
  src/Icons/               Icon_Ref, Icon_Catalog, Svg_Sanitizer, Custom_Icon_Repository, Icon_Resolver
  src/Ui/                  Ui (factory), Node, Action, Catalog, Sanitizer: panel UI described in PHP
  src/Customer/            Orders, Downloads, Address, Account, Payment_Methods, Dashboard services
  src/Integrations/        Block (account-genius/panel), Theme_Compatibility, Cache, Multilingual
  src/Site_Menu/           Account_Menu (shortcode [account_genius_menu], classic menu items), Elementor_Widget,
                           Views/account-menu.php: the account menu of the site header
  src/Auth/                Auth_Service (login, register, lost/reset password, logout)
  src/Tools/               Tools_Service (export, import, reset, system status)
  src/Migration/           V2_Migrator, Legacy_Icon_Map
  src/Admin/               Menu (top-level menu: Settings, Tools, License), Assets, Views/App_View (mount point)
                           Plugin_Row ("Check for updates" link in the plugins list)
  src/Frontend/            Render_Mode, Renderer (Canvas/Classic), Assets, Boot_Payload, Preview,
                           Preview_Data, Frame_Options (frame-ancestors / X-Frame-Options on panel
                           pages), Views/canvas.php
uninstall.php              Caps and events always; data only with general.delete_data_on_uninstall
tests/                     PHP harnesses run inside the dev site (run.php + *-test.php)
app/                       Vue 3 + TypeScript + Vite + Tailwind CSS 4 (npm workspace of the root package)
  build/                   Vite plugins (boxicons-catalog.ts → dist/icons/boxicons.json)
  src/admin/               Admin entry: main.ts, App.vue, router (query string), pages/
  src/customer/            Customer entry: main.ts, App.vue, router (history), stores/, layouts/,
                           components/, views/ (+ views/auth/), extensions.ts (window.accountGenius)
  src/site-menu/           Site menu entry (no Vue): menu.ts, behavior of the PHP-rendered account menu
  src/plugin-row/          Plugins list entry (no Vue): update-check.ts, in-place "Check for updates"
  src/checkout/            Checkout entry of the card vault: "Fill with a saved card" (fill.ts)
  src/shared/              ui/ (components), nodes/ (UiNodeRenderer), icons/, api/, i18n/, cards/,
                           composables/, commerce.ts
  src/styles/              tailwind.css (shared), admin.css, customer.css, site-menu.css
scripts/                   build.mjs, version.mjs, env.mjs, lint-php.mjs, release-info.mjs, bridge-v2.mjs
brand/                     Logo (SVG, white variant, 1080px PNG) for the admin and the MDS product page
docs/                      Roadmap, spikes, API docs
legacy/v2/                 Version 2 source, migration reference only
```

examples/ holds PHP-only add-ons (`account-genius-loyalty`, `account-genius-shipping-status`,
`account-genius-social-login`) and `types/account-genius.d.ts` (types of the JavaScript API for add-ons;
keep it in step with `customer/extensions.ts`), none shipped in the zip; docs/extending.md
lists every hook and the JavaScript APIs, docs/compatibility.md the theme and plugin matrix.

### 2.1 Core contracts

- **Modules** implement `Module_Interface` (usually through `Abstract_Module`): `id()`, `label()`,
  `settings()`, `register( Container )` (always), `boot()` (only when available and enabled),
  `routes()`, `customer_config()`. Add-ons register theirs on `Account_Genius/Modules/Register`.
  Enabled states live in `account_genius_modules`; core modules can't be toggled.
- **Settings** are declared as field definitions (`Settings\Field`: type, default, visibility, section,
  depends_on, options…) and stored in `account_genius_settings` (`[module => [key => value]]`).
  `visibility: public` values reach the customer panel; the rest stay in the admin. Validation errors
  are `422 account_genius_validation_failed` with `data.fields`. A field with `option` reads and writes
  that WordPress option instead (toggles as `yes`/`no`; only changed values are written; never exported):
  the General screen edits WooCommerce's Accounts & Privacy settings this way (`wc_*` keys).
- **REST routes** are one class per method + path extending `Rest\Abstract_Route`, with a `scope`:
  `admin` (capability), `customer` (logged-in user, no-store, rate limits), `auth` (anyone, no-store,
  rate limits) or `public`. Routes declare `args()` (request schema), `schema()` (response schema for
  non-admin scopes) and `rate_limits()`. Errors are `WP_Error( 'account_genius_<code>', …, [ status ] )`.
- **License (MDS)** gates updates and version downloads only. Product slug `wc-account-genius` (SDK hooks
  and options `mds_wc_account_genius_*`). The public product keys are bundled in `Core\License` or set in
  wp-config.php (`ACCOUNT_GENIUS_MDS_API_KEY`, `ACCOUNT_GENIUS_MDS_PUBLIC_KEY`); without them the SDK
  is not registered and the license screen says licensing is unavailable. SDK `^1.4`: activation
  failures carry the SDK's diagnosis (`ApiException::user_message()`: blocked HTTP, site clock, CA
  certificates, timeout) to the license screen.
  The plugin row meta carries "Check for updates" (`Admin\Plugin_Row`, same format as Parcelas
  Customizadas Pro): without JavaScript it is a nonced admin-post handler that redirects back with
  `?account-genius-update-check=<result>` and a notice; with JavaScript the `plugin-row` entry posts to
  `/admin/updates/check` and shows its `outcome` below the row as core's update row (an installable
  update keeps core's `update-link`, so updates.js updates in place). Both read
  `License::check_updates()` and `Plugin_Row::outcome()`.
- **Appearance**: `Appearance\Token_Schema` (global tokens) and `Component_Schema` (per-component
  properties, `--ag-<component>-<property>`, defaulting to `{global.token}` references) are the source
  of truth; `Css_Compiler` emits every variable on `#ag-customer` (light, `[data-ag-theme=dark]`,
  `auto` media query), cached by `Appearance_Service::customer_css()` and printed inline. Only
  overrides are stored (`account_genius_appearance`). Components read their properties with
  arbitrary-value utilities: `ag:bg-(--ag-button-primary-bg)`, `ag:[font-weight:var(--ag-button-font-weight)]`.
  A new visual property means: a Component_Schema entry + the utility in the component. Each
  component lists its `targets` (the `data-ag-component` names it styles) for click-to-edit.
- **Visual customizer** (admin `&tab=appearance`): presets (`Preset_Registry`, filter
  `Account_Genius/Appearance/Presets`) replace the overrides; every save is a version
  (`History`, last 20, `account_genius_appearance_history`). The preview is the real My Account page in
  an iframe (`?ag_preview=<nonce>`, `FrontendPreview`) with sample data (`Preview_Data`, same shapes
  as the customer routes; tests/customizer-test.php checks them) driven over postMessage
  (`shared/preview/protocol.ts`, docs/api/admin.md). The editor compiles the stylesheet in the
  browser with `compileCss()` (`shared/tokens`), which must stay identical to `Css_Compiler`.
  Its toolbar toggles a fullscreen mode (`admin/composables/useFullscreen.ts`, remembered in
  localStorage): the shell hides its header and tabs and turns `#ag-admin` itself into a fixed layer
  over the wp-admin bar and menu, so the portal still stacks inside it. Leaving a wide screen ends it.
- **Icons**: uploads are sanitized (`Icons\Svg_Sanitizer`, enshrined/svg-sanitize) and stored as the
  private post type `ag_icon`; `Icons\Icon_Resolver` turns references into payload data (Boxicons
  data cached in `account_genius_icon_cache`, so front-end requests never read the catalog).
- **Version 2 migration** (`Migration\V2_Migrator`) runs once on `admin_init` when 2.x options exist,
  writes the report to `account_genius_v2_migration`, queues the old license key for MDS activation
  and never deletes the 2.x options (rollback safety; removal planned for 3.1).
- **Version 2 license** (`License::activate_legacy_key()`): when the 2.x options say the license is
  active (`wc_account_genius_license_status` = `valid`, or the license file activation) or the
  migrator queued a key, the next admin load of a license manager activates that key on MDS (also the
  cron event and `POST /admin/license/legacy`, the License screen's "Try again"). The outcome is kept
  per key hash in `account_genius_legacy_license`: activated, refused and skipped (a version 3 key
  was already there) are final, so a later deactivation sticks; an unreachable server is retried
  hourly, five times. `summary().legacy` feeds the License screen notice.

## 3. Backend conventions (PHP)

- WordPress Coding Standards (`phpcs.xml.dist`), **tabs**, `array()`, spaces inside parentheses.
- `defined( 'ABSPATH' ) || exit;` at the top of every file. One class per file, file name = class name.
- Classes `Studly_Snake_Case`; methods, properties and variables `snake_case`; interfaces end in
  `_Interface`, abstract classes start with `Abstract_`. Type declarations everywhere PHP 8.1 allows.
- Docblocks on classes, methods and hooks with `@since` (first version, never changed) and `@version`
  (last change). Classes also carry `@package MeuMouse\Account_Genius\<Dir>` and `@author MeuMouse.com`.
- Services are lazy factories in the container (`Plugin::register_services()`); hooks are wired in
  `register_hooks()` methods, never in constructors.
- Sanitize on input (route `args`), escape on output, `$wpdb->prepare()` with `%i` for table names.
- Orders only through WooCommerce CRUD (`wc_get_order()`), never post meta (HPOS).
- `phpcs:ignore` only with the exact sniff code and a reason after `--`.

## 4. Frontend conventions (Vue)

- `<script setup lang="ts">`, Composition API, Pinia for shared state, native `fetch` through
  `shared/api/client.ts` (`createApiClient(config)`), no axios.
- **Entries of one build.** `src/admin/main.ts`, `src/customer/main.ts` and `src/checkout/main.ts`
  (card vault, checkout pages only) share the chunks of `src/shared`. PHP enqueues them through `Core\Vite_Manifest` as ES modules, **without** a `?ver=`
  query (the file name carries the hash; a query would make lazy chunks load a second app copy).
- Mount points: `#ag-admin` (admin), `#ag-customer.ag-root` (customer). Each entry refuses to mount
  twice. Each `App.vue` wraps the UI in an `ag:@container` element followed by `<div data-ag-portal />`.
  Fixed overlays (modals, drawers, the bottom bar) teleport to that portal (`<Teleport defer
  to="[data-ag-portal]">`): it stays inside the mount point, so the reset and the tokens apply, but
  outside the container, which would otherwise become their containing block. Never teleport to `body`.
  Inside teleported overlays container variants never match: use viewport ones (`ag:sm:`).
- **Container queries, not breakpoints.** The panel may live in a narrow theme column on a wide
  screen, so layout utilities use the container variants (`ag:@3xl:grid-cols-2`), not `ag:md:`.
  Only things tied to the device itself (the phone bottom bar, the Canvas shell, which owns the
  viewport) read the viewport. Reference widths to test: 320, 390, 768, 1024, 1280 and 1536 px
  (docs/PLANO-PAINEL-CLIENTE.md §5). Touch targets ≥ 44 px, `dvh` instead of `vh`, safe-area
  insets on fixed bars, nothing that only works on hover, tables turn into cards when narrow, dialogs
  become bottom sheets on phones (`Modal`; `Popover`/`Dropdown` with `sheet`), the actions of a
  page form go in `ActionBar` (sticky at the bottom of a narrow panel, above the tab bar through
  `--ag-bottom-bar`), and buttons show a pressed state (`ag:active:`).
- **Overlays**: `Modal` (dialog), `Drawer` (off-canvas side or bottom panel) and the command
  palette trap the focus through `composables/useFocusTrap.ts`; `Popover` (anchored panel) and
  `Dropdown` (menu built on it: links, router links, separators, arrow keys) close on outside clicks
  and Escape; with `sheet` they open as a bottom sheet below 640px (in the portal, focus trapped).
  Stacking order: popovers `z-[60]`, bottom bar and tab bar `z-[9990]`, drawers and sheets `z-[99990]`, dialogs
  `z-[99999]`, toasts `z-[100000]`, select lists `z-[100010]`, tooltips `z-[100020]`.
- **Tooltips, never `title`**: wrap the control in `Tooltip` (no extra markup: its attributes land on
  the control). It shows on hover and keyboard focus (not on touch taps), closes on Escape, flips when
  there is no room and is teleported to the portal; colors from `--ag-tooltip-*`. `IconButton`
  shows its `label` as a tooltip already (`tooltip` prop: side or `false`). Pass `:describe="false"`
  when the text repeats the control's accessible name; otherwise it becomes its description.
- Customer routes use `createWebHistory(baseUrl)` over the real My Account URLs; admin routes live
  in the query string of the wp-admin screen (`router/queryHistory.ts`: the route
  `/features?module=google_login` is `admin.php?page=account-genius&tab=features&module=google_login`;
  `#/…` URLs of 3.0.x are rewritten on load). Screen state worth linking to is a query argument read
  through `useQueryParam()` (`composables/useQueryState.ts`: writes replace the history entry, defaults
  stay out of the URL, query changes never ask about drafts): `module` (Features dialog), `edit` /
  `add` (Navigation tab editor), `panel`, `component`, `scheme`, `preview`, `device`, `colors`,
  `dialog=history` (appearance editor) and, on any screen, `field=<setting key>`, which scrolls to and
  highlights that setting row (`data-ag-setting`). PHP links build them with
  `Admin\Menu::url( 'settings', array( 'tab' => 'features', 'module' => 'google_login' ) )`.
- **Admin panel** (`src/admin`): `Admin\Menu` registers the top-level **Account Genius** menu with
  three wp-admin screens (Settings `account-genius`, Tools `account-genius-tools`, License
  `account-genius-license`). Each mounts the same app with `data-page`; `screen.ts` reads it
  (`currentPage`, `pageUrl()`). The Settings sections are listed once in `router/index.ts`
  (`screens`: tabs and routes); Tools and License are `pageScreens`. State comes from `stores/app.ts` (GET /admin/bootstrap); every route has a typed function
  in `api.ts`. Module settings render from their PHP schema through `schema/SchemaForm.vue` and
  `ModuleSettingsCard` (save, discard, 422 field errors): adding a setting needs no Vue code. Field
  types map to components in `schema/registry.ts`. Optional modules (core and add-on) live on the
  Features screen (`&tab=features`, `pages/FeaturesPage.vue`): one `FeatureCard` each (switch, then a
  "Configure" dialog with the module's schema, like the Joinotify integrations; brand logos such as
  `GoogleMark` and `WhatsappMark` replace the icon through `featureMarks.ts`); the draft lives in
  the card (`composables/useModuleSettings.ts`, shared with `ModuleSettingsCard`), so the save bar sees it
  after the dialog closes.
- **Customer panel** (`src/customer`): the boot payload (`window.accountGeniusCustomer.boot`, built by
  `FrontendBoot_Payload`) carries the user, the navigation, the layout, icons and notices, so the
  first screen renders without a request. Notices (the boot payload's WooCommerce notices and every
  `useToasts()` call) show as toasts: `ui/ToastStack` (the settings screens' toast too) reads the
  `toast` component tokens (`--ag-toast-*`) and the layout options `toast_position`, `toast_style` (`header` / `minimal`) and
  `toast_duration` (errors stay until dismissed); the preview shows sample toasts while the toast
  component or a toast option is being edited. Each navigation item has a renderer: `vue` (a view in
  `router/index.ts`), `server` (HTML rendered by PHP into `#ag-server-content.ag-raw`, moved into the
  panel by `ServerView`; third-party endpoints keep working) or `link`. Views load data with
  `useResource()` and show loading/empty/error states through `ViewState`. Guests get `GuestLayout`
  (login, register, lost and reset password through the auth routes). Add-ons extend the panel with
  `window.accountGenius.registerRoute()` / `registerWidget()` (or queue calls in
  `window.accountGeniusAddons` before the app loads). Add-on routes are registered before the router
  is installed (installing it resolves the URL). Endpoints added by other plugins without a tab show
  up in the navigation before "Log out" (`server` renderer unless listed in
  `Account_Genius/Customer/Vue_Endpoints`). Tabs reach customers through `Tab_Repository::display()`
  (`Account_Genius/Tabs/Localize`, where WPML/Polylang translate them); `all()` is the raw list.
  The URL slugs of the WooCommerce tabs are edited in the tab editor and saved in the WooCommerce
  settings (`Account\Endpoints::save_slugs()`, options `woocommerce_myaccount_*_endpoint`), never in
  `account_genius_tabs`: GET /admin/tabs adds `slug` to those tabs. Active modules bring their
  endpoints as tabs edited the same way (`Account_Genius/Tabs/Module_Endpoints`, `module` on the tab:
  the Subscriptions tab and `woocommerce_myaccount_subscriptions_endpoint`); a removed module tab
  comes back before "Log out" while the module is active.
- **Navigation model**: the tab list is ordered and flat. A `heading` tab is a group title: the tabs
  after it, up to the next heading, belong to that group (`group` on each navigation item). A tab may
  nest under another (`parent`, one level), show a `badge` ("New"), a counter (`count`: a source of
  `Account\Navigation_Counts`, loaded after the first render from `/customer/navigation/counts`), a
  visibility `condition` and a `highlight`. `useNavigation()` returns `tree` (vertical menus: groups and
  submenus) and `items` (flat, children after their parent: bottom bar, scrolling tabs). Every menu
  renders through `NavMenu`.
- **Dashboard** (`views/DashboardView.vue`): the widgets of `dashboard_widgets`, in order, on a grid
  of 12 columns (6 on medium containers, 1 on phones); each takes its width from `dashboard_sizes`
  (full, two_thirds, half, third: set on the Dashboard screen). Data components: `MetricCard`
  (+ `TrendBadge`, `Sparkline`), `ChartBar`, `ChartArea`, `ChartDonut` (own container),
  `Progress` (bar or ring), `Segmented`, `List`. Charts are SVG drawn at the measured width
  (`shared/charts/scale.ts`), colored by `--ag-chart-1…6`, with a visually hidden data table; no chart
  library.
- **Purchases**: the order list (`OrdersView`) keeps its filters in the URL query (`tab`, `q`, `period`,
  `order`), shows `OrderRow` rows, `OrderCard` cards or an `Table` (`orders_layout`) and pages
  with `LoadMore` or `Pagination` (`list_pagination`). The order view adds `OrderTracker`, tracking
  numbers (`CopyValue`), invoices (`InvoiceItem`, filter `Account_Genius/Orders/Invoices`: Bling ERP
  hands its NF-e/NFS-e there) and documents. Downloads are grouped by product; saved cards show a card face
  in the brand's colors (`PaymentMethodCard`).
- **Saved payment methods** (`Payments\Method_Types`, service `payments.types`): token types
  (`describe()` adds `kind`, `type_label`, `icon`, `details` to each method), card brand colors as the
  "Payment cards" appearance component (`PaymentMethodCard` paints the face with
  `--ag-payment-card-<brand>-from/-to` and falls back to the primary colors: no hex in the component)
  and the ways to add a method (`add_options`: `server` page, `redirect`, or a gateway component in a
  dialog through `registerPaymentAddComponent`). Filters `Account_Genius/Payment_Methods/Types`,
  `Brands`, `Add`.
- **Sign-in providers** (`Auth\Providers`, service `auth.providers`, action `Account_Genius/Auth/Providers`):
  Google (module, `start` route) and WhatsApp (`type` component) register there like social login
  plugins. `boot.auth_providers` orders the buttons of `LoginView` (above or below the form; Google keeps
  `GoogleButton`, others use `components/auth/ProviderButton.vue`); providers with `account` fill the
  `connections` of GET /customer/account (`ConnectedAccountsCard`, section `connections` of the account
  view; DELETE /customer/connections/{id}). `Auth_Service::login()` runs
  `Account_Genius/Auth/Login_Challenge` through an `authenticate` filter at priority 99, so a refused
  second step never sets the cookie; its `challenge` nodes show under the error.
- **Order statuses** (`Customer\Order_Statuses`, service `customer.statuses`): every status of
  `wc_get_order_statuses()` (plugins' included) gets a tone, icon, list tab (`group`), optional progress
  step (`step.after`, `step.label`, dates from `_account_genius_status_dates`) and `stopped`. Defaults,
  then the merchant's choices (module `order_statuses` on the Features screen: one object field per
  status, keys through `Order_Statuses::field_key()` since settings keys can't hold "-"), then
  `Account_Genius/Orders/Statuses`. `Formatter::status()` adds `icon`; `Orders_Service::tracker()`
  inserts the steps; `boot.order_groups` drives the tabs of `OrdersView`. Order actions take
  `icon`/`variant`/`confirm` and API requests (`Account_Genius/Orders/Actions`, `Action_Meta`), sent as
  a button node.
- **Profile** (`AccountView`): `ProfileHeader` (avatar with change/remove, customer since,
  completeness ring; pictures of any size: the browser shrinks them to 1024 px with `shared/image.ts`
  and `Avatar_Service` stores a 512 px square in the `output_format` setting, AVIF by default, WebP
  when chosen or when the server can't write AVIF; filter `Account_Genius/Avatar/Image_Options`), personal information (with the account phone) and password in `Modal`
  dialogs, addresses, signed-in devices (`SessionItem`, `Customer\Security_Service`: sessions identified by an HMAC fingerprint,
  never their verifier; masked IPs) and personal data requests through the WordPress privacy tools
  (General settings `show_sessions`, `privacy_export`, `privacy_erasure`). Guests in Canvas mode get
  the split sign-in screen (`auth_layout`, brand panel tokens `--ag-auth-*`). Its layout options
  (`auth_layout`, `auth_image`, `auth_title`, `auth_text`) are edited in the appearance editor and in
  the "Sign-in screen" card of the General screen (`components/SignInScreenCard.vue`, layout save).
- **Store brand from the site**: `Appearance\Site_Brand::get()` (filter `Account_Genius/Appearance/Site_Brand`)
  reads the WordPress title and tagline, the site logo (`custom_logo`, else `site_logo`) and the site
  icon. It fills `boot.store` (`name`, `tagline`, `logo`, `icon`) and `site` of GET /admin/appearance;
  empty brand options fall back to it (`canvas_logo` → site logo, `auth_title` → title, `auth_text` →
  tagline, the monogram → site icon), and the admin shows those values as placeholders and hints.
  Never copy them into the layout options: a change in Settings → General must reach the panel.
- **Sign in with WhatsApp** (module `whatsapp_login`, requires Joinotify): `components/auth/WhatsappLogin.vue`
  (`PhoneInput` → POST /auth/whatsapp/request, `OtpInput` → /auth/whatsapp/verify) on the sign-in
  screen, first or second (`default_method`). `Modules\Whatsapp_Login\Whatsapp_Login_Service` is the
  only code that touches Joinotify classes: Joinotify sends and checks the code (`Otp_Code`, its OTP
  channel, sender and AUTHENTICATION template; its own login form may stay off); Account Genius finds
  the account by number (strict match, one account only, no `manage_options` accounts by default),
  rate limits and signs in. `boot.modules.whatsapp_login.ready` is false while Joinotify can't deliver.
  The phone the registration asks for (General setting `register_phone`, see Phone numbers) is the
  WhatsApp number: through the `Account_Genius/Auth/Register_*` hooks the module makes it unique,
  confirms it and saves `joinotify_user_phone` before `user_register` (Joinotify's workflows and Cloud
  Sync read it), and Joinotify's marketing consent checkbox shows when Cloud Sync asks for it. The WhatsApp number is the
  account phone (`Customer\Phone`), edited in the profile too: one account per number, Joinotify's copy
  follows it (`Account_Genius/Account/Phone_Changed`).
  Numbers are confirmed with a Joinotify code (`verify_register` on registration, the
  `WhatsappNumberCard` in the profile, `WhatsappVerifyBanner` on the dashboard until done; a WhatsApp
  sign in confirms too): `account_genius_whatsapp_verified` user meta, `whatsapp_state()`,
  `Account_Genius/Whatsapp_Login/Verified`. Confirming only marks the number: Joinotify's order
  messages are unchanged. Every code step uses `components/auth/WhatsappCodeForm.vue` and
  `composables/useWhatsappCode.ts`. Its Features card says it needs Joinotify and an active Joinotify
  account (`notice()`, a warning while Joinotify can't deliver) and installs and activates Joinotify
  from WordPress.org (`Core\Plugin_Installer`, POST /admin/plugins/install, keys of `Core\Dependencies`
  with `plugin` and `wporg`).
- **Sign in with Google** (module `google_login`, no plugin needed): `components/auth/GoogleButton.vue` (with
  `shared/icons/GoogleMark`, Google's own colored G: the one brand mark outside the tokens) above or below the sign in
  and registration forms (`button_position`) → POST /auth/google/start → Google → GET
  /auth/google/callback, which redirects to My Account with `?ag_notice=<code>` (`Customer\Notices::url()`,
  messages from `Account_Genius/Customer/Url_Notices`; `App.vue` drops the argument once shown).
  `Modules\Google_Login\Google_Client` is the only code that talks to Google; `Google_Login_Service` runs
  the OpenID Connect code flow with PKCE (single-use state transient bound to the browser by the
  `account_genius_google` cookie; claims checked, signature not needed: the token comes from the token
  endpoint over TLS), finds the account by Google id (`account_genius_google_sub` user meta), then by
  verified e-mail (`link_existing`), or creates it with `Auth_Service::register_external()` (hooks get
  `source: google`; the WhatsApp number is not asked for). No `manage_options` accounts by default, no
  Google token stored. The account details link and unlink it (`GoogleAccountCard`, /customer/google/link);
  `import_avatar` takes the Google picture through `Avatar_Service::upload( …, sideload: true )`.
  The client secret is a `secret` settings field (write only: the admin gets `secrets.<key>`, an empty
  value keeps it, `null` removes it, exports skip it) and the redirect URI a `copy` field (`value_callback`,
  never stored); `ACCOUNT_GENIUS_GOOGLE_CLIENT_ID` / `_SECRET` in wp-config.php win over both.
- **WooCommerce Subscriptions** (module `subscriptions`): `Modules\Subscriptions\Subscriptions_Service`
  shapes the list and detail and runs the auto-renew toggle (POST /customer/subscriptions/{id}/auto-renew);
  every other change is a link Subscriptions processes itself (status, items, switching, early
  renewal: `early_renewal.pay_url` in the panel dialog), rebased on the subscription page and
  unescaped by `link()`; `confirm` texts open `ConfirmDialog` first. `Panel_Integration` does
  what Subscriptions does on the classic pages but can't over REST (it reads `$_POST`/`$_GET`):
  through `Account_Genius/Address/*` (a form opened with `?subscription=` updates that
  subscription; the `update_all_subscriptions` option updates every active one),
  `Account_Genius/Payment_Methods/*` (cards that renew subscriptions: counts, deletion moved to
  another card or refused, POST /customer/payment-methods/{id}/subscriptions), order detail,
  notifications and search. Gift recipients reach their subscriptions through `view_order`.
  Links use the My Account page of the site, never `get_view_order_url()` (headless setups move it).
- **Card vault** (module `card_vault`, off by default; customers get it only after the merchant turns
  on `acknowledged`, over HTTPS, with libsodium): cards saved for the checkout to fill in, apart from
  the gateway's tokens (`components/vault/CardVaultSection` on the payment methods screen). The
  browser does the cryptography (`shared/cards/vault-crypto.ts`, WebCrypto only): PBKDF2-SHA256
  (600,000 iterations) of the vault password → HKDF `auth` hash (the server keeps an HMAC of it) and,
  with the per-customer server share released on unlock, the KEK that wraps the AES-GCM vault key;
  cards are sealed with AAD `account-genius:card:<user>:<uuid>`. The vault key lives in memory as a
  non-extractable `CryptoKey` until the vault locks itself (`lock_minutes`); `createCardVault()`
  (`shared/cards/vault-client.ts`) runs it for the panel and the checkout. The server
  (`Modules\Card_Vault\Card_Vault_Service`, user meta `account_genius_card_vault`) never gets a
  number, a password or the security code (no field asks for it); its share is encrypted with
  `ACCOUNT_GENIUS_VAULT_KEY` (wp-config.php) or the generated `account_genius_vault_key` option.
  `Card_Vault\Config_Writer` moves that generated key (the same bytes, so existing vaults keep
  opening) into wp-config.php on `admin_init` for administrators, when the file and its folder are
  writable: above WordPress's "stop editing" comment (or the wp-settings.php line), through a
  temporary file renamed over the original; never twice, never on multisite or with
  `DISALLOW_FILE_MODS`, off with `Account_Genius/Card_Vault/Write_Config`. Failures retry after a day
  (`account_genius_vault_key_config`) and the "Configure" dialog shows the line to add by hand (a
  `copy` field). Once the constant holds the stored key, the option is deleted.
  Unlock counts wrong passwords (15 minutes after five, a day after ten); writes need the vault
  `session` (HMAC, bound to the login session). Reset (forgotten password) deletes the cards and
  needs the account password or an e-mailed code. The 3D card is `CreditCard` (container units,
  `--ag-credit-card-*` tokens, Boxicons brand marks; other brands show their name) and
  `CardForm` types into it. On the checkout, `Checkout_Integration` loads `src/checkout` for
  customers with cards (classic, order-pay or Checkout block; `checkout_classic` /
  `checkout_blocks`); its root is an `#ag-customer` element at the end of the page (dialogs get the
  panel's reset and tokens) and the button is teleported into the chosen gateway's fields box
  (`.ag-vault-fill`, tokens copied to that class). `fill.ts` finds fields by
  `Account_Genius/Card_Vault/Checkout_Adapters` selectors or `autocomplete="cc-*"` and common names,
  sets values through the native setter plus input/change events (React-controlled inputs of the
  block notice them) and focuses the security code; `window.accountGeniusCardFillers[gateway]` fills
  forms selectors can't describe. Fields in iframes can't be filled: no button there.
- **Review requests** (module `reviews`, off by default, available while WooCommerce product reviews are
  on): `Modules\Reviews\Reviews_Service` lists the products of the customer's orders that reached one
  of the `statuses` (completed by default), after `delay_days` and within `max_age_days`, one entry per
  product (a variation counts as its parent), without the reviewed ones or those skipped ("Not now",
  user meta `account_genius_reviews_skipped`). `views/ReviewsView.vue` ("To review" / "My reviews",
  `RatingInput` in an `Modal`; stars drawn by `Rating`, tokens `--ag-rating-*`) posts to POST
  /customer/reviews, which creates a WooCommerce product review through `wp_new_comment()` (moderation,
  flood and duplicate checks, store e-mails, "verified owner") with the `rating` meta, then recounts
  the product rating (`WC_Comments::clear_transients()`). The endpoint `reviews` (slug option
  `account_genius_reviews_endpoint`) is a module tab with the `reviews` counter (`count` of
  `Account_Genius/Tabs/Module_Endpoints`); `ReviewRequestBanner` shows on the dashboard
  (`dashboard_notice`, `boot.modules.reviews.pending`/`latest`) and the bell gets a `review_request`
  notification when an order reaches a status (`notify`; delayed through Action Scheduler,
  `account_genius_review_request`).
- **Phone numbers** use `PhoneInput` on intl-tel-input (the library Joinotify uses): flags, search,
  formatting, validation (`v-model:valid`; mobile only unless `:mobile-only="false"`). The library, its
  stylesheet and libphonenumber load on demand (never on the first screen); the widget sits in `.ag-raw`
  with theme-proof rules in `styles/customer.css`, and `build/scope-css-globals.ts` moves its `:root`
  variables to the mount points. Numbers travel and are stored in E.164 (`+5511987654321`) and are shown
  with `useFormattedPhone()` (`shared/phone.ts`). The account phone is `Customer\Phone`: user meta
  `user_phone`, never `billing_phone` (the address's), part of the WordPress personal data export and
  erasure. The registration form asks for it without any plugin (`Auth\Registration_Phone`, General
  setting `register_phone`: required, optional, hidden by default; `boot.auth.register_phone`): only
  international numbers (`+` and 8 to 15 digits), saved before `user_register` (hooks at priority 5);
  any phone type unless Sign in with WhatsApp is on (then mobile, labelled WhatsApp). The 3.0.0 choice
  of that module moves to General on upgrade (`Registration_Phone::migrate()`).
- **Account menu** (layout option `user_menu`: navigation item ids in order, "Log out" always last;
  edited in `components/AccountMenuCard.vue` on the Navigation screen) feeds the avatar menu of the
  Canvas top bar (`shell/UserMenu`) and the **site menu widget**: `Site_Menu\Account_Menu` renders it
  in PHP for the site header (shortcode `[account_genius_menu]`, a classic menu item labelled with
  the shortcode, the Elementor widget `Elementor_Widget`, same attributes), because it sits on every
  page and must paint with it. Exception to "PHP renders mount points only": its markup lives in
  `Site_Menu/Views/account-menu.php` with Tailwind utilities from `styles/site-menu.css` (which
  scans that folder), scoped to `.ag-site-menu` (a third scope of the reset and of
  `build/scope-css-globals.ts`), tokens from `Appearance_Service::scoped_css()`. `src/site-menu`
  (~2 KB, no Vue, budget in `bundle-budget.test.ts`) opens it as a native popover anchored with CSS
  anchor positioning (coordinates from the script elsewhere; a bottom sheet below 640px), adds the
  menu keyboard and loads the counters from /customer/navigation/counts. Widgets rendered after
  `wp_head()` print their stylesheets next to them. `SiteMenuCard.vue` documents the shortcode.
- **Engagement**: `shell/NotificationBell` (`Customer\Notifications_Service`, user meta, 50 per
  customer), `shell/SearchPalette` (`CommandPalette`, Ctrl K / ⌘K: navigation in the browser,
  orders and downloads from `/customer/search`), the cart count in the top bar (`boot.cart`), the
  store announcement (`AnnouncementBanner` from the Dashboard settings, dismissed per text in
  localStorage) and the "Buy again" widget (`Carousel`). The Classic cards shell puts search and
  bell at the top of its navigation card.
- **Sections tabs** (`type: sections`): blocks `text`, `cards`, `faq`, `cta` and `links`
  (`Tab_Repository::sanitize_sections()`, edited in `components/SectionsEditor.vue`, rendered by
  `ContentView`). Don't put "//" in static attributes inside a `v-for` (vue-tsc loses the loop
  scope): bind the value instead.
- **Admin design system** (the MeuMouse admin look, shared with Joinotify): the shell (`App.vue`) is
  full width: `ui/AdminPageHeader` (logo, version, screen title and description) → `ui/SectionTabs`
  (Settings only; segmented, rounded at its ends) → `ui/SettingsPanel` holding the routed section →
  `ui/SettingsActionBar`. Tools, License and the appearance editor render their own cards without
  the panel. Toasts are the customer panel's `ToastStack` (colored header, close button, countdown
  bar; the same toast on both panels), fed by the shared `useToasts()` and colored by `Admin_Theme`. No shadows on sections, panels or cards, and none on hover (only toasts and
  the active tab keep one).
  Screens group content in `ui/SectionCard` (`plain` inside the panel, carded for tools) and settings
  in `ui/FieldRow` (title and description left, control right; the field renderer uses it). The
  customer components (`shared/ui`) take the admin look from `Appearance\Admin_Theme`, compiled on
  `#ag-admin` (filter `Account_Genius/Admin/Theme`), never from the merchant's appearance; the admin
  palette utilities (`ag:bg-primary-700`, `ag:text-ink`, `ag:bg-shell-50`, `ag:shadow-soft`, brand
  colors) live in `styles/admin.css`. `ui/BrandMark` is the logo, inline (source: `brand/`).
- **One save bar per screen**: a screen's forms register with `useScreenForm({ dirty, save, discard })`
  (`composables/useSettingsScreen.ts`); the shell's sticky bar saves every dirty form in turn, shows
  one success toast and asks before leaving a screen with drafts. `save()` reports failures itself and
  returns `false`. `ModuleSettingsCard` does this already; outside the shell it keeps its own buttons.
  The appearance editor (`wide` screen) lays out its own panels and save button.
- **Admin extensions**: `window.accountGeniusAdminApi` (`registerFieldComponent`, `request`) and
  the `window.accountGeniusAdminAddons` queue.
- **Nodes (panel UI described in PHP, docs/PLANO-EXTENSIBILIDADE.md)**: `Ui\Ui` builds `Ui\Node` trees
  (catalog name, snake_case props, children, `Ui\Action`: link, navigate, request, modal, copy);
  `Ui::payload()` validates them with `Ui\Sanitizer` against `Ui\Catalog` (filter
  `Account_Genius/Ui/Catalog`) and adds icon data. `shared/nodes/UiNodeRenderer.vue` draws them with
  the `shared/ui` components (`registry.ts` maps names; `stack`, `grid`, `heading`, `text`, `image` and
  `html` are drawn by `UiNode`); it is loaded on demand (`ui.UiNodeRenderer` in `extensions.ts`), so
  it stays out of the first screen. Actions use the `nodeContextKey` the customer app provides
  (`client.requestUrl()`: same-origin REST URLs only). A new catalog component means: the PHP
  `Catalog` entry, the `registry.ts` entry and the `CATALOG` list of `UiNodeRenderer.test.ts`.
- **View manifests**: `Ui\Views` lists, per view, its areas, native sections, regions and table
  columns; `payload( view, context )` runs `Account_Genius/Ui/Region/{region}` and
  `Account_Genius/Ui/View/{view}` (a `Ui\View_Manifest`: hide, move, set_props, insert, wrap, replace,
  add_section, add_column) and goes to the panel as `ui` of the view's REST answer (order, account,
  payment methods, subscription) or in `boot.ui.views` (shell, login, dashboard, orders, downloads,
  addresses). Each Vue view renders through `components/ViewSections.vue`: one slot per native section
  (receiving `props`, e.g. a renamed title through `sectionTitle()`) plus a `layout` slot placing the
  areas, so a moved section renders in its new area. A new native section means: the PHP definition
  in `Views::defaults()`, the slot in the view and `views/sections.json` (tests/views-test.php
  compares them). Regions drawn per list item (`orders.row.meta`, `downloads.item.actions`,
  `payment_methods.method.actions`) come as `ui` on each item and render through `ItemNodes`.
- **Screens, widgets, forms from PHP**: `Ui\Screens` (endpoint, menu item, module-like tab, Vue
  endpoint, `GET /customer/screens/{id}`, plain HTML fallback; routed to `views/ScreenView.vue` from
  `boot.ui.screens`; each screen is the view `screen-{id}`), `Ui\Widgets` (Dashboard screen option,
  nodes in `widgets` of GET /customer/dashboard, default sizes in `boot.ui.widgets`), the `form` node
  (`shared/nodes/UiNodeForm.vue`; requests of buttons and forms share `shared/nodes/request.ts`),
  islands (`account_genius_render_ui()`, mounted by `ServerView`; plain HTML by `Ui\Html`) and
  `Ui\Section_Types` (`Account_Genius/Tabs/Section_Types`: blocks for "sections" tabs, edited through
  `SchemaForm` in `SectionsEditor`, drawn from `ui` in `ContentView`). The example add-on
  (`examples/account-genius-loyalty`) uses all of it without JavaScript.
- **Forms**: text controls take a stable `name` (autofill and password managers need it) and the
  right `autocomplete` (`username` for the e-mail when no user name is asked; address fields come
  scoped as `billing …` / `shipping …` from `Address_Service`). Field errors are not live regions:
  after a failed submission call `focusFirstInvalid(form)` (`shared/ui/form.ts`), which focuses the
  first `aria-invalid` control so its description (the error) is read. Custom Enter handlers check
  `isCommitEnter(event)`, so an Enter that confirms an IME composition doesn't submit.
- Components carry `data-ag-component="<name>"` (and `data-ag-variant` when relevant): the visual
  customizer selects elements through them. Controls the end-to-end tests press carry
  `data-ag-action="<name>"`; tests select by these attributes and roles, never by text (the site may
  be translated).
- i18n: `__()` / `_n()` / `sprintf()` from `shared/i18n`, which binds the `wc-account-genius` domain:
  pass the text only (`__('Save changes')`, `_n('%d item', '%d items', count)`), never the domain, and
  always as quoted literals so the `.pot` extractor picks them up.

### 4.1 Tailwind CSS 4

- Utilities use the **`ag:` prefix** (`ag:flex`, `ag:@3xl:grid-cols-2`, `ag:hover:bg-primary`). Theme
  variables come out as `--ag-*` (e.g. `--ag-color-primary`), the names appearance tokens override.
- No preflight; a reset scoped to `#ag-admin` / `#ag-customer` replaces it (`styles/tailwind.css`). It
  removes the outline of links, buttons and selects (the id beats the theme's `a:focus`): a control that
  needs a keyboard ring draws it with `ag:focus-visible:outline-*`.
  HTML the plugin doesn't render (shortcodes, third-party endpoints) goes inside `.ag-raw`, which the
  reset skips.
- Utilities are emitted with `!important`: Tailwind 4 puts them in cascade layers, which always lose
  to unlayered theme CSS; important declarations reverse that.
- No selector may reach outside `#ag-admin` / `#ag-customer` (and `.ag-site-menu`, the site menu widget). The one global rule Tailwind emits (the
  `--tw-*` fallback of `@layer properties`) is scoped at build time by `build/scope-css-globals.ts`.
- `prefers-reduced-motion` turns animations and transitions off inside the mount points (spinners keep
  turning).
- Tokens are declared in the `@theme` block of `styles/tailwind.css`. A new token there is a new
  utility (`--color-surface` → `ag:bg-surface`).

### 4.2 Icons

- `Icon` takes a Boxicons name (`"cart"`) or an `IconRef` (`{ source: 'boxicons', name, pack }`,
  `{ source: 'custom', id }`).
- Icons the UI uses are imported statically from `@boxicons/vue` in `shared/icons/registry.ts`.
- Icons chosen at runtime are never imported dynamically (one chunk per icon would add ~2,200 files).
  PHP resolves them from `app/dist/icons/boxicons.json` (or the uploaded SVG) and sends their SVG
  data in the boot payload; `registerIconSvgs()` makes them available to `Icon`.

## 5. Naming and prefixes

| Thing | Pattern | Example |
|-------|---------|---------|
| PHP namespace | `MeuMouse\Account_Genius\<Dir>` | `MeuMouse\Account_Genius\Frontend\Renderer` |
| REST namespace | `account-genius/v1` | `/wp-json/account-genius/v1/customer/orders` |
| Hooks | `Account_Genius/Area/Name` | `Account_Genius/Frontend/Render_Mode` |
| Global helpers | `account_genius_*()` | `account_genius()` |
| Constants | `ACCOUNT_GENIUS_*` | `ACCOUNT_GENIUS_VERSION`, `ACCOUNT_GENIUS_REST_NAMESPACE` |
| Options / transients | `account_genius_*` | `account_genius_settings`, `account_genius_db_version` |
| Capability | `manage_account_genius` | granted to administrator and shop_manager |
| Admin page slugs | `account-genius`, `account-genius-tools`, `account-genius-license` | Account Genius → Settings, Tools, License |
| Script handles | `account-genius-admin`, `account-genius-customer` | |
| JS globals | `accountGeniusAdmin`, `accountGeniusCustomer` | |
| Vue components | PascalCase, no prefix; an `admin/ui` piece that would take a `shared/ui` name starts with `Admin` | `Button`, `UiNodeRenderer`, `AdminPageHeader` |
| CSS | prefix `ag:`, variables `--ag-*`, ids `#ag-admin`, `#ag-customer` | |
| Text domain | `wc-account-genius` | |
| Error codes | `account_genius_<snake_case>` | `account_genius_validation_failed` |

The plugin folder and main file stay `wc-account-genius/wc-account-genius.php`: changing the basename
would deactivate the plugin on every 2.x site that updates.

## 6. Settings and render modes

- The panel always replaces My Account; the filter `Account_Genius/Frontend/Panel_Enabled` (false) brings the
  WooCommerce templates back.
- `general.render_mode`: `canvas` (default, listed first with a "Recommended" badge: own document through
  `template_include`, with `wp_head()` / `wp_footer()` but no theme header or footer) or `classic` (the
  panel replaces the `woocommerce_my_account` shortcode output inside the theme). Settings fields can tag
  options with `option_badges` (value => text), sent to the admin as `options[].badge`. Filter: `Account_Genius/Frontend/Render_Mode`.
- **Shells** (`customer/layouts`, picked in `App.vue`): Canvas uses `CanvasAppLayout` (layout option
  `canvas_shell: app`, the default: `shell/AppSidebar` expanded, as a rail that widens on hover, or in a
  drawer below 1024px; sticky `shell/AppTopbar` with the store link, the light/dark switch
  (`useColorScheme`, remembered in localStorage) and `shell/UserMenu`; optional footer and sidebar card)
  or `CanvasLayout` (`simple`: header and centered `PanelShell`). Classic uses `ClassicLayout`:
  `classic_shell: cards` (default) puts `shell/ProfileSummary` (large avatar with change/remove
  buttons, `useAvatar`) and the `divided` navigation in a sticky card next to a page card, over an
  optional full-width band (`shell/ClassicBand`, measured in JS: never `100vw`); `flat` or a top
  navigation fall back to `PanelShell`. Both size to the theme column (container queries); the
  "full width" setting lets block themes widen the panel through `alignfull`. Every
  shell calls `usePageTrail()`, which provides the breadcrumb `PageHeader` shows (`show_breadcrumb`).
  The content column of the Canvas dashboard is its own `@container`, so views size to it.
- **Canvas on phones (app layout)**: below 768px the dashboard behaves like a native app unless
  `canvas_mobile_nav` is `drawer` (`useTabBar()`). `shell/AppTabBar` (fixed, safe-area padded, hidden
  while a field has the keyboard: `useTypingFocus()`) shows up to four screens with counters: the
  layout option `tab_bar` (ids in order, edited in `components/TabBarCard.vue` on the Navigation
  screen, like the account menu through the shared `MenuItemsEditor`) or, when empty, the first
  screens of the navigation (no submenus, external links or "Log out"), plus "More", which
  opens `shell/MoreSheet` (customer, store, cart, light/dark switch, whole navigation); tapping the
  current tab scrolls to the top. The top bar (sticky unless `topbar_sticky_mobile` is off: then it scrolls away) turns into a 56px navigation bar fed by the page bar
  (`shared/ui/pageBar.ts`, provided by the layout): `PageHeader` hands it its title and "Back" and
  drops its own back button and breadcrumb; the title shows in the bar once the page's h1 scrolls
  under it. On phones, in every layout, screens cross-fade through the View Transitions API
  (`useViewTransitions` in `App.vue`, off with reduced motion). The Canvas document sets `viewport-fit=cover` (and removes the block theme's second
  viewport tag) and `useThemeColor()` paints the browser bar with the element marked
  `data-ag-theme-color` (top bar, simple header), following the light/dark switch.
- **Classic (and the simple Canvas layout) on phones**: `mobile_nav` decides. A narrow panel opens with
  one compact card (`MobileNav`): the menu button naming the current screen (`drawer`) or the customer,
  next to the search and the notifications (`tools`, Classic cards; the sidebar card shows only in a
  wide panel); `scroll` adds the pill tabs below it. The menu opens `shell/MoreSheet` as a bottom sheet
  on phones (navigation only: the store shortcuts are the Canvas dashboard's) and a side drawer in a
  narrow column on a wider screen. `bottom_bar` on phones renders `AppTabBar floating` at the end of the
  shell: sticky, not fixed, so it rests above the theme's footer instead of covering it;
  `useBottomBarOffset(…, FLOATING_TAB_BAR_HEIGHT)` lifts `ActionBar` above it.
- **Layout options** (`Appearance\Layout_Schema`) belong to a `group` (general, navigation, canvas,
  classic, lists, notices) that the layout editor uses as sections; types: select, toggle, length,
  media, text, url and widgets.

## 7. Build and verification

| Command | Description |
|---------|-------------|
| `npm run build` | Full build: Vue apps → `composer install --no-dev -o` → staging → `release/wc-account-genius-<version>.zip`. |
| `npm run build:fast` | Staging and zip only (reuses `app/dist` and `admin/vendor`). |
| `npm run release:bridge` | 3.0.0 only: copy the built zip to `dist/` and point the version 2 updater JSON at it (docs/distribution.md §4). |
| `npm run build:app` | Vue apps only (`app/dist`). |
| `npm run typecheck` | `vue-tsc --noEmit` on the Vue apps. |
| `npm run dev` | Rebuilds `app/dist` on change (no dev server: WordPress serves the built files). |
| `npm run test` | PHP harnesses (`tests/run.php`) inside the dev site through WP-CLI (`ACCOUNT_GENIUS_WP_CLI` in `.env`); `-- --only=settings,rest` filters files. Plugin options are backed up and restored around the run. |
| `npm run test:app` | Vitest unit tests (`app/src/**/*.test.ts`, `app/build/**/*.test.ts`). Component tests run in happy-dom (`// @vitest-environment happy-dom` at the top) with `@vue/test-utils`; the bundle budget test reads the last `app/dist`. |
| `npm run test:e2e` | Playwright end-to-end tests (`app/e2e/*.e2e.ts`, phones: `*.phone.e2e.ts`) on the development site with the installed Chrome. The global setup runs `app/e2e/support/fixtures.php` through WP-CLI (`ACCOUNT_GENIUS_WP_CLI`): it backs up the plugin options, creates a customer with orders and a login cookie (no password is typed), and the teardown restores everything. Includes an axe-core accessibility check (no serious or critical violations). Build the app first. |
| `npm run seed` / `npm run seed:clean` | Demo data for trying every customer panel page by hand (`tests/seed.php` through WP-CLI): customer `ag_demo` (the password is printed; `-- --password=<p>` sets it, `-- --mode=canvas\|classic` the render mode) with 24 orders in every status over a year (tracking, notes, coupon, refunds), downloads, saved cards (valid, expiring, expired), notifications, other signed-in devices, a sections "Help center" tab and, with WooCommerce Subscriptions, subscriptions. Backs up `account_genius_settings` and `account_genius_tabs` and turns the panel features on; running it again replaces the data; `seed:clean` removes everything and restores the options. No email is sent. |
| `npm run lint:php` | `php -l` on every source file with a PHP 8.1 binary (`PHP81_BIN` in `.env`). |
| `npm run lint:phpcs` | PHPCS (WPCS + PHPCompatibilityWP 8.1); needs `composer install` in `admin/` (the build leaves `--no-dev` vendors). |
| `npm run pot` / `npm run i18n:compile` | Regenerate `languages/wc-account-genius.pot` / compile the pt_BR and es_ES `.po` into `.mo`, `.l10n.php` and the JSON of both script handles (part of `npm run build`). `npm run translate:ai` fills missing strings with OpenAI (`OPENAI_API_KEY`); `npm run translate:file` applies the hand translations in `languages/manual/<locale>.json` (the shipped pt_BR and es_ES come from there; add new strings to those files). |

- **One npm, at the root.** `app/` is an npm workspace: install with `npm install` / `npm ci` at the
  root, which holds the only `package-lock.json`; add an app dependency with `npm install <pkg> -w app`.
  Never run `npm install` inside `app/` (it would create a second lockfile).
- The build refuses to run when the plugin header, `$account_genius_plugin_version`, readme.txt
  `Stable tag` and `package.json` disagree (`scripts/version.mjs`).
- Releases: pushing a `vx.y.z` tag runs `.github/workflows/release.yml` (build, GitHub Release, MDS
  ingestion). Product setup, secrets and the version 2 bridge are in `docs/distribution.md`.
- **Changelog.** Record every user-facing change in `CHANGELOG.md` under the next version, in the
  [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) sections (Added, Changed, Deprecated,
  Removed, Fixed, Security), and mirror it in the `readme.txt` `== Changelog ==` entry with the
  `New:`, `Changed:`, `Deprecated:`, `Removed:`, `Fixed:` or `Security:` prefix (the readme entry is
  the release body on MDS). Each item is one short, direct sentence naming the change: no
  explanations, examples, lists of sub-features or nested items (`Sign in with Google.`, not a
  paragraph about the OAuth flow). README.md only links to `CHANGELOG.md`.
- Not versioned: `app/dist/`, `admin/vendor/`, `node_modules/`, `release/`, `.env`.
- The package never contains `legacy/`, `docs/`, `scripts/`, `brand/`, `updater/`, `dist/`, tests, dotfiles or agent docs, `examples/` or `languages/manual/`.
- Plugin Check (`wp plugin check <path to release/wc-account-genius>`) reports only WordPress.org
  hosting rules that do not apply to an MDS-distributed plugin: the updater (MDS), the legacy `wc-`
  slug (kept for 2.x upgrades) and `load_plugin_textdomain()` (no language packs). Anything else is a bug.
