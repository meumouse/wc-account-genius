/**
 * Translations written by hand (or by any external tool) in languages/manual/<locale>.json, applied
 * through the same pipeline as the machine engines: placeholders are checked and only empty entries
 * are filled.
 *
 * File format, keyed by the source string (prefixed with "<msgctxt>\u0004" for strings with a
 * context); plural entries hold [singular, plural]:
 *
 *   {
 *     "Save": "Salvar",
 *     "%d order": ["%d pedido", "%d pedidos"]
 *   }
 *
 * `node languages/translate.mjs --engine=file --export` writes languages/manual/source.json, the
 * list of strings to translate with their context and translators notes.
 */

import fs from 'node:fs';
import path from 'node:path';
import { languagesDir } from './compile.mjs';

/** Folder of the hand-written translation files. */
export const manualDir = path.join(languagesDir, 'manual');

/**
 * Translate a queue from languages/manual/<locale>.json.
 *
 * @param {{ key: string, entry: object, form: number }[]} items Queue (translate.mjs).
 * @param {{ locale: string }} locale Locale definition with its id.
 * @returns {Promise<Map<string, string>>} Queue key → translation.
 */
export async function translateWithFile(items, locale) {
	const file = path.join(manualDir, `${locale.locale}.json`);
	const translations = new Map();

	if (!fs.existsSync(file)) {
		console.warn(`  No ${path.relative(languagesDir, file)}: nothing to apply.`);

		return translations;
	}

	const manual = JSON.parse(fs.readFileSync(file, 'utf8'));

	for (const item of items) {
		const source = `${item.entry.msgctxt ? `${item.entry.msgctxt}\u0004` : ''}${item.entry.msgid}`;
		const value = manual[source];

		if (value === undefined || value === null) {
			continue;
		}

		const forms = Array.isArray(value) ? value : [value];
		const text = forms[item.form] ?? '';

		if (text) {
			translations.set(item.key, String(text));
		}
	}

	return translations;
}

/**
 * Write languages/manual/source.json: every template string with its plural, context and notes.
 *
 * @param {Iterable<object>} entries Template entries.
 * @returns {string} Written file.
 */
export function exportSource(entries) {
	const list = [];

	for (const entry of entries) {
		list.push({
			key: `${entry.msgctxt ? `${entry.msgctxt}\u0004` : ''}${entry.msgid}`,
			...(entry.msgid_plural ? { plural: entry.msgid_plural } : {}),
			...(entry.msgctxt ? { context: entry.msgctxt } : {}),
			...(entry.comments?.extracted ? { note: entry.comments.extracted } : {}),
		});
	}

	fs.mkdirSync(manualDir, { recursive: true });

	const file = path.join(manualDir, 'source.json');

	fs.writeFileSync(file, `${JSON.stringify(list, null, '\t')}\n`);

	return file;
}
