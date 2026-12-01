#!/usr/bin/env node

/**
 * Seed the development site with demo data for every page of the customer panel
 * (tests/seed.php), or remove it.
 *
 * Usage:
 *   npm run seed
 *   npm run seed -- --mode=classic --password=secret
 *   npm run seed:clean
 *
 * ACCOUNT_GENIUS_WP_CLI (in `.env`) is the command that reaches the site, e.g.
 *   "php C:/path/to/wp-cli.phar --path=C:/path/to/site"
 */

import { spawnSync } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

import { loadEnv } from './env.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

loadEnv(root);

const wpCli = process.env.ACCOUNT_GENIUS_WP_CLI;

if (!wpCli) {
	console.error('Set ACCOUNT_GENIUS_WP_CLI in .env (see .env.example).');
	process.exit(1);
}

const command = process.argv.includes('--clean') ? 'clean' : 'seed';
const options = process.argv
	.slice(2)
	.map((arg) => arg.match(/^--(mode|password)=(.+)$/))
	.filter(Boolean)
	.map(([, key, value]) => `"${key}=${value.replace(/"/g, '')}"`);

const script = path.join(root, 'tests', 'seed.php').replace(/\\/g, '/');
const result = spawnSync(`${wpCli} eval-file "${script}" ${command} ${options.join(' ')}`, { stdio: 'inherit', shell: true });

process.exit(result.status ?? 1);
