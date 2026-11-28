#!/usr/bin/env node

/**
 * Generate languages/wc-account-genius.pot from the PHP sources and the Vue/TypeScript admin app.
 *
 * Dependency-free extractor for the gettext calls used in this codebase:
 *   __, _e, esc_html__, esc_html_e, esc_attr__, esc_attr_e  (single string)
 *   _x, esc_html_x, esc_attr_x                               (string + context)
 *   _n                                                      (singular + plural)
 * PHP calls are extracted only with the literal 'wc-account-genius' text domain. The app calls go
 * through app/src/shared/i18n, which binds the domain, so there the domain argument is left out
 * (`__('Save')`) and optional. String arguments must be quoted literals, as translate.wordpress.org
 * requires.
 * "translators:" comments right before a call are kept as extracted comments.
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const output = path.join(root, 'languages', 'wc-account-genius.pot');

const sources = [
	{ dir: 'admin/src', ext: ['.php'], domainOptional: false },
	{ dir: 'app/src', ext: ['.vue', '.ts'], domainOptional: true },
];
const files = ['wc-account-genius.php', 'uninstall.php'];

const STRING = String.raw`('(?:[^'\\]|\\.)*'|"(?:[^"\\]|\\.)*")`;
const SEP = String.raw`\s*,\s*`;
const DOMAIN = String.raw`(?:'wc-account-genius'|"wc-account-genius")`;

/**
 * Gettext call patterns.
 *
 * @param {boolean} domainOptional Whether the text domain argument may be left out (app sources).
 * @returns {{ kind: string, re: RegExp }[]} Patterns.
 */
function buildPatterns(domainOptional) {
	const domain = domainOptional ? String.raw`(?:${SEP}${DOMAIN})?` : `${SEP}${DOMAIN}`;

	return [
		{ kind: 'single', re: new RegExp(String.raw`\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*${STRING}${domain}\s*\)`, 'g') },
		{ kind: 'context', re: new RegExp(String.raw`\b(?:_x|esc_html_x|esc_attr_x)\(\s*${STRING}${SEP}${STRING}${domain}\s*\)`, 'g') },
		{ kind: 'plural', re: new RegExp(String.raw`\b_n\(\s*${STRING}${SEP}${STRING}${SEP}(?:\(\s*[a-z]+\s*\)\s*)?[^,()]+(?:\([^()]*\))?${domain}\s*\)`, 'g') },
	];
}

function walk(dir, ext, out) {
	if (!fs.existsSync(dir)) {
		return out;
	}

	for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
		const full = path.join(dir, entry.name);

		if (entry.isDirectory()) {
			walk(full, ext, out);
		} else if (ext.includes(path.extname(entry.name))) {
			out.push(full);
		}
	}

	return out;
}

function unquote(literal) {
	const quote = literal[0];
	const body = literal.slice(1, -1);

	return quote === "'" ? body.replace(/\\'/g, "'").replace(/\\\\/g, '\\') : JSON.parse(literal);
}

function escapePo(value) {
	return value.replace(/\\/g, '\\\\').replace(/"/g, '\\"').replace(/\n/g, '\\n').replace(/\t/g, '\\t');
}

function lineOf(text, index) {
	return text.slice(0, index).split('\n').length;
}

function translatorsComment(text, index) {
	const before = text.slice(Math.max(0, index - 400), index);
	const start = before.lastIndexOf('translators:');
	const end = start === -1 ? -1 : before.indexOf('*/', start);

	// The comment must close right before the call: on the same line or the line above.
	if (end === -1 || before.slice(end + 2).split('\n').length > 2) {
		return '';
	}

	return before.slice(start, end).replace(/\s+/g, ' ').trim();
}

const entries = new Map();
const allFiles = [
	...sources.flatMap(({ dir, ext, domainOptional }) => walk(path.join(root, dir), ext, []).map((file) => ({ file, patterns: buildPatterns(domainOptional) }))),
	...files.map((file) => path.join(root, file)).filter(fs.existsSync).map((file) => ({ file, patterns: buildPatterns(false) })),
];

for (const { file, patterns } of allFiles) {
	const text = fs.readFileSync(file, 'utf8');
	const rel = path.relative(root, file).replace(/\\/g, '/');

	for (const { kind, re } of patterns) {
		for (const match of text.matchAll(re)) {
			const msgid = unquote(match[1]);
			const extra = kind === 'single' ? null : unquote(match[2]);
			const context = kind === 'context' ? extra : null;
			const plural = kind === 'plural' ? extra : null;
			const key = `${context ?? ''}\u0004${msgid}`;
			const entry = entries.get(key) ?? { msgid, context, plural, refs: new Set(), comments: new Set() };
			const comment = translatorsComment(text, match.index);

			entry.refs.add(`${rel}:${lineOf(text, match.index)}`);

			if (comment) {
				entry.comments.add(comment);
			}

			entries.set(key, entry);
		}
	}
}

const header = [
	'# Copyright (C) 2026 MeuMouse.com',
	'# This file is distributed under the GPLv2 or later.',
	'msgid ""',
	'msgstr ""',
	'"Project-Id-Version: Account Genius\\n"',
	'"Report-Msgid-Bugs-To: https://github.com/meumouse/wc-account-genius/issues\\n"',
	'"MIME-Version: 1.0\\n"',
	'"Content-Type: text/plain; charset=UTF-8\\n"',
	'"Content-Transfer-Encoding: 8bit\\n"',
	'"X-Domain: wc-account-genius\\n"',
	'',
];

const body = [...entries.values()]
	.sort((a, b) => a.msgid.localeCompare(b.msgid))
	.map((entry) => {
		const lines = [];

		for (const comment of entry.comments) {
			lines.push(`#. ${comment}`);
		}

		lines.push(`#: ${[...entry.refs].join(' ')}`);

		if (entry.context) {
			lines.push(`msgctxt "${escapePo(entry.context)}"`);
		}

		lines.push(`msgid "${escapePo(entry.msgid)}"`);

		if (entry.plural) {
			lines.push(`msgid_plural "${escapePo(entry.plural)}"`, 'msgstr[0] ""', 'msgstr[1] ""');
		} else {
			lines.push('msgstr ""');
		}

		return lines.join('\n');
	});

fs.writeFileSync(output, `${header.join('\n')}\n${body.join('\n\n')}\n`);
console.log(`Wrote ${path.relative(root, output)} with ${entries.size} strings from ${allFiles.length} files.`);
