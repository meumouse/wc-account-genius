# Account Genius — Loyalty points (example add-on)

A complete add-on for the Account Genius customer panel, without a build step. Copy this folder to
`wp-content/plugins/`, activate it and open My Account → Loyalty points.

| What | Where | Account Genius API |
|------|-------|--------------------|
| `/my-account/loyalty/` endpoint and menu item | `account-genius-loyalty.php` | WooCommerce query vars and menu items (the panel lists them on its own) |
| The panel renders the endpoint in Vue | `account-genius-loyalty.php` | `Account_Genius/Customer/Vue_Endpoints` |
| `GET account-genius/v1/customer/loyalty` | `includes/Loyalty_Route.php` | `Account_Genius/Rest/Routes` + `Rest\Abstract_Route` (`customer` scope) |
| View and dashboard widget | `assets/loyalty.js` | `window.accountGeniusAddons`, `registerRoute()`, `registerWidget()`, `ui`, `useResource()`, `request()` |
| Sample data in the appearance preview | `account-genius-loyalty.php` | `Account_Genius/Preview/Data` |
| "Loyalty card" in the appearance editor | `account-genius-loyalty.php` | `Account_Genius/Appearance/Components` (`--ag-loyalty-bg`, `--ag-loyalty-text`) |
| Widget option on the Dashboard screen | `account-genius-loyalty.php` | `Account_Genius/Appearance/Layout` |

Notes:

- The panel ships the Vue runtime without the template compiler: write components with render
  functions (`ag.vue.h`) or build them with your own tooling.
- Utility classes (`ag:*`) exist only when the panel itself uses them. Prefer the `ui` components and
  the CSS variables (`var(--ag-card-radius)`, `var(--ag-color-primary)`…), which follow the appearance.
- The full hook and JavaScript API reference is in `docs/extending.md` of Account Genius.
