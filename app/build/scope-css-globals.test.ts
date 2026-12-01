import { describe, expect, it } from 'vitest';
import { scopeGlobals } from './scope-css-globals';

describe('scopeGlobals', () => {
  it('scopes the minified Tailwind fallback to the mount points', () => {
    const css = '@layer properties{@supports (x){*,:before,:after,::backdrop{--tw-shadow:0 0 #0000}}}';
    const scoped = scopeGlobals(css);

    expect(scoped).not.toContain('*,:before');
    expect(scoped).toContain('#ag-customer *,#ag-customer ::before,#ag-customer ::after,#ag-customer ::backdrop');
    expect(scoped).toContain('#ag-admin,');
    expect(scoped).toContain('.ag-site-menu *,.ag-site-menu ::before');
    expect(scoped).toContain('{--tw-shadow:0 0 #0000}');
  });

  it('handles the unminified form', () => {
    expect(scopeGlobals('*, ::before, ::after, ::backdrop {\n  --tw-x: 0;\n}')).toMatch(/^#ag-admin,.*#ag-customer ::backdrop,.*\.ag-site-menu ::backdrop\{/);
  });

  it('moves the intl-tel-input variables from :root to the mount points', () => {
    expect(scopeGlobals(':root{--iti-border-color:#ccc;--iti-flag-width:16px}')).toBe('#ag-admin,#ag-customer{--iti-border-color:#ccc;--iti-flag-width:16px}');
    expect(scopeGlobals(':root {\n  --iti-hover-color: rgba(0, 0, 0, 0.05);\n}')).toMatch(/^#ag-admin,#ag-customer\{/);
  });

  it('reads url() values with a semicolon inside (data URLs)', () => {
    const css = ':root{--iti-path-flags-1x:url(../assets/flags.webp);--iti-path-globe-1x:url(data:image/webp;base64,AAAA==)}';

    expect(scopeGlobals(css)).toBe(css.replace(':root', '#ag-admin,#ag-customer'));
  });

  it('keeps the Tailwind theme block on :root', () => {
    const css = ':root,:host{--ag-color-primary:#465fff}:root{--ag-x:1}';

    expect(scopeGlobals(css)).toBe(css);
  });

  it('leaves scoped selectors alone', () => {
    const css = '#ag-customer :where(*, ::before, ::after){box-sizing:border-box}';

    expect(scopeGlobals(css)).toBe(css);
  });
});
