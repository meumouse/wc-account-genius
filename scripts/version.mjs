/**
 * Single source of truth for "what version is this release?".
 *
 * Four declarations have to agree. WordPress compares the plugin header with the version the MDS
 * update check reports to decide an update exists, and readme.txt "Stable tag" documents the
 * release. When those drift, the installed plugin reports one version while the package carries
 * another, and the update either never surfaces or installs the wrong files.
 *
 * The build gates on this, so a mismatched package is never produced.
 */

import fs from 'node:fs/promises';
import path from 'node:path';

/**
 * Read the version from every place that declares it.
 *
 * @param {string} root Plugin root directory.
 * @param {string} slug Plugin slug (the main PHP file is <slug>.php).
 * @returns {Promise<Record<string, string|undefined>>} Source label => version.
 */
export async function readVersionSources(root, slug) {
	const pluginFile = await fs.readFile(path.join(root, `${slug}.php`), 'utf8');
	const readmeFile = await fs.readFile(path.join(root, 'readme.txt'), 'utf8');
	const packageFile = await fs.readFile(path.join(root, 'package.json'), 'utf8');

	return {
		[`${slug}.php (header)`]: pluginFile.match(/^\s*\*\s*Version:\s*(.+)$/m)?.[1].trim(),
		[`${slug}.php ($account_genius_plugin_version)`]: pluginFile.match(/\$account_genius_plugin_version\s*=\s*'([^']+)'/)?.[1],
		'readme.txt (Stable tag)': readmeFile.match(/^Stable tag:\s*(.+)$/m)?.[1].trim(),
		'package.json': JSON.parse(packageFile).version,
	};
}

/**
 * Resolve the release version, throwing when the declarations disagree.
 *
 * @param {string} root Plugin root directory.
 * @param {string} slug Plugin slug.
 * @param {(msg: string) => void} [onWarning] Called for non-fatal problems.
 * @returns {Promise<string>} The agreed version.
 */
export async function resolveVersion(root, slug, onWarning = () => {}) {
	const sources = await readVersionSources(root, slug);
	const missing = Object.entries(sources).filter(([, value]) => !value);

	if (missing.length > 0) {
		throw new Error(`Could not read a version from: ${missing.map(([key]) => key).join(', ')}.`);
	}

	if (new Set(Object.values(sources)).size > 1) {
		const detail = Object.entries(sources)
			.map(([key, value]) => `    ${key.padEnd(46)} ${value}`)
			.join('\n');

		throw new Error(`Version mismatch — align these before releasing:\n${detail}`);
	}

	const version = sources['package.json'];
	const readmeFile = await fs.readFile(path.join(root, 'readme.txt'), 'utf8');

	// A release whose changelog stops at the previous version tells users nothing
	// about what changed. Worth flagging, but the package still installs.
	if (!new RegExp(`^=\\s*${version.replace(/\./g, '\\.')}\\s*=$`, 'm').test(readmeFile)) {
		onWarning(`readme.txt has no "= ${version} =" changelog entry.`);
	}

	return version;
}

/**
 * The changelog entry of a version in readme.txt (the lines between "= x.y.z =" and the next entry).
 *
 * @param {string} readme readme.txt contents.
 * @param {string} version Version.
 * @returns {string} Markdown list, or an empty string.
 */
export function changelogEntry(readme, version) {
	const changelog = readme.split(/^== Changelog ==$/m)[1] ?? '';
	const lines = changelog.split(/\r?\n/);
	const start = lines.findIndex((line) => line.trim() === `= ${version} =`);

	if (start === -1) {
		return '';
	}

	const end = lines.findIndex((line, index) => index > start && /^(=+)\s.*\s\1$/.test(line.trim()));

	return lines
		.slice(start + 1, end === -1 ? undefined : end)
		.join('\n')
		.trim();
}
