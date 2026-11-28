import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { openPanel } from './support/panel';
import { fixture, setMode } from './support/wp';

/**
 * Automated accessibility check (axe-core, WCAG 2.2 A and AA rules) of the panel itself: the theme and
 * the WordPress toolbar are left out. Serious and critical violations fail the test.
 */
const screens = () => {
  const data = fixture();

  return [
    { name: 'dashboard', path: '' },
    { name: 'orders', path: 'orders/' },
    { name: 'order', path: `view-order/${data.orders.completed.id}/` },
    { name: 'account', path: 'edit-account/' },
    { name: 'downloads', path: 'downloads/' },
  ];
};

for (const mode of ['canvas', 'classic'] as const) {
  test.describe(`Accessibility, ${mode} mode`, () => {
    test.beforeAll(() => setMode(mode));

    test('has no serious violations on the main screens', async ({ page }) => {
      const found: string[] = [];

      for (const screen of screens()) {
        await openPanel(page, screen.path);
        // Let charts and lazy data settle.
        await page.waitForLoadState('networkidle');

        const results = await new AxeBuilder({ page }).include('#ag-customer').withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();

        for (const violation of results.violations.filter((item) => item.impact === 'serious' || item.impact === 'critical')) {
          found.push(`${screen.name}: ${violation.id} (${violation.impact}) — ${violation.nodes.slice(0, 3).map((node) => node.target.join(' ')).join(', ')}`);
        }
      }

      expect(found, found.join('\n')).toEqual([]);
    });
  });
}
