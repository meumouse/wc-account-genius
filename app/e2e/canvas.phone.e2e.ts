import { expect, test } from '@playwright/test';
import { expectNoHorizontalScroll, openPanel } from './support/panel';
import { fixture, setMode } from './support/wp';

/** Canvas mode on a phone, app layout (the default): a tab bar at the bottom and a "More" sheet. */
test.describe('Canvas dashboard on a phone', () => {
  test.beforeAll(() => setMode('canvas'));

  test('switches screens from the tab bar', async ({ page }) => {
    await openPanel(page);

    await expect(page.locator('[data-ag-layout="canvas-app"] > aside')).toHaveCount(0);

    const bar = page.locator('[data-ag-component="tab-bar"]');
    const orders = bar.locator('a[href$="/orders/"]');

    await expect(bar).toBeVisible();
    expect(await bar.locator('[data-ag-tab]').count()).toBeLessThanOrEqual(4);
    await expect(bar.locator('[data-ag-action="open-more"]')).toBeVisible();

    await orders.click();

    await expect(page.locator('[data-ag-view="orders"]')).toBeVisible();
    await expect(orders).toHaveAttribute('aria-current', 'page');

    // The content clears the bar: the end of the page is not hidden behind it (1px: the bar's border).
    await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));

    const barTop = (await bar.boundingBox())?.y ?? 0;
    const content = await page.locator('[data-ag-region="content"]').boundingBox();

    expect(Math.round((content?.y ?? 0) + (content?.height ?? 0))).toBeLessThanOrEqual(Math.round(barTop) + 1);
  });

  test('scrolls back to the top when the current tab is tapped again', async ({ page }) => {
    // The dashboard is the first tab, and its widgets make it scroll.
    await openPanel(page);

    const current = page.locator('[data-ag-component="tab-bar"] [aria-current="page"]');

    await expect(current).toHaveCount(1);
    await expect(async () => {
      await page.evaluate(() => window.scrollTo(0, 600));
      expect(await page.evaluate(() => window.scrollY)).toBeGreaterThan(0);
    }).toPass();

    await current.click();
    await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
  });

  test('opens "More" as a bottom sheet, follows a link and closes it', async ({ page }) => {
    await openPanel(page);
    await page.locator('[data-ag-action="open-more"]').click();

    const sheet = page.locator('[data-ag-component="more-sheet"]');

    await expect(sheet).toBeVisible();
    await sheet.locator('a[href$="/payment-methods/"]').first().click();

    await expect(sheet).toBeHidden();
    await expect(page.locator('[data-ag-view="payment-methods"]')).toBeVisible();
  });

  test('closes "More" with Escape and gives the focus back', async ({ page }) => {
    await openPanel(page);

    const more = page.locator('[data-ag-action="open-more"]');

    await more.click();
    await expect(page.locator('[data-ag-component="more-sheet"]')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('[data-ag-component="drawer"]')).toHaveCount(0);
    await expect(more).toBeFocused();
  });

  test('hides the tab bar while a field has the keyboard', async ({ page }) => {
    await openPanel(page, 'edit-address/billing/');

    const bar = page.locator('[data-ag-component="tab-bar"]');

    await expect(bar).not.toHaveAttribute('aria-hidden', 'true');
    await page.locator('[data-ag-view] input[type="text"]').first().focus();
    await expect(bar).toHaveAttribute('aria-hidden', 'true');
    await page.locator('[data-ag-view] input[type="text"]').first().blur();
    await expect(bar).not.toHaveAttribute('aria-hidden', 'true');
  });

  test('keeps the top bar for the page: brand, search and notifications', async ({ page }) => {
    await openPanel(page);

    const topbar = page.locator('[data-ag-component="topbar"]');

    await expect(topbar).toHaveAttribute('data-ag-variant', 'app');
    await expect(topbar.locator('[data-ag-component="brand"]')).toBeVisible();
    await expect(topbar.locator('[data-ag-action="toggle-navigation"]')).toHaveCount(0);
    await expect(topbar.locator('[data-ag-component="user-menu"]')).toHaveCount(0);
  });

  test('puts "Back" in the top bar on deeper pages', async ({ page }) => {
    await openPanel(page, `view-order/${fixture().orders.completed.id}/`);

    const back = page.locator('[data-ag-component="topbar"] [data-ag-action="back"]');

    await expect(page.locator('[data-ag-view="order"]')).toBeVisible();
    await expect(back).toBeVisible();
    // The page header leaves its own back button and breadcrumb to the top bar.
    await expect(page.locator('[data-ag-component="page-header"] button')).toHaveCount(0);
    await expect(page.locator('[data-ag-component="page-header"] nav')).toHaveCount(0);

    await back.click();
    await expect(page.locator('[data-ag-view="orders"]')).toBeVisible();
    await expect(page.locator('[data-ag-component="topbar"] [data-ag-action="back"]')).toHaveCount(0);
  });

  test('shows the page title in the top bar once it scrolls away', async ({ page }) => {
    await openPanel(page, 'edit-account/');

    const title = page.locator('[data-ag-component="topbar-title"]');

    await expect(title).toHaveCSS('opacity', '0');
    // Scrolled again until the page has loaded enough to scroll.
    await expect(async () => {
      await page.evaluate(() => window.scrollTo(0, 600));
      await expect(title).toHaveCSS('opacity', '1', { timeout: 1000 });
    }).toPass();
    await page.evaluate(() => window.scrollTo(0, 0));
    await expect(title).toHaveCSS('opacity', '0');
  });

  test('opens the notifications as a bottom sheet', async ({ page }) => {
    await openPanel(page);

    const bell = page.locator('[data-ag-component="topbar"] [data-ag-component="notifications"] button[aria-haspopup="dialog"]');

    await bell.click();

    const sheet = page.locator('[data-ag-component="popover"][data-ag-variant="sheet"]');
    const viewport = page.viewportSize();

    await expect(sheet).toBeVisible();
    await expect.poll(async () => Math.round(((await sheet.boundingBox())?.y ?? 0) + ((await sheet.boundingBox())?.height ?? 0))).toBe(viewport?.height);
    expect(Math.round((await sheet.boundingBox())?.width ?? 0)).toBe(viewport?.width);

    await page.keyboard.press('Escape');
    await expect(sheet).toHaveCount(0);
    await expect(bell).toBeFocused();
  });

  test('keeps the form actions above the tab bar', async ({ page }) => {
    await openPanel(page, 'edit-address/billing/');

    const actions = page.locator('[data-ag-component="action-bar"]');
    const bar = page.locator('[data-ag-component="tab-bar"]');

    await expect(actions).toBeVisible();
    await expect(actions).toBeInViewport();
    expect(Math.round(((await actions.boundingBox())?.y ?? 0) + ((await actions.boundingBox())?.height ?? 0))).toBeLessThanOrEqual(Math.round((await bar.boundingBox())?.y ?? 0) + 1);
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

/** The "menu button" option: the navigation lives in a drawer opened from the top bar. */
test.describe('Canvas dashboard on a phone, menu button', () => {
  test.beforeAll(() => setMode('canvas', { canvas_mobile_nav: 'drawer' }));
  test.afterAll(() => setMode('canvas'));

  test('opens the navigation drawer, follows a link and closes it', async ({ page }) => {
    await openPanel(page);

    await expect(page.locator('[data-ag-component="tab-bar"]')).toHaveCount(0);

    await page.locator('[data-ag-action="toggle-navigation"]').click();

    const drawer = page.locator('[data-ag-component="drawer"] [role="dialog"]');

    await expect(drawer).toBeVisible();
    await drawer.locator('a[href$="/orders/"]').first().click();

    await expect(drawer).toBeHidden();
    await expect(page.locator('[data-ag-view="orders"]')).toBeVisible();
  });

  test('opens the account menu as a bottom sheet', async ({ page }) => {
    await openPanel(page);
    await page.locator('[data-ag-component="user-menu"] button[aria-haspopup="menu"]').click();

    const sheet = page.locator('[data-ag-component="popover"][data-ag-variant="sheet"]');

    await expect(sheet).toBeVisible();
    await expect(sheet.locator('[role="menuitem"]').first()).toBeVisible();
    await page.locator('[data-ag-component="sheet"] > div').first().click({ position: { x: 10, y: 10 } });
    await expect(sheet).toHaveCount(0);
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
});

/** The merchant's bottom bar buttons (Navigation screen → Bottom bar on phones). */
test.describe('Canvas dashboard on a phone, chosen tab bar buttons', () => {
  test.beforeAll(() => setMode('canvas', { tab_bar: ['downloads', 'gone-plugin', 'orders', 'customer-logout'] }));
  test.afterAll(() => setMode('canvas'));

  test('shows the chosen screens in order, then "More"', async ({ page }) => {
    await openPanel(page);

    const bar = page.locator('[data-ag-component="tab-bar"]');

    // Unknown ids and "Log out" are skipped.
    await expect(bar.locator('[data-ag-tab]')).toHaveCount(2);
    expect(await bar.locator('[data-ag-tab]').evaluateAll((tabs) => tabs.map((tab) => tab.getAttribute('data-ag-tab')))).toEqual(['downloads', 'orders']);
    await expect(bar.locator('li').last().locator('[data-ag-action="open-more"]')).toBeVisible();
  });
});
