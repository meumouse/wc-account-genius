import type { Plugin } from 'vite';

/**
 * Keeps the stylesheets from touching anything outside the mount points.
 *
 * Tailwind CSS 4 ships a fallback for browsers without `@property` (Safari < 16.4, Firefox < 128):
 * `@layer properties { @supports (…) { *, :before, :after, ::backdrop { --tw-…: … } } }`. It sets the
 * internal `--tw-*` variables on every element of the page, which can reset the variables of a theme
 * built with Tailwind. This plugin rewrites that selector so it only matches inside `#ag-admin`,
 * `#ag-customer` and the site menu widget `.ag-site-menu` (the utilities only run there anyway).
 *
 * The intl-tel-input stylesheet (AgPhoneInput) declares its `--iti-*` variables on `:root`; those
 * blocks move to the mount points too, where the widget lives. Tailwind's own `:root, :host` theme
 * block is left alone.
 */

const SCOPES = ['#ag-admin', '#ag-customer', '.ag-site-menu'];

/** Where AgPhoneInput can live (the site menu widget has no phone field). */
const ITI_SCOPES = ['#ag-admin', '#ag-customer'];

/** `*, :before, :after, ::backdrop` as Tailwind prints it (minified or not, one or two colons). */
const UNIVERSAL = /\*\s*,\s*:{1,2}before\s*,\s*:{1,2}after\s*,\s*::backdrop\s*\{/g;

/** A `:root` block holding nothing but `--iti-*` variables (intl-tel-input, minified or not). */
const ITI_ROOT = /:root\s*\{((?:\s*--iti-[\w-]+\s*:(?:url\([^)]*\)|[^;{}])*;?)+\s*)\}/g;

/** Scope the universal selectors of a stylesheet to the mount points. */
export function scopeGlobals(css: string): string {
  const selector = SCOPES.flatMap((scope) => [scope, `${scope} *`, `${scope} ::before`, `${scope} ::after`, `${scope} ::backdrop`]).join(',');

  return css.replace(UNIVERSAL, `${selector}{`).replace(ITI_ROOT, `${ITI_SCOPES.join(',')}{$1}`);
}

export default function scopeCssGlobals(): Plugin {
  return {
    name: 'account-genius-scope-css-globals',
    apply: 'build',
    generateBundle(_options, bundle) {
      for (const file of Object.values(bundle)) {
        if (file.type === 'asset' && file.fileName.endsWith('.css') && typeof file.source === 'string') {
          file.source = scopeGlobals(file.source);
        }
      }
    },
  };
}
