#!/usr/bin/env node

/**
 * Run the PHP harnesses (tests/run.php) inside the development site through WP-CLI.
 *
 * Usage:
 *   npm run test
 *   npm run test -- --only=settings,rest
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

const only = process.argv.find((arg) => arg.startsWith('--only='));
const env = { ...process.env };

if (only) {
	env.ACCOUNT_GENIUS_TEST_ONLY = only.slice('--only='.length);
}

const runner = path.join(root, 'tests', 'run.php').replace(/\\/g, '/');
const result = spawnSync(`${wpCli} eval-file "${runner}"`, { stdio: 'inherit', shell: true, env });

process.exit(result.status ?? 1);
