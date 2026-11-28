import { spawnSync } from 'node:child_process';
import { dirname, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

/** Root of the plugin (where `.env` lives). */
export const pluginRoot = resolve(dirname(fileURLToPath(import.meta.url)), '../../..');

const fixtures = resolve(dirname(fileURLToPath(import.meta.url)), 'fixtures.php').replace(/\\/g, '/');

/** What `fixtures.php setup` prints. */
export interface Fixture {
  home: string;
  account: string;
  user: { id: number; first_name: string; email: string };
  orders: Record<'completed' | 'processing' | 'pending', { id: number; number: string }>;
  cookie: { name: string; value: string; path: string; expires: number };
}

/** Load the plugin `.env` (ACCOUNT_GENIUS_WP_CLI) the same way the PHP test runner does. */
export async function loadPluginEnv(): Promise<void> {
  const module = (await import(pathToFileURL(resolve(pluginRoot, 'scripts/env.mjs')).href)) as { loadEnv: (root: string) => void };

  module.loadEnv(pluginRoot);
}

/**
 * Run a fixtures command through WP-CLI and return the JSON it prints.
 *
 * @param args Command and arguments (setup, mode canvas|classic [layout], teardown).
 */
export function wp<T = Record<string, unknown>>(...args: string[]): T {
  const cli = process.env.ACCOUNT_GENIUS_WP_CLI;

  if (!cli) {
    throw new Error('Set ACCOUNT_GENIUS_WP_CLI in the plugin .env (see .env.example) to run the end-to-end tests.');
  }

  const result = spawnSync(`${cli} eval-file "${fixtures}" ${args.map((arg) => `"${arg}"`).join(' ')}`, { shell: true, encoding: 'utf8' });
  const line = (result.stdout ?? '').trim().split(/\r?\n/).filter((entry) => entry.startsWith('{')).pop();

  if (result.status !== 0 || !line) {
    throw new Error(`WP-CLI failed (${args.join(' ')}): ${result.stderr || result.stdout}`);
  }

  return JSON.parse(line) as T;
}

/** Switch the render mode (and layout options) of the panel. */
export function setMode(mode: 'canvas' | 'classic', layout: Record<string, unknown> = {}): void {
  wp('mode', mode, Buffer.from(JSON.stringify(layout)).toString('base64'));
}

/** The fixture written by the global setup. */
export function fixture(): Fixture {
  return JSON.parse(process.env.AG_E2E_FIXTURE ?? '{}') as Fixture;
}
