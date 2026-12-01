# Translations

Text domain: `wc-account-genius`. Strings are authored in English. This directory holds a self-contained
Node.js (ESM) pipeline, the same one Joinotify uses, that generates, translates and compiles the
plugin's translations. Its dependency (`gettext-parser`) and scripts live in the root `package.json`.

```
source (.php/.vue/.ts)
        │  npm run pot
        ▼
  wc-account-genius.pot
        │  npm run translate:ai   (or npm run translate, Google)
        ▼
wc-account-genius-<locale>.po
        │  npm run i18n:compile   (also run by translate and by npm run build)
        ▼
.mo   .l10n.php   wc-account-genius-<locale>-account-genius-admin.json
```

Account Genius is distributed through MDS, not WordPress.org, so no language pack comes from
translate.wordpress.org: the compiled locales ship in this directory.

## Locales

Defined in `LOCALES` (`compile.mjs`), with the Google code and the plural rule WordPress core ships:

| Locale  | Language           |
|---------|--------------------|
| `pt_BR` | Portuguese (Brazil) |
| `es_ES` | Spanish (Spain)    |

`en_US` is the source language and needs no files. A new locale is one entry in `LOCALES`.

## API keys

Set in `languages/.env` (as in Joinotify) or the root `.env` — both Git-ignored, documented in the
root `.env.example` — or in the environment. `languages/.env` wins over the root file, and a variable
already in the environment wins over both:

```ini
# AI engine (openai)
OPENAI_API_KEY=sk-...
# OPENAI_MODEL=gpt-4o-mini
# OPENAI_BASE_URL=https://api.openai.com/v1

# Google Cloud Translation engine (google, the default when --engine is not passed)
GOOGLE_TRANSLATE_API_KEY=AIza...

# Default engine (google | openai)
# TRANSLATE_ENGINE=google
```

- OpenAI key: https://platform.openai.com/api-keys
- Google key: https://console.cloud.google.com/apis/credentials

## Commands (root)

| Script | What it does |
|--------|--------------|
| `npm run pot` | Regenerates `wc-account-genius.pot` from the sources. |
| `npm run translate:ai` | Translates every locale with **OpenAI** (AI). Recommended. |
| `npm run translate:ai:lang -- <locale>` | Translates one locale with AI (e.g. `pt_BR`). |
| `npm run translate:ai:retry` | Re-translates with AI the entries whose translation equals the source (see below). |
| `npm run translate` | Translates every locale with **Google Cloud Translation**. |
| `npm run translate:lang -- <locale>` | Translates one locale with Google. |
| `npm run translate:file` | Applies hand translations from `manual/<locale>.json` (no API key). `node languages/translate.mjs --engine=file --export` writes `manual/source.json`, the strings to translate with their notes. |
| `npm run i18n:compile` | Merges the `.pot` into each `.po` and compiles the `.mo`, `.l10n.php` and JSON. No network. |
| `npm run build:translate` | Release build with the AI translation step (`scripts/build.mjs --translate`). |

The `pretranslate*` hooks run `npm run pot` first, so the template is always current. The CLIs also
take flags directly:

```bash
node languages/translate.mjs --engine=openai --lang=pt_BR
node languages/translate.mjs --engine=openai --retranslate-identical
node languages/translate.mjs --dry-run
node languages/compile.mjs pt_BR
```

## How it works

1. **Template.** `generate-pot.mjs` extracts every `__()`, `_e()`, `esc_html__()`, `esc_attr__()`,
   `_x()` and `_n()` call with the literal `'wc-account-genius'` domain from `admin/src`, `wc-account-genius.php`
   and `uninstall.php`, and every `__()` / `_n()` call in the Vue/TypeScript sources in `app/src`, where
   `shared/i18n` binds the domain and calls pass the text only. `/* translators: ... */` comments
   right above a call are kept as extracted comments.
2. **Translation.** `translate.mjs` merges the template into each `wc-account-genius-<locale>.po` (new
   strings added, removed ones dropped) and is **incremental**: only entries with an empty `msgstr`
   are sent, so existing translations, including edits by hand, are kept. A plural entry queues its
   singular and plural forms separately, the plural with its singular as context.
   - The AI engine (`openai-translate.mjs`) receives each string's context: `msgctxt`, the
     `translators:` comment and, for plurals, the singular. It is told to keep placeholders, tags,
     REST paths, hook names and brand names.
   - The Google engine (`google-translate.mjs`) sends HTML with every token in a
     `translate="no"` span.
   - With either engine, a translation that does not give back every placeholder (`%s`, `%1$d`,
     `{token}`, `<tag>`, `placeholders.mjs`) is discarded and listed in the output: a broken printf
     placeholder throws in PHP 8. The string stays in English until it is translated by hand.
3. **Compilation.** `compile.mjs` writes the `.po`, `.mo`, `.l10n.php` (`l10n-php.mjs`) and the admin
   app JSON. Untranslated entries are left out of the compiled files, so WordPress falls back to the
   English text.

### Re-translating identical entries (`--retranslate-identical`)

An entry whose `msgstr` equals its `msgid` (English left untranslated, or returned unchanged by the
model) counts as done and would stay in English forever. `--retranslate-identical` / `-r` (or
`RETRANSLATE_IDENTICAL=1`, or `npm run translate:ai:retry`) re-queues those entries. Strings that are
legitimately identical (brand names, `Status`) come back unchanged at a negligible cost.

## Output (per locale)

| File | Used by | Notes |
|------|---------|-------|
| `wc-account-genius.pot` | translators | Template. Ships so sites can build their own locales. |
| `wc-account-genius-<locale>.po` | maintainers | Source of truth, versioned, not shipped. |
| `wc-account-genius-<locale>.mo` | WordPress (PHP) | Classic gettext binary. |
| `wc-account-genius-<locale>.l10n.php` | WordPress 6.5+ (PHP) | Preferred to the `.mo` when both exist. |
| `wc-account-genius-<locale>-account-genius-admin.json` | admin app | Only the strings referenced from `app/src`, like `wp i18n make-json`. |

**PHP:** `Plugin::load_textdomain()` registers this directory with `load_plugin_textdomain()` on
`init`; WordPress loads the `.l10n.php`/`.mo` of the active locale just in time. A language pack in
`wp-content/languages/plugins/` still takes precedence.

**Admin app:** `Admin\Assets` calls `wp_set_script_translations( 'account-genius-admin', 'wc-account-genius', … )`.
WordPress looks for `wc-account-genius-<locale>-account-genius-admin.json` first, so no remapping filter is
needed, and injects it through `wp.i18n.setLocaleData`. The app calls `wp.i18n` at runtime
(`app/src/i18n`), so new translations need no Vite rebuild: reload the page.

## Release build

`npm run build` regenerates the `.pot` and runs the compile step; `npm run build:translate` runs the
AI translation instead. Only the compiled files (`.pot`, `.mo`, `.l10n.php`, `.json`) go into the
release ZIP; the scripts and the `.po` files stay out.
