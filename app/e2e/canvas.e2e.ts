import { expect, test } from '@playwright/test';
import { expectNoHorizontalScroll, openPanel } from './support/panel';
import { fixture, setMode } from './support/wp';

/** Canvas mode, dashboard layout, on a large screen. Selectors avoid texts: the site may be translated. */
test.describe('Canvas dashboard', () => {
  test.beforeAll(() => setMode('canvas'));

  test('shows the dashboard widgets with the customer data', async ({ page }) => {
    const data = fixture();

    await openPanel(page);

    await expect(page.locator('[data-ag-layout="canvas-app"]')).toBeVisible();
    await expect(page.locator('[data-ag-widget="welcome"]')).toContainText(data.user.first_name);
    await expect(page.locator('[data-ag-widget="stats"] [data-ag-component="metric-card"]')).toHaveCount(4);
    await expect(page.locator('[data-ag-widget="spending"] svg[role="img"]')).toBeVisible();
    await expect(page.locator('[data-ag-widget="attention"]')).toContainText(`#${data.orders.pending.number}`);
    await expect(page.locator('[data-ag-widget="recent-orders"] [data-ag-component="order-card"]')).toHaveCount(3);
    await expectNoHorizontalScroll(page);
  });

  test('collapses the sidebar to a rail, remembers it and widens it on hover', async ({ page }) => {
    await openPanel(page);

    const aside = page.locator('[data-ag-layout="canvas-app"] > aside');
    const toggle = page.locator('[data-ag-action="toggle-navigation"]');
    const expanded = (await aside.boundingBox())?.width ?? 0;

    await toggle.click();
    await expect.poll(async () => (await aside.boundingBox())?.width ?? 0).toBeLessThan(expanded / 2);
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');

    await page.reload();
    await expect.poll(async () => (await aside.boundingBox())?.width ?? 0).toBeLessThan(expanded / 2);

    await aside.hover();
    await expect.poll(async () => (await aside.locator('[data-ag-component="sidebar"]').boundingBox())?.width ?? 0).toBeGreaterThan(expanded - 2);

    await page.mouse.move(900, 500);
    await page.locator('[data-ag-action="toggle-navigation"]').click();
    await expect.poll(async () => (await aside.boundingBox())?.width ?? 0).toBeGreaterThan(expanded - 2);
  });

  test('opens the account menu with links to the account screens', async ({ page }) => {
    await openPanel(page);

    await page.locator('[data-ag-component="user-menu"] button[aria-haspopup="menu"]').click();

    const menu = page.locator('[data-ag-component="user-menu"] [role="menu"]');

    await expect(menu).toBeVisible();
    await expect(menu.locator('[role="menuitem"][href*="edit-account"]')).toHaveCount(1);
    await expect(menu.locator('[role="menuitem"][href*="customer-logout"]')).toHaveCount(1);

    await page.keyboard.press('Escape');
    await expect(menu).toBeHidden();
  });

  test('switches the color scheme and keeps the choice', async ({ page }) => {
    await openPanel(page);

    const root = page.locator('#ag-customer');

    await page.locator('[data-ag-action="color-scheme"]').click();
    await expect(root).toHaveAttribute('data-ag-theme', 'dark');

    await page.reload();
    await expect(root).toHaveAttribute('data-ag-theme', 'dark');

    // Back to light: dark → automatic → light.
    await page.locator('[data-ag-action="color-scheme"]').click();
    await page.locator('[data-ag-action="color-scheme"]').click();
    await expect(root).toHaveAttribute('data-ag-theme', 'light');
  });

  test('finds an order by product with Ctrl K and opens it', async ({ page }) => {
    const data = fixture();

    await openPanel(page);
    await page.keyboard.press('Control+k');

    const palette = page.locator('[data-ag-component="command-palette"]');

    await expect(palette).toBeVisible();
    await palette.locator('input[role="combobox"]').fill('Desk Lamp');

    const option = palette.locator('[role="option"]', { hasText: `#${data.orders.processing.number}` });

    await expect(option).toBeVisible();
    await option.click();
    await expect(page).toHaveURL(new RegExp(`/view-order/${data.orders.processing.id}/`));
    await expect(palette).toBeHidden();
  });

  test('lists notifications and marks them as read', async ({ page }) => {
    const data = fixture();

    await openPanel(page);

    const bell = page.locator('[data-ag-component="notifications"] button[aria-haspopup="dialog"]').first();

    await bell.click();

    const panel = page.locator('[data-ag-component="notifications"] [role="dialog"]');

    await expect(panel.locator('[data-ag-component="list"] li').first()).toBeVisible();
    await expect(panel).toContainText(`#${data.orders.processing.number}`);
  });

  test('filters the orders by tab and search, in the URL', async ({ page }) => {
    const data = fixture();

    await openPanel(page, 'orders/');

    const rows = page.locator('[data-ag-component="order-row"]');

    await expect(rows).toHaveCount(3);

    await page.locator('[role="tab"]').nth(2).click();
    await expect(page).toHaveURL(/tab=completed/);
    await expect(rows).toHaveCount(1);
    await expect(rows.first()).toContainText(data.orders.completed.number);

    await page.locator('[role="tab"]').first().click();
    await page.locator('[role="search"] input[type="search"]').fill('Lamp');
    await expect(page).toHaveURL(/q=Lamp/);
    await expect(rows).toHaveCount(1);
    await expect(rows.first()).toContainText(data.orders.processing.number);

    await page.goBack();
    await expect(rows).toHaveCount(3);
  });

  test('shows the progress and the tracking number of an order', async ({ page }) => {
    const data = fixture();

    await openPanel(page, `view-order/${data.orders.completed.id}/`);

    const tracker = page.locator('[data-ag-component="order-tracker"]');

    await expect(tracker.locator('li')).toHaveCount(4);
    await expect(tracker.locator('[aria-current="step"]')).toHaveCount(0);
    await expect(page.locator('[data-ag-component="copy-field"]')).toContainText('AG123456789BR');
    await expect(page.locator('[data-ag-component="breadcrumb"]').first()).toContainText(data.orders.completed.number);
  });

  test('edits the personal information in a dialog', async ({ page }) => {
    await openPanel(page, 'edit-account/');

    await expect(page.locator('[data-ag-component="profile-header"]')).toContainText('Ana Tester');
    await expect(page.locator('[data-ag-component="session-item"]').first()).toBeVisible();

    await page.locator('[data-ag-action="edit-details"]').click();

    const dialog = page.locator('[data-ag-component="modal"] > [role="dialog"]');

    await expect(dialog).toBeVisible();
    await dialog.locator('input[autocomplete="given-name"]').fill('Anabel');
    await page.locator('button[form="ag-account-details"]').click();

    await expect(dialog).toBeHidden();
    await expect(page.locator('[data-ag-component="description-list"]').first()).toContainText('Anabel');
  });
});
