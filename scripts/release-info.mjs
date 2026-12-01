#!/usr/bin/env node

/**
 * Release facts for the publishing workflow (.github/workflows/release.yml).
 *
 * Checks that the pushed tag names the version every declaration agrees on (scripts/version.mjs) and
 * writes the release notes: the readme.txt changelog entry of that version. MDS stores the GitHub
 * Release body as the version's changelog, so the notes customers read come from the same place as
 * the plugin page.
 *
 * Usage:
 *   node scripts/release-info.mjs --tag=v3.0.0 [--notes=release-notes.md]
 *
 * Prints `version=<x.y.z>` and `prerelease=<true|false>` (GitHub output lines); exits 1 when the tag
 * and the version disagree.
 */

import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

import { changelogEntry, resolveVersion } from './version.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const slug = 'wc-account-genius';

const args = Object.fromEntries(
	process.argv
		.slice(2)
		.filter((arg) => arg.startsWith('--'))
		.map((arg) => {
			const [key, ...value] = arg.slice(2).split('=');

			return [key, value.join('=')];
		}),
);

async function main() {
	const tag = args.tag ?? process.env.GITHUB_REF_NAME ?? '';
	const version = await resolveVersion(root, slug, (message) => console.error(`warning: ${message}`));

	if (tag.replace(/^v/, '') !== version) {
		throw new Error(`Tag "${tag}" does not match the plugin version ${version}. Tag the release as v${version}.`);
	}

	if (args.notes) {
		const readme = await fs.readFile(path.join(root, 'readme.txt'), 'utf8');
		const entry = changelogEntry(readme, version);

		await fs.writeFile(path.resolve(root, args.notes), entry ? `${entry}\n` : `Account Genius ${version}.\n`);
	}

	console.log(`version=${version}`);
	console.log(`prerelease=${version.includes('-')}`);
}

main().catch((error) => {
	console.error(error.message);
	process.exit(1);
});
