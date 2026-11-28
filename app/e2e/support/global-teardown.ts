import { rmSync } from 'node:fs';
import { storageStatePath } from './global-setup';
import { loadPluginEnv, wp } from './wp';

/** Delete the test customer, orders and products and restore the plugin options. */
export default async function globalTeardown(): Promise<void> {
  await loadPluginEnv();
  wp('teardown');
  rmSync(storageStatePath, { force: true });
}
