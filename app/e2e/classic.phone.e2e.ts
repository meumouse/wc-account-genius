import { expect, test } from '@playwright/test';
import { expectNoHorizontalScroll, openPanel } from './support/panel';
import { setMode } from './support/wp';

/** Classic mode on a phone: one compact card on top (menu button, search, notifications). */
test.describe('Classic cards panel on a phone', () => {
  test.beforeAll(() => setMode('classic', { classic_band: 'slanted' }));

  test('puts the menu, the search and the notifications in one compact card', async ({ page }) => {
    await openPanel(page);

    const mobileNav = page.locator('[data-ag-component="mobile-nav"]');

    await expect(page.locator('[data-ag-component="panel-sidebar"]')).toBeHidden();
    await expect(mobileNav.locator('[data-ag-action="open-navigation"]')).toBeVisible();
    await expect(mobileNav.locator('[data-ag-component="notifications"]')).toBeVisible();
    await expect(page.locator('[data-ag-component="tab-bar"]')).toHaveCount(0);
  });

  test('opens the navigation as a bottom sheet from the menu button', async ({ page }) => {
    await openPanel(page);
    await page.locator('[data-ag-action="open-navigation"]').click();

    const sheet = page.locator('[data-ag-component="more-sheet"]');

    await expect(sheet).toBeVisible();
    // Inside a theme the sheet holds the navigation only: the theme's header has the store and the cart.
    await expect(sheet.locator('[data-ag-action="color-scheme"]')).toHaveCount(0);
    await sheet.locator('a[href$="/downloads/"]').first().click();
    await expect(sheet).toBeHidden();
    await expect(page.locator('[data-ag-view="downloads"]')).toBeVisible();
  });

  for (const path of ['', 'orders/', 'edit-account/']) {
    test(`fits the screen: /${path}`, async ({ page }) => {
      await openPanel(page, path);
      await expectNoHorizontalScroll(page);
    });
  }
});

/** `mobile_nav: bottom_bar`: a floating tab bar that sticks to the bottom while the panel scrolls. */
test.describe('Classic cards panel on a phone, tab bar', () => {
  test.beforeAll(() => setMode('classic', { mobile_nav: 'bottom_bar' }));
  test.afterAll(() => setMode('classic'));

  test('sticks to the bottom of the screen, then rests above the theme footer', async ({ page }) => {
    await openPanel(page, 'orders/');

    const bar = page.locator('[data-ag-component="tab-bar"]');
    const viewport = page.viewportSize()?.height ?? 0;

    await expect(bar).toHaveAttribute('data-ag-variant', 'floating');
    await expect(bar).toBeInViewport();
    expect(Math.round(((await bar.boundingBox())?.y ?? 0) + ((await bar.boundingBox())?.height ?? 0))).toBeLessThanOrEqual(viewport);

    // At the end of the page the bar sits at the end of the panel: the theme's content below stays free.
    await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));

    const panelEnd = await page.locator('#ag-customer').evaluate((element) => element.getBoundingClientRect().bottom);
    const barEnd = await bar.evaluate((element) => element.getBoundingClientRect().bottom);

    expect(barEnd).toBeLessThanOrEqual(panelEnd + 1);
  });

  test('switches screens and opens "More"', async ({ page }) => {
    await openPanel(page);

    const bar = page.locator('[data-ag-component="tab-bar"]');

    await bar.locator('a[href$="/orders/"]').click();
    await expect(page.locator('[data-ag-view="orders"]')).toBeVisible();
    await expect(bar.locator('a[href$="/orders/"]')).toHaveAttribute('aria-current', 'page');

    await bar.locator('[data-ag-action="open-more"]').click();
    await expect(page.locator('[data-ag-component="more-sheet"]')).toBeVisible();
  });

  test('keeps the form actions above the tab bar', async ({ page }) => {
    await openPanel(page, 'edit-address/billing/');

    const actions = page.locator('[data-ag-component="action-bar"]');
    const bar = page.locator('[data-ag-component="tab-bar"]');

    await expect(actions).toBeInViewport();
    expect(Math.round(((await actions.boundingBox())?.y ?? 0) + ((await actions.boundingBox())?.height ?? 0))).toBeLessThanOrEqual(
      Math.round((await bar.boundingBox())?.y ?? 0) + 1,
    );
  });
});
