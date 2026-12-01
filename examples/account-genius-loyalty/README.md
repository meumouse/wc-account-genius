# Account Genius — Loyalty points (example add-on)

A complete add-on for the Account Genius customer panel written **only in PHP**: no JavaScript, no
build step. The panel stays a Vue app; the add-on describes what it shows through the Account Genius
API (nodes built with `MeuMouse\Account_Genius\Ui\Ui`) and the panel draws it with its own
components, so it follows the appearance settings and works on phones like any core screen.

Copy this folder to `wp-content/plugins/`, activate it and open My Account → Loyalty points.

| What | Account Genius API |
|------|--------------------|
| `/my-account/loyalty/` screen: balance, redeem form, history | `Account_Genius/Ui/Screens` (`Screens::register()`): the core adds the endpoint, the navigation tab (edited on the Navigation screen), the view and `GET /customer/screens/loyalty` |
| Redeem form posting to `account-genius-loyalty/v1/redeem` | `Ui::form()` + `Ui::request()`: the values go in the body, `data.fields` of a 422 answer shows under the field, `message` becomes the toast, `then: reload` refreshes the screen |
| Dashboard widget linking to the screen | `Account_Genius/Ui/Widgets` (`Widgets::register()`): listed on the Dashboard screen, `Ui::navigate()` |
| Points badge on each completed order | Region `orders.row.meta` |
| "Points" column in the orders table layout | `Account_Genius/Ui/View/orders` + `View_Manifest::add_column()` |
| Card in the order view sidebar | Region `order.sidebar` |
| Sample data in the appearance preview | `$query['preview']` / `$context['preview']` of the callbacks |

Without the panel (Account Genius off for My Account), WooCommerce shows the screen's nodes as plain
HTML. The full reference is in `docs/extending.md` of Account Genius ("Building panel UI from PHP",
"Changing the panel views from PHP", "Screens, widgets and forms").
