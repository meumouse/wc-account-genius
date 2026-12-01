import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { openPanel } from './support/panel';
import { fixture, setMode, wp } from './support/wp';

/**
 * Card vault (module card_vault): create the vault, save a card, show it, lock and unlock, then fill
 * the classic checkout with it. The fixture adds a card gateway with WooCommerce's standard card
 * form (only the test customer sees it) and a page with the checkout shortcode. Selectors avoid
 * texts: the site may be translated.
 */
const PASSWORD = 'e2e vault password';
const NUMBER = '4111111111111111';

/** Request bodies the page sends, to prove the card number never leaves the browser. */
function recordBodies(page: Page): string[] {
  const bodies: string[] = [];

  page.on('request', (request) => {
    const body = request.postData();

    if (body) {
      bodies.push(body);
    }
  });

  return bodies;
}

async function unlock(page: Page, password: string): Promise<void> {
  const dialog = page.locator('[data-ag-component="vault-unlock"]');

  await expect(dialog).toBeVisible();
  await dialog.locator('input[type="password"]').fill(password);
  await dialog.locator('[data-ag-action="vault-unlock"]').click();
}

test.describe.serial('Card vault', () => {
  let vault: { checkout: string; product: number };

  test.beforeAll(() => {
    setMode('canvas');
    vault = wp<{ checkout: string; product: number }>('vault', 'on');
  });

  test.afterAll(() => {
    wp('vault', 'off');
  });

  test('creates the vault and saves a card without sending its number', async ({ page }) => {
    const bodies = recordBodies(page);

    await openPanel(page, 'payment-methods/');

    const section = page.locator('[data-ag-widget="card-vault"]');

    await expect(section).toBeVisible();
    await section.locator('[data-ag-action="vault-create"]').click();

    const setup = page.locator('[data-ag-component="vault-setup"]');

    await setup.locator('input[type="password"]').nth(0).fill(PASSWORD);
    await setup.locator('input[type="password"]').nth(1).fill(PASSWORD);
    await setup.getByRole('checkbox').check();
    await page.locator('[data-ag-action="vault-setup"]').click();
    await expect(setup).toBeHidden({ timeout: 20_000 });

    await section.locator('[data-ag-action="vault-card-add"]').first().click();

    const form = page.locator('[data-ag-component="vault-card-add"]');

    await form.locator('input[autocomplete="cc-number"]').pressSequentially(NUMBER);
    await expect(form.locator('input[autocomplete="cc-number"]')).toHaveValue('4111 1111 1111 1111');
    await expect(form.locator('[data-ag-component="credit-card"]')).toHaveAttribute('data-ag-variant', 'visa');
    await form.locator('input[autocomplete="cc-name"]').fill('Ana Tester');
    await form.locator('input[autocomplete="cc-exp"]').pressSequentially('0930');
    await form.locator('input[maxlength="40"]').fill('Personal');
    await page.locator('[data-ag-action="vault-card-save"]').click();

    const card = section.locator('[data-ag-widget="vault-card"]');

    await expect(card).toHaveCount(1);
    await expect(card).toContainText('1111');

    // A card-sized card, not one stretched across the panel.
    const box = await card.locator('[data-ag-component="credit-card"]').boundingBox();

    expect(box?.width ?? 0).toBeGreaterThanOrEqual(240);
    expect(box?.width ?? 0).toBeLessThanOrEqual(320);
    expect(bodies.join('\n')).not.toContain(NUMBER);
    expect(bodies.join('\n')).not.toContain(PASSWORD);

    // No form field asks for the security code.
    await expect(page.locator('input[autocomplete="cc-csc"]')).toHaveCount(0);
  });

  test('shows a card only after the vault password', async ({ page }) => {
    await openPanel(page, 'payment-methods/');

    const card = page.locator('[data-ag-widget="vault-card"]');

    await expect(card).toHaveCount(1);
    await card.locator('[data-ag-action="vault-card-reveal"]').click();

    await unlock(page, 'wrong password');
    // The refused password is marked invalid and takes the focus back, which reads its error (its description).
    const field = page.locator('[data-ag-component="vault-unlock"] input[aria-invalid="true"]');

    await expect(field).toBeFocused();
    await expect(field).toHaveAccessibleDescription(/.+/);

    await page.locator('[data-ag-component="vault-unlock"] input[type="password"]').fill(PASSWORD);
    await page.locator('[data-ag-action="vault-unlock"]').click();

    const reveal = page.locator('[data-ag-component="vault-card-reveal"]');

    await expect(reveal).toContainText('4111 1111 1111 1111');
    await expect(reveal).toContainText('ANA TESTER');

    // The vault's own components (the rest of the panel is accessibility.e2e.ts's).
    const results = await new AxeBuilder({ page })
      .include('[data-ag-widget="card-vault"]')
      .include('[role="dialog"]')
      .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
      .analyze();

    const serious = results.violations.filter((item) => item.impact === 'serious' || item.impact === 'critical');

    expect(serious.flatMap((item) => item.nodes.map((node) => `${item.id}: ${node.target.join(' ')} ${node.failureSummary ?? ''}`))).toEqual([]);

    await page.keyboard.press('Escape');
    await page.locator('[data-ag-action="vault-lock"]').click();
    await expect(page.locator('[data-ag-action="vault-open"]')).toBeVisible();
  });

  test('fills the classic checkout card form', async ({ page }) => {
    await page.goto(new URL(`?add-to-cart=${vault.product}`, fixture().home).toString());
    await page.goto(vault.checkout);

    const gateway = page.locator('input[name="payment_method"][value="ag_e2e_card"]');

    // The checkout refreshes the payment methods right after loading (update_order_review): choose
    // the method once that is over, and again if a refresh still resets it.
    await expect(gateway).toBeAttached({ timeout: 20_000 });
    await expect(async () => {
      await expect(page.locator('.blockUI')).toHaveCount(0);
      await page.locator('label[for="payment_method_ag_e2e_card"]').click();
      await expect(gateway).toBeChecked({ timeout: 1_000 });
    }).toPass({ timeout: 20_000 });

    const box = page.locator('.payment_box.payment_method_ag_e2e_card');
    const fill = box.locator('[data-ag-action="vault-fill"]');

    await expect(fill).toBeVisible();
    await fill.click();
    await unlock(page, PASSWORD);

    await expect.poll(async () => (await box.locator('#ag_e2e_card-card-number').inputValue()).replace(/\D/g, '')).toBe(NUMBER);
    await expect(box.locator('#ag_e2e_card-card-expiry')).toHaveValue(/^09\s*\/\s*30$/);
    await expect(box.locator('#ag_e2e_card-card-cvc')).toBeFocused();
    await expect(box.locator('[data-ag-component="vault-fill"] [role="status"]')).toBeVisible();
  });
});
