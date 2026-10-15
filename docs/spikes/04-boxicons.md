# Spike 4 — Boxicons bundle size

**Question:** how do we render @boxicons/vue icons the merchant picks at runtime without shipping the
whole library to the customer panel?

## Findings (@boxicons/vue 1.0.1)

- 2,179 icon components (1,884 with `basic`/`filled` packs, 295 brands), one ES module each, every one
  holding its SVG paths as strings. Tree-shaking works for static imports.
- A dynamic import per icon (`import.meta.glob`) would emit ~2,200 chunk files into the package.
- **Boxicons 3 names differ from Boxicons 2**, which v2 settings store (`bx bx-log-out`,
  `bx bx-cloud-download`): there is no `LogOut` or `CloudDownload`. The v2 → v3 icon map
  (`Migration\Legacy_Icon_Map`, phase 1) has to be curated by hand, not derived from the names.

## Decision

- Icons used by the plugin UI are imported statically (`shared/icons/registry.ts`).
- A Vite plugin (`app/build/boxicons-catalog.ts`) emits `dist/icons/boxicons.json`: every icon as
  `[viewBox, svg]` per pack, keyed by kebab-case name. 1.68 MB (420 kB gzip). It is loaded only by the
  admin icon picker, lazily.
- PHP resolves the icons configured for the panel from that catalog (cached when settings are saved)
  and inlines their SVG data in the boot payload. `AgIcon` renders them from `registerIconSvgs()`.
  Uploaded icons follow the same path, after server-side sanitization.

## Numbers (phase 0 build)

Customer panel initial JS: about 110 kB raw / 40 kB gzip (Vue, Router, Pinia, AgIcon with 8 icons).
