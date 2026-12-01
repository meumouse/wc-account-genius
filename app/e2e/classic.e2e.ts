import { expect, test } from '@playwright/test';
import { expectNoHorizontalScroll, openPanel } from './support/panel';
import { setMode } from './support/wp';

/** Classic mode inside the theme: cards layout with a full-width band (the reference screen). */
test.describe('Classic cards panel', () => {
  test.beforeAll(() => setMode('classic', { classic_band: 'slanted' }));

  test('puts the customer card and the navigation next to the page card', async ({ page }) => {
    await openPanel(page, 'orders/');

    const sidebar = page.locator('[data-ag-component="panel-sidebar"]');
    const content = page.locator('[data-ag-component="panel-content"]');

    await expect(sidebar).toBeVisible();
    await expect(content).toBeVisible();
    // The large card shows on wide panels; the compact one is for narrow panels.
    await expect(sidebar.locator('[data-ag-component="user-card"]:visible')).toHaveCount(1);
    await expect(sidebar.locator('[data-ag-component="nav-item"][aria-current="page"]')).toHaveCount(1);

    const left = await sidebar.boundingBox();
    const right = await content.boundingBox();

    expect(left && right && left.x + left.width).toBeLessThanOrEqual(right?.x ?? 0);
  });

  test('stretches the band to the window without sideways scrolling', async ({ page }) => {
    await openPanel(page);

    const band = await page.locator('[data-ag-component="panel-band"]').boundingBox();
    const width = await page.evaluate(() => document.documentElement.clientWidth);

    expect(Math.round(band?.x ?? -1)).toBe(0);
    expect(Math.round(band?.width ?? 0)).toBe(width);
    await expectNoHorizontalScroll(page);
  });

  test('keeps the navigation card in view while the page scrolls', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 600 });
    await openPanel(page, 'edit-account/');

    const sidebar = page.locator('[data-ag-component="panel-sidebar"]');
    const before = (await sidebar.boundingBox())?.y ?? 0;

    await page.mouse.wheel(0, 500);
    await expect.poll(async () => (await sidebar.boundingBox())?.y ?? 0).toBeLessThan(before);
    await expect.poll(async () => (await sidebar.boundingBox())?.y ?? -1).toBeGreaterThanOrEqual(0);
  });

  test('leaves the theme header and footer in place', async ({ page }) => {
    await openPanel(page);

    // The panel lives inside the theme document: its header comes before the mount point.
    const position = await page.evaluate(() => {
      const mount = document.getElementById('ag-customer');
      const header = document.querySelector('header:not(#ag-customer header), .wp-block-template-part');

      return header && mount ? header.compareDocumentPosition(mount) & Node.DOCUMENT_POSITION_FOLLOWING : 0;
    });

    expect(position).toBeTruthy();
  });
});
