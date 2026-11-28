import { writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { loadPluginEnv, wp, type Fixture } from './wp';

/** Storage state (login cookie) of the test customer, outside the repository. */
export const storageStatePath = join(tmpdir(), 'account-genius-e2e-state.json');

/**
 * Create the test customer and their orders, and save a login cookie for the browser. The plugin
 * options are backed up here and restored by the global teardown.
 */
export default async function globalSetup(): Promise<void> {
  await loadPluginEnv();

  const data = wp<Fixture>('setup');
  const url = new URL(data.home);

  writeFileSync(
    storageStatePath,
    JSON.stringify({
      cookies: [{ ...data.cookie, domain: url.hostname, httpOnly: true, secure: url.protocol === 'https:', sameSite: 'Lax' }],
      origins: [],
    }),
  );

  process.env.AG_E2E_FIXTURE = JSON.stringify(data);
  process.env.AG_E2E_BASE_URL = data.home;
}
