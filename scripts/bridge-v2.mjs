#!/usr/bin/env node

/**
 * Bridge release for version 2 sites (one-time, roadmap section 9).
 *
 * Version 2 checks for updates by reading updater/plugin-update-checker.json from the `main` branch on
 * GitHub and downloads dist/wc-account-genius.zip from the same branch. Those sites never talk to MDS,
 * so the first version 3 release also has to reach them this way:
 *
 *   1. `npm run build` produces release/wc-account-genius-<version>.zip.
 *   2. `npm run release:bridge` copies it to dist/wc-account-genius.zip and points the JSON at it,
 *      with the version 3 requirements (WordPress 6.8, PHP 8.1): the version 2 updater offers the
 *      update only to sites that meet them.
 *   3. Commit both files and merge to `main` together with the tag, so the JSON never announces a
 *      version the zip does not carry.
 *
 * After the update, sites run version 3 and update through MDS; the JSON and the zip can be removed
 * once version 2 installs are gone (planned for 3.1).
 *
 * Usage:
 *   node scripts/bridge-v2.mjs [--dry-run]
 */

import { existsSync } from 'node:fs';
import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

import { changelogEntry, resolveVersion } from './version.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const slug = 'wc-account-genius';
const dryRun = process.argv.includes('--dry-run');

const jsonPath = path.join(root, 'updater/plugin-update-checker.json');
const zipTarget = path.join(root, 'dist', `${slug}.zip`);

/**
 * Turn the readme.txt changelog entry ("* line" list) into the HTML the plugin details modal shows.
 *
 * @param {string} entry Changelog entry.
 * @returns {string} HTML list.
 */
function changelogHtml(entry) {
	const escape = (text) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
	const items = entry
		.split(/\r?\n/)
		.map((line) => line.replace(/^\*\s*/, '').trim())
		.filter(Boolean)
		.map((line) => `<li>${escape(line)}</li>`);

	return items.length ? `<ul>${items.join('')}</ul>` : '';
}

async function main() {
	const version = await resolveVersion(root, slug, (message) => console.warn(`! ${message}`));
	const zipSource = path.join(root, 'release', `${slug}-${version}.zip`);

	if (!existsSync(zipSource)) {
		throw new Error(`${path.relative(root, zipSource)} not found: run "npm run build" first.`);
	}

	const readme = await fs.readFile(path.join(root, 'readme.txt'), 'utf8');
	const header = (name) => readme.match(new RegExp(`^${name}:\\s*(.+)$`, 'm'))?.[1].trim();
	const data = JSON.parse(await fs.readFile(jsonPath, 'utf8'));

	// The plugin name and the readme short description (the line after the headers), in English like
	// the rest of version 3.
	data.name = readme.match(/^=== (.+) ===$/m)?.[1].trim() ?? data.name;
	data.version = version;
	data.requires = header('Requires at least');
	data.requires_php = header('Requires PHP');
	data.tested = header('Tested up to');
	data.last_updated = new Date().toISOString().slice(0, 19).replace('T', ' ');
	data.sections = {
		...data.sections,
		description: readme.split(/\r?\n\r?\n/)[1]?.trim() ?? data.sections?.description,
		changelog: changelogHtml(changelogEntry(readme, version)),
	};

	if (dryRun) {
		console.log(JSON.stringify(data, null, '\t'));
		return;
	}

	await fs.mkdir(path.dirname(zipTarget), { recursive: true });
	await fs.copyFile(zipSource, zipTarget);
	await fs.writeFile(jsonPath, `${JSON.stringify(data, null, '\t')}\n`);

	console.log(`Bridge ready: dist/${slug}.zip is ${version} and updater/plugin-update-checker.json announces it.`);
	console.log('Commit both files and merge them to main together with the release tag.');
}

main().catch((error) => {
	console.error(error.message);
	process.exit(1);
});
