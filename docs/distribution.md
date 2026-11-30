# Distribution through MDS

Account Genius ships through the Modular Distribution Service (MDS) with the MDS PHP SDK
(`meumouse/mds-php-sdk ^1.4`, wired in `Core\License`). The license gates updates and version
downloads only; every feature works without it.

## 1. Product setup in MDS (once)

Create the product in the MDS dashboard:

| Field | Value |
|-------|-------|
| Slug | `wc-account-genius` (`Core\License::PRODUCT_SLUG`; also the prefix of the SDK options and hooks) |
| Type | plugin |
| Requires WordPress | 6.8 |
| Requires PHP | 8.1 |
| Icon | `brand/logo-account-genius.svg` (or `brand/icon-1080x1080.png`) |
| GitHub repository | `meumouse/wc-account-genius` (for the release ingestion) |

Then:

1. Copy the product's **public API key** (scopes `updates:check`, `licenses:activate`,
   `licenses:deactivate`) and the **ed25519 public key** into `Core\License::API_KEY` and
   `Core\License::PUBLIC_KEY`. Both are public: the SDK verifies every response with the public key,
   so they are safe in the package. Until they are set, the SDK is not registered and the License
   screen says licensing is unavailable. `ACCOUNT_GENIUS_MDS_API_KEY` /
   `ACCOUNT_GENIUS_MDS_PUBLIC_KEY` in wp-config.php override them (staging, key rotation).
2. Create an API key holding **only** the `github:sync` scope for the release workflow.
3. Import the version 2 license keys, so `V2_Migrator` can reactivate them after the update.

## 2. Repository secrets

| Secret | Value |
|--------|-------|
| `MDS_API_URL` | `https://cloud.meumouse.com` (no trailing slash) |
| `MDS_API_KEY` | The `github:sync` key from step 1.2 |

MDS downloads the release asset from GitHub itself: a private repository also needs the
`github_token` setting in MDS.

## 3. Releasing a version

1. Align the version in the plugin header, `$account_genius_plugin_version`, readme.txt `Stable tag`
   and `package.json` (the build refuses to run otherwise), and add the `= x.y.z =` changelog entry
   to readme.txt.
2. Push the tag `vx.y.z` (a suffix such as `v3.1.0-beta.1` publishes on the beta channel).

`.github/workflows/release.yml` then checks that the tag matches the version
(`scripts/release-info.mjs`), runs the app tests, builds the package with `scripts/build.mjs`,
creates the GitHub Release with `wc-account-genius-<version>.zip` and the readme changelog entry as
its body (MDS stores it as the version changelog) and calls `POST /v2/github/sync`. The job waits for
the ingestion and fails if it fails; replaying a tag is safe.

## 4. Bridge release for version 2 sites (3.0.0 only)

Version 2 reads `updater/plugin-update-checker.json` and downloads `dist/wc-account-genius.zip` from
the `main` branch on GitHub; it never talks to MDS. For the first version 3 release:

```bash
npm run build
npm run release:bridge
```

The second command copies the package to `dist/wc-account-genius.zip` and points the JSON at it with
the version 3 requirements (WordPress 6.8, PHP 8.1): the version 2 updater only offers the update to
sites that meet them. Commit both files and merge them to `main` with the release tag. Keep the two
files on `main` until version 2 installs are gone (removal planned for 3.1); version 3 updates through
MDS from then on.
