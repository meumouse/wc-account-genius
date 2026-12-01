import { defineConfig, devices } from '@playwright/test';
import { storageStatePath } from './e2e/support/global-setup';

/**
 * End-to-end tests of the customer panel on the development site (WP-CLI from ACCOUNT_GENIUS_WP_CLI
 * in the plugin .env). One worker: the tests switch the render mode of the site. The installed Chrome
 * is used, so no browser download is needed.
 *
 *   npm run test:e2e
 */
export default defineConfig({
  testDir: './e2e',
  testMatch: '**/*.e2e.ts',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 45_000,
  expect: { timeout: 10_000 },
  reporter: [['list']],
  globalSetup: './e2e/support/global-setup.ts',
  globalTeardown: './e2e/support/global-teardown.ts',
  use: {
    channel: 'chrome',
    storageState: storageStatePath,
    ignoreHTTPSErrors: true,
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  outputDir: './e2e/.results',
  projects: [
    { name: 'desktop', use: { viewport: { width: 1440, height: 900 } }, testIgnore: '**/*.phone.e2e.ts' },
    { name: 'phone', use: { ...devices['Pixel 7'], channel: 'chrome' }, testMatch: '**/*.phone.e2e.ts' },
  ],
});
