import { describe, expect, it } from 'vitest';
import { buildCatalog, iconName, parseIconModule } from './boxicons-catalog';

describe('iconName', () => {
  it('converts component names to kebab-case catalog names', () => {
    expect(iconName('Cart')).toBe('cart');
    expect(iconName('AArrowDown')).toBe('a-arrow-down');
    expect(iconName('ArrowInDownSquareHalf')).toBe('arrow-in-down-square-half');
    expect(iconName('MapIcon')).toBe('map');
  });
});

describe('parseIconModule', () => {
  it('reads every pack of a generated module', () => {
    const source = "const paths = {\n    basic: { viewBox: '0 0 24 24', content: `<path d=\"M1\"/>` },\n    filled: { viewBox: '0 0 24 24', content: `<path d=\"M2\"/>` }\n};";

    expect(parseIconModule(source)).toEqual({
      basic: ['0 0 24 24', '<path d="M1"/>'],
      filled: ['0 0 24 24', '<path d="M2"/>'],
    });
  });
});

describe('buildCatalog', () => {
  it('includes the installed icons', () => {
    const catalog = buildCatalog();

    expect(Object.keys(catalog.icons).length).toBeGreaterThan(2000);
    expect(catalog.icons.cart?.basic?.[0]).toBe('0 0 24 24');
    expect(catalog.icons.twitter?.brands).toBeDefined();
    // Reads every installed icon module: slow while other test files run in parallel.
  }, 30_000);
});
