import { expect, type Page } from '@playwright/test';
import { fixture } from './wp';

/** Full URL of a panel path ("" for the dashboard, "orders/", "view-order/12/"). */
export function accountUrl(path = ''): string {
  const data = fixture();

  return new URL(`${data.account.replace(/\/$/, '')}/${path.replace(/^\//, '')}`, data.home).toString();
}

/** Open a panel page and wait for the app to mount. */
export async function openPanel(page: Page, path = ''): Promise<void> {
  await page.goto(accountUrl(path));
  await expect(page.locator('#ag-customer[data-ag-mounted]')).toBeAttached();
  await expect(page.locator('[data-ag-view]').first()).toBeVisible();
}

/** The page never scrolls sideways (nothing wider than the window). */
export async function expectNoHorizontalScroll(page: Page): Promise<void> {
  const widths = await page.evaluate(() => ({ scroll: document.documentElement.scrollWidth, client: document.documentElement.clientWidth }));

  expect(widths.scroll, 'page width').toBeLessThanOrEqual(widths.client);
}
