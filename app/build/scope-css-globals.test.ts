import { describe, expect, it } from 'vitest';
import { scopeGlobals } from './scope-css-globals';

describe('scopeGlobals', () => {
  it('scopes the minified Tailwind fallback to the mount points', () => {
    const css = '@layer properties{@supports (x){*,:before,:after,::backdrop{--tw-shadow:0 0 #0000}}}';
    const scoped = scopeGlobals(css);

    expect(scoped).not.toContain('*,:before');
    expect(scoped).toContain('#ag-customer *,#ag-customer ::before,#ag-customer ::after,#ag-customer ::backdrop');
    expect(scoped).toContain('#ag-admin,');
    expect(scoped).toContain('{--tw-shadow:0 0 #0000}');
  });

  it('handles the unminified form', () => {
    expect(scopeGlobals('*, ::before, ::after, ::backdrop {\n  --tw-x: 0;\n}')).toMatch(/^#ag-admin,.*#ag-customer ::backdrop\{/);
  });

  it('leaves scoped selectors alone', () => {
    const css = '#ag-customer :where(*, ::before, ::after){box-sizing:border-box}';

    expect(scopeGlobals(css)).toBe(css);
  });
});
