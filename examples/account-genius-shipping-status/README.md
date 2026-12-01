# Account Genius — Shipping statuses (example add-on)

Two order statuses, "Shipped" and "Delivered", and how they show in the Account Genius panel. PHP only.

| What | Account Genius API |
|------|--------------------|
| The statuses become steps of the order progress, after "Being prepared"; the step date is the moment the order got the status | `Account_Genius/Orders/Statuses` (`step`) |
| "On the way" tab in the order list for shipped orders; delivered ones count as completed | `Account_Genius/Orders/Status_Groups` + `group` |
| Badge icon and color | `icon`, `tone` (the merchant may change them in Features → Order statuses) |
| "Confirm delivery" button on shipped orders, asking first, calling a REST route and reloading the order | `Account_Genius/Orders/Actions` (`request`) + `Account_Genius/Orders/Action_Meta` (`icon`, `variant`, `confirm`) |

Any plugin that registers order statuses gets the same result without code: the merchant turns a status
into a step and picks its tab in Account Genius → Features → Order statuses.
