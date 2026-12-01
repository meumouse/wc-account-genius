# Account Genius — Social login provider (example add-on)

How a social login or SSO plugin plugs into the Account Genius panel. The sign-in itself is a stub
(`?example-id=` on the home page): replace it with your provider's OAuth flow.

| What | Account Genius API |
|------|--------------------|
| "Continue with Example ID" on the sign-in screen and "Sign up with Example ID" on the registration screen, below the form | `Account_Genius/Auth/Providers` → `Providers::register()` (`label`, `labels`, `mark`, `url`, `position`, `order`, `ready`) |
| "Example ID" row in "Connected accounts" (account details): link, see what is linked, unlink | `account` (`linked`, `link`, `unlink`; unlinking goes through `DELETE /customer/connections/example-id`) |
| Notice after coming back from the provider | `Account_Genius/Customer/Url_Notices` + `?ag_notice=<code>` |
| A second step for some accounts, with a button under the error | `Account_Genius/Auth/Login_Challenge` (`challenge`: nodes) |

When the flow must keep state on the server (PKCE, a nonce), register a REST route and pass it as `start`
instead of `url`: the panel POSTs `context` to it and opens the `url` it answers, like Account Genius's
own Google sign-in.
