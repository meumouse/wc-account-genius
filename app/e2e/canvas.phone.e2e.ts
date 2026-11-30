import { expect, test } from '@playwright/test';
import { expectNoHorizontalScroll, openPanel } from './support/panel';
import { setMode } from './support/wp';

/** Canvas mode on a phone: the navigation lives in a drawer opened from the top bar. */
test.describe('Canvas dashboard on a phone', () => {
  test.beforeAll(() => setMode('canvas'));

  test('opens the navigation drawer, follows a link and closes it', async ({ page }) => {
    await openPanel(page);

    await expect(page.locator('[data-ag-layout="canvas-app"] > aside')).toHaveCount(0);

    await page.locator('[data-ag-action="toggle-navigation"]').click();

    const drawer = page.locator('[data-ag-component="drawer"] [role="dialog"]');

    await expect(drawer).toBeVisible();
    await drawer.locator('a[href$="/orders/"]').first().click();

    await expect(drawer).toBeHidden();
    await expect(page.locator('[data-ag-view="orders"]')).toBeVisible();
  });

  test('closes the drawer with Escape and gives the focus back', async ({ page }) => {
    await openPanel(page);

    const toggle = page.locator('[data-ag-action="toggle-navigation"]');

    await toggle.click();
    await expect(page.locator('[data-ag-component="drawer"]')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('[data-ag-component="drawer"]')).toHaveCount(0);
    await expect(toggle).toBeFocused();
  });

  for (const path of ['', 'orders/', 'edit-account/', 'downloads/', 'edit-address/', 'payment-methods/']) {
    test(`fits the screen: /${path}`, async ({ page }) => {
      await openPanel(page, path);
      await expectNoHorizontalScroll(page);
    });
  }

  test('owns the document like an app: safe areas and the browser bar color', async ({ page }) => {
    await openPanel(page);

    await expect(page.locator('meta[name="viewport"]')).toHaveAttribute('content', /viewport-fit=cover/);

    const topbar = await page.locator('[data-ag-theme-color]').first().evaluate((element) => getComputedStyle(element).backgroundColor);

    await expect(page.locator('meta[name="theme-color"]')).toHaveAttribute('content', topbar);
  });

  test('shows dialogs as bottom sheets', async ({ page }) => {
    await openPanel(page, 'edit-account/');
    await page.locator('[data-ag-action="edit-details"]').click();

    const sheet = page.locator('[data-ag-component="modal"] > [role="dialog"]');
    const viewport = page.viewportSize();

    // Measured once the slide-in animation is over.
    await expect.poll(async () => Math.round(((await sheet.boundingBox())?.y ?? 0) + ((await sheet.boundingBox())?.height ?? 0))).toBe(viewport?.height);
    expect(Math.round((await sheet.boundingBox())?.width ?? 0)).toBe(viewport?.width);
  });
});
