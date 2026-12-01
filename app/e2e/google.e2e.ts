import { expect, test } from '@playwright/test';
import { accountUrl } from './support/panel';
import { fixture, setMode, wp } from './support/wp';

/**
 * Sign in with Google from the guest screens. Google is never reached: its consent screen is
 * intercepted, and the way back is the callback route. Selectors avoid texts: the site may be translated.
 */
test.describe('Sign in with Google', () => {
  test.use({ storageState: { cookies: [], origins: [] } });

  test.beforeAll(() => {
    setMode('canvas');
    wp('google', 'on', 'top');
  });

  test.afterAll(() => {
    wp('google', 'off');
  });

  test('starts the flow from the sign in screen', async ({ page }) => {
    let consent: URL | null = null;

    await page.route('https://accounts.google.com/**', (route) => {
      consent = new URL(route.request().url());

      return route.fulfill({ status: 200, contentType: 'text/html', body: '<!doctype html><title>Google</title>' });
    });

    await page.goto(accountUrl());

    const button = page.locator('[data-ag-view="login"] [data-ag-action="google-login"]');

    await expect(button).toBeVisible();
    await expect(button.locator('[data-ag-component="google-mark"]')).toBeVisible();

    await button.click();
    await page.waitForURL('https://accounts.google.com/**');

    const url = consent as URL | null;

    expect(url?.pathname).toBe('/o/oauth2/v2/auth');
    expect(url?.searchParams.get('client_id')).toBe('e2e-client.apps.googleusercontent.com');
    expect(url?.searchParams.get('code_challenge_method')).toBe('S256');
    expect(url?.searchParams.get('redirect_uri')).toBe(new URL('/wp-json/account-genius/v1/auth/google/callback', fixture().home).toString());
  });

  test('shows the button on the registration screen too', async ({ page }) => {
    await page.goto(`${accountUrl()}?action=register`);
    await expect(page.locator('[data-ag-view="login"] [data-ag-action="register"]')).toBeVisible();
    await expect(page.locator('[data-ag-action="google-login"]')).toBeVisible();
  });

  test('comes back with a notice when the flow is not valid', async ({ page }) => {
    await page.goto(new URL('/wp-json/account-genius/v1/auth/google/callback?state=made-up&code=x', fixture().home).toString());

    await expect(page.locator('#ag-customer[data-ag-mounted]')).toBeAttached();
    await expect(page.locator('[data-ag-component="toast"][data-ag-variant="error"]')).toBeVisible();
    await expect.poll(() => new URL(page.url()).searchParams.has('ag_notice')).toBe(false);
  });
});
