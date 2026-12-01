# Spike 1 — Tailwind CSS 4 isolation

**Question:** can Tailwind 4 style the panels inside wp-admin and any theme without leaking out and
without losing to theme CSS?

## Setup (`app/src/styles/tailwind.css`)

```css
@layer theme, base, components, utilities;
@import "tailwindcss/theme.css" layer(theme) prefix(ag);
@import "tailwindcss/utilities.css" layer(utilities) important source(none);
```

plus a reset scoped to `#ag-admin` / `#ag-customer`, and one entry per app (`admin.css`,
`customer.css`) with its own `@source` folders.

## Results (Tailwind 4.3.3, Vite 8.3)

- **Prefix on the split imports works** when `prefix(ag)` sits on the theme import: classes are
  `ag:flex`, `ag:md:grid-cols-[16rem_1fr]`, and every theme variable is emitted as `--ag-*`
  (`--ag-color-primary`, `--ag-spacing`). Custom `@theme` tokens get the same prefix, so the
  appearance settings override exactly the variables the utilities read.
- **`important` works** on the split utilities import: every declaration ends in `!important`.
  Important declarations inside a layer beat unlayered theme CSS, which fixes the cascade layer issue
  (without it, any theme rule wins over a layered utility).
- **No preflight is emitted**; the `@layer properties` fallback for `--tw-*` variables is still
  there, so shadows, rings and transitions work without the base layer.
- **`source(none)` + `@source`**: `customer.css` (10.1 kB, 2.4 kB gz) holds only the classes of
  `src/customer` and `src/shared`.
- The scoped reset uses `:is(#ag-admin, #ag-customer)`. The id specificity beats theme selectors such as
  `.woocommerce-account .woocommerce button.button`, and the important utilities beat the reset.
  `.ag-raw` opts third-party HTML out of the reset.

## Browser check (Chrome, 15/10/2026)

- **wp-admin:** buttons, icons, cards and tokens render as designed; no wp-admin style leaks into
  the app and no app style leaks out. No console errors from the plugin.
- **Twenty Twenty-Five, Classic mode:** components keep their styles (radius, colors, `text-transform`
  reset on buttons; `--ag-color-primary` resolves on the mount point). Two things come from the
  theme, by design of Classic mode:
  - the panel is as wide as the theme's content column (about 645 px in TT5);
  - text without a size utility inherits the theme typography (TT5 paragraphs are large).

  Phase 5 adds a "full width" option (`alignwide`/`alignfull` wrapper on block themes). Phase 2
  gives every text component an explicit size token, so "inherit theme typography" becomes a choice
  in the appearance settings and stops being an accident.

## Pending

The visual check against Storefront, Astra, Woodmart, Flatsome and Kadence (only the Twenty themes
are installed on the dev site). This moves to the start of phase 2, when the first real components
exist.

## Consequences

- Teleports to `body` are not allowed (they leave the scope of the reset and of the tokens); modals
  render inside the mount point. Recorded in AGENTS.md §4.
- The visual customizer preview uses the same variables, with no extra CSS.
