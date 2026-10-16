# Admin API — `account-genius/v1`

Routes of the admin panel. They require the `manage_account_genius` capability (administrators and
shop managers; filter `Account_Genius/Capability`) and the REST nonce. Responses are never cached.

| Method | Route | Notes |
|---|---|---|
| GET | `/admin/bootstrap` | Modules, settings schemas and values, license summary, roles, uploaded icons, migration report, environment. Filter: `Account_Genius/Admin/Bootstrap`. |
| GET | `/admin/settings/{module}` | `{ module, values }` |
| PUT/PATCH | `/admin/settings/{module}` | Partial update; 422 with `data.fields`. Fires `Account_Genius/Settings/Saved`. |
| GET | `/admin/modules` | Module descriptions (status, availability, settings). |
| PUT/PATCH | `/admin/modules/{id}` | `{ enabled }`. 409 for core modules, 424 when unavailable. |
| GET | `/admin/tabs` | `{ tabs, endpoints, icons }` |
| PUT | `/admin/tabs` | `{ tabs }` replaces the list (order included). Native tabs can be hidden, not removed (422). |
| GET | `/admin/icons` | Uploaded icons with render data. |
| POST | `/admin/icons` | Multipart `file` (SVG ≤ 200 KB, PNG/WebP ≤ 1 MB) or JSON `markup` (SVG code); `name`, `monochrome`. SVG is sanitized. 201. |
| DELETE | `/admin/icons/{id}` | 204. |
| GET | `/admin/appearance` | Token, component and layout schemas, stored values, resolved variables. |
| PUT | `/admin/appearance` | `tokens`, `tokens_dark`, `components` replace the stored maps; `layout` merges; `preset`. 422 per invalid value. |
| POST | `/admin/appearance/reset` | Back to the defaults. |
| GET | `/admin/license` | License summary (status, masked key, expiry, notice). |
| POST | `/admin/license/activate` | `{ key }`. 422 when refused, 502 when MDS is unreachable, 424 when licensing is not configured. |
| POST | `/admin/license/deactivate` | Frees the activation. |
| POST | `/admin/license/check` | Re-validates now. |
| GET | `/admin/license/versions` | `refresh`. Needs download rights (403). |
| POST | `/admin/license/rollback` | `{ version }`. Needs `update_plugins`. |
| POST | `/admin/updates/check` | Asks MDS for a new version now. Needs `update_plugins`. |
| GET | `/admin/tools/export` | `{ plugin: 'account-genius', version, exported_at, settings, modules, tabs, appearance }` |
| POST | `/admin/tools/import` | Body: an export. Returns `{ imported, errors }` (invalid sections are skipped). |
| POST | `/admin/tools/reset` | `{ scope: all \| settings \| modules \| tabs \| appearance }`. 204. |
| GET | `/admin/tools/status` | Status rows `{ label, value, status }`. |
