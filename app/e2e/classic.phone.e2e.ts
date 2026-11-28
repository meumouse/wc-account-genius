import { expect, test } from '@playwright/test';
import { expectNoHorizontalScroll, openPanel } from './support/panel';
import { setMode } from './support/wp';

/** Classic mode on a phone: compact customer card, navigation behind the menu button. */
test.describe('Classic cards panel on a phone', () => {
  test.beforeAll(() => setMode('classic', { classic_band: 'slanted' }));

  test('opens the navigation from the menu button', async ({ page }) => {
    await openPanel(page);

    const mobileNav = page.locator('[data-ag-component="mobile-nav"]');

    await expect(mobileNav).toBeVisible();
    await mobileNav.locator('button').first().click();

    const drawer = page.locator('[data-ag-component="drawer"] [role="dialog"]');

    await expect(drawer).toBeVisible();
    await drawer.locator('a[href$="/downloads/"]').first().click();
    await expect(page.locator('[data-ag-view="downloads"]')).toBeVisible();
  });

  for (const path of ['', 'orders/', 'edit-account/']) {
    test(`fits the screen: /${path}`, async ({ page }) => {
      await openPanel(page, path);
      await expectNoHorizontalScroll(page);
    });
  }
});
