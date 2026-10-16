import { describe, expect, it } from 'vitest';
import { compileCss, literalValue, type TokenDefinition } from './index';

const tokens: TokenDefinition[] = [
  { key: 'color.primary', var: '--ag-color-primary', type: 'color', group: 'colors', label: 'Primary', default: '#008aff', dark: '#3ba2ff', options: [] },
  { key: 'shadow.card', var: '--ag-shadow-card', type: 'shadow', group: 'effects', label: 'Card shadow', default: 'sm', dark: null, options: [] },
];

const schema = {
  tokens,
  components: [
    {
      id: 'button',
      label: 'Buttons',
      targets: ['button'],
      properties: [
        { key: 'primary.bg', var: '--ag-button-primary-bg', type: 'color' as const, label: 'Background', default: '{color.primary}', options: [] as [] },
        { key: 'shadow', var: '--ag-button-shadow', type: 'shadow' as const, label: 'Shadow', default: 'none', options: [] as [] },
      ],
    },
  ],
  css: { shadow: { none: 'none', sm: '0 1px 2px black' }, font: {} },
};

describe('compileCss', () => {
  it('compiles light, dark and auto blocks like Css_Compiler', () => {
    const css = compileCss(schema, { tokens: {}, tokens_dark: {}, components: {} }, '#ag-customer');

    expect(css).toBe(
      '#ag-customer{--ag-color-primary:#008aff;--ag-shadow-card:0 1px 2px black;--ag-button-primary-bg:var(--ag-color-primary);--ag-button-shadow:none;}' +
        '#ag-customer[data-ag-theme="dark"]{--ag-color-primary:#3ba2ff;}' +
        '@media (prefers-color-scheme:dark){#ag-customer[data-ag-theme="auto"]{--ag-color-primary:#3ba2ff;}}',
    );
  });

  it('applies overrides, resolves presets and strips characters that end rules', () => {
    const css = compileCss(schema, { tokens: { 'color.primary': '#f50;}x{' }, tokens_dark: {}, components: { 'button.shadow': 'sm', 'button.primary.bg': '{nope}' } }, '#s');

    expect(css).toContain('--ag-color-primary:#f50x;');
    expect(css).toContain('--ag-button-shadow:0 1px 2px black;');
    // A reference to an unknown token falls back to the property default as written (braces stripped).
    expect(css).toContain('--ag-button-primary-bg:color.primary;');
  });
});

describe('literalValue', () => {
  it('follows references to the token value', () => {
    expect(literalValue('{color.primary}', tokens, {})).toBe('#008aff');
    expect(literalValue('{color.primary}', tokens, {}, true)).toBe('#3ba2ff');
    expect(literalValue('{color.primary}', tokens, { 'color.primary': '#111111' })).toBe('#111111');
    expect(literalValue('#222222', tokens, {})).toBe('#222222');
  });
});
