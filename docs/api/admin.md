# Admin API — `account-genius/v1`

Routes of the admin panel. They require the `manage_account_genius` capability (administrators and
shop managers; filter `Account_Genius/Capability`) and the REST nonce. Responses are never cached.

| Method | Route | Notes |
|---|---|---|
| GET | `/admin/bootstrap` | Modules, settings schemas and values, license summary, roles, uploaded icons, migration report, environment. Filter: `Account_Genius/Admin/Bootstrap`. |
| GET | `/admin/settings/{module}` | `{ module, values, secrets }`. `secret` fields come back empty, `secrets.<key>` says whether one is saved; `copy` fields carry their computed value. |
| PUT/PATCH | `/admin/settings/{module}` | Partial update; 422 with `data.fields`. An empty `secret` keeps the saved one and `null` removes it; `copy` values are ignored. Fires `Account_Genius/Settings/Saved`. |
| GET | `/admin/modules` | Module descriptions (status, availability, settings, `notice`, `requirements`: `{ key, label, active, installable, installed, url }[]`). |
| PUT/PATCH | `/admin/modules/{id}` | `{ enabled }`. 409 for core modules, 424 when unavailable. |
| POST | `/admin/plugins/install` | `{ key }`: install from WordPress.org (when missing) and activate a plugin a module requires (an integration key with `plugin` and `wporg`, e.g. `joinotify`). `{ key, installed, activated }`. 404 for other keys, 403 without `install_plugins` / `activate_plugins`. The plugin loads on the next request: read `/admin/bootstrap` again. |
| GET | `/admin/tabs` | `{ tabs, endpoints, icons, count_sources, conditions }` (the last two: `{ value, label }[]` for the tab editor). WooCommerce tabs with a URL slug (all but the dashboard) carry `slug`, read from the WooCommerce settings. |
| PUT | `/admin/tabs` | `{ tabs }` replaces the list (order included). Native tabs can be hidden, not removed (422). A native or module tab's `slug` (`module`: Subscriptions) is saved in the WooCommerce settings (`woocommerce_myaccount_*_endpoint`, Advanced → Account endpoints); a module tab left out of the list comes back before "Log out"; an empty slug or one another endpoint or tab uses is refused (422, nothing saved). The rewrite rules are flushed on the next load. |
| GET | `/admin/icons` | Uploaded icons with render data. |
| POST | `/admin/icons` | Multipart `file` (SVG ≤ 200 KB, PNG/WebP ≤ 1 MB) or JSON `markup` (SVG code); `name`, `monochrome`. SVG is sanitized. 201. |
| DELETE | `/admin/icons/{id}` | 204. |
| GET | `/admin/appearance` | Token, component (with `targets`) and layout schemas, presets, stored values, resolved variables, preset CSS (`css.shadow`, `css.font`) and `preview: { url, selector }`. |
| PUT | `/admin/appearance` | `tokens`, `tokens_dark`, `components` replace the stored maps; `layout` merges; `preset`. 422 per invalid value. |
| POST | `/admin/appearance/reset` | Back to the defaults. |
| GET | `/admin/appearance/history` | Saved versions, newest first (last 20): `{ id, date: { iso, formatted }, user, preset, changes, current }`. |
| POST | `/admin/appearance/history/{id}/restore` | Make a version current (a new version). Editor payload; 404 for unknown ids. |
| GET | `/admin/preview-data` | Sample customer of the preview: `{ user, routes }`, `routes` keyed by customer route path (`customer/orders`, `customer/orders/1042`…) in the exact shapes of those routes. Filter `Account_Genius/Preview/Data`. |
| GET | `/admin/license` | License summary (status, masked key, expiry, notice). |
| POST | `/admin/license/activate` | `{ key }`. 422 when refused, 502 when MDS is unreachable, 424 when licensing is not configured. |
| POST | `/admin/license/deactivate` | Frees the activation. |
| POST | `/admin/license/check` | Re-validates now. |
| POST | `/admin/license/legacy` | Tries the version 2 license key on MDS again now. Returns the summary, whose `legacy` (`{ status: activated \| refused \| failed \| pending, message, attempted_at, retries }` or null) says what happened. 404 without a version 2 key. |
| GET | `/admin/license/versions` | `refresh`. Needs download rights (403). |
| POST | `/admin/license/rollback` | `{ version }`. Needs `update_plugins`. |
| POST | `/admin/updates/check` | Asks MDS for a new version now. Needs `update_plugins`. Returns `{ current_version, latest_version, update_available, package_available, allows_updates, update_url, checked_at, notice, outcome }`; `outcome` is `{ result: available \| current \| unlicensed \| error, type, message, action }`, shown below the plugin row by its "Check for updates" link. |
| GET | `/admin/tools/export` | `{ plugin: 'account-genius', version, exported_at, settings, modules, tabs, appearance }` |
| POST | `/admin/tools/import` | Body: an export. Returns `{ imported, errors }` (invalid sections are skipped). |
| POST | `/admin/tools/reset` | `{ scope: all \| settings \| modules \| tabs \| appearance }`. 204. |
| GET | `/admin/tools/status` | Status rows `{ label, value, status }`. |

## Appearance preview

The appearance editor loads the My Account page in an iframe with `?ag_preview=<nonce>`
(`FrontendPreview`, nonce action `account_genius_preview`, users with `manage_account_genius` only).
In that mode the boot payload carries the sample customer, `window.accountGeniusCustomer.preview.data`
answers the customer routes (`customer/tabs/*` still reach the server), writes fail with
`account_genius_preview` (403), links and forms do nothing and the admin bar is hidden.

The editor and the iframe talk over `postMessage` (same origin), messages typed in
`app/src/shared/preview/protocol.ts`:

| Direction | Message | Effect |
|-----------|---------|--------|
| editor → preview | `ag:css { css }` | Stylesheet of the edited appearance, compiled in the browser (`compileCss()`, identical to `Css_Compiler`). |
| editor → preview | `ag:layout { layout }` | Layout values. |
| editor → preview | `ag:theme { theme }` | `light`, `dark` or `null` (the layout color scheme). |
| editor → preview | `ag:highlight { targets }` | Outline the elements of these `data-ag-component` names. |
| editor → preview | `ag:inspect { enabled }` | Clicks select components instead of acting. |
| editor → preview | `ag:navigate { view }` | Open a screen (`dashboard`, `orders`, `order`, `downloads`, `addresses`, `address`, `account`, `payment-methods`, `login`, `lost-password`). |
| preview → editor | `ag:ready` | The panel mounted. |
| preview → editor | `ag:select { components }` | Click in inspect mode: `data-ag-component` names from the clicked element outwards. |
| preview → editor | `ag:route { view }` | The screen changed. |

Export files of the editor are `{ type: 'account-genius-appearance', version: 1, plugin, values }`; the
editor also imports the `appearance` key of a Tools export.
