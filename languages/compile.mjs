#!/usr/bin/env node

/**
 * Merge languages/wc-account-genius.pot into every maintained locale and compile what ships.
 *
 * For each locale in LOCALES:
 *   wc-account-genius-<locale>.po                 template merged with the existing translations (msgmerge-like:
 *                                         new strings added empty, removed strings dropped)
 *   wc-account-genius-<locale>.mo                 PHP translations, loaded through load_plugin_textdomain()
 *   wc-account-genius-<locale>.l10n.php           the same in the WordPress 6.5+ PHP format, preferred to the .mo
 *   wc-account-genius-<locale>-account-genius-{admin,customer}.json
 *                                         admin app translations (strings referenced from app/src),
 *                                         loaded through wp_set_script_translations() by handle name
 *
 * No network access: machine translation lives in translate.mjs, which reuses these helpers.
 *
 * Usage:
 *   node languages/compile.mjs [--lang=<locale>]
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

import gettextParser from 'gettext-parser';

import { catalogToPhp } from './l10n-php.mjs';

export const languagesDir = path.dirname(fileURLToPath(import.meta.url));
export const TEXT_DOMAIN = 'wc-account-genius';
export const TEMPLATE = path.join(languagesDir, `${TEXT_DOMAIN}.pot`);

// Must match Admin\Assets::HANDLE, Frontend\Assets::HANDLE and Card_Vault\Checkout_Integration::HANDLE: WordPress looks for
// "<domain>-<locale>-<handle>.json" first. The apps share the strings of app/src (shared components).
const SCRIPT_HANDLES = ['account-genius-admin', 'account-genius-customer', 'account-genius-checkout'];
const SCRIPT_SOURCES = 'app/src/';

/**
 * Maintained locales (AGENTS.md §16). en_US is the source language and needs no files.
 * `name` is the target language given to the AI engine, `target` the Google Cloud Translation code
 * and `pluralForms` the rule WordPress core ships for the locale.
 */
export const LOCALES = {
	pt_BR: { name: 'Portuguese (Brazil)', target: 'pt', pluralForms: 'nplurals=2; plural=(n > 1);' },
	es_ES: { name: 'Spanish (Spain)', target: 'es', pluralForms: 'nplurals=2; plural=(n != 1);' },
};

/**
 * Locales selected with `--lang=<locale>` / `--lang <locale>`, or every maintained locale.
 *
 * @param {string[]} argv CLI arguments.
 * @returns {string[]} Locale codes.
 */
export function selectLocales(argv) {
	const index = argv.findIndex((arg) => arg === '--lang' || arg === '-l');
	const inline = argv.find((arg) => arg.startsWith('--lang='));
	const positional = argv[0] && !argv[0].startsWith('-') ? argv[0] : null;
	const selected = inline ? inline.slice('--lang='.length) : index !== -1 ? argv[index + 1] : positional;

	if (!selected) {
		return Object.keys(LOCALES);
	}

	if (!LOCALES[selected]) {
		throw new Error(`Unsupported locale "${selected}". Maintained locales: ${Object.keys(LOCALES).join(', ')}.`);
	}

	return [selected];
}

/**
 * PO header date ("YYYY-MM-DD HH:MM+ZZZZ"), in UTC.
 *
 * @param {Date} date Date.
 * @returns {string} Formatted date.
 */
export function poDate(date = new Date()) {
	return `${date.toISOString().slice(0, 16).replace('T', ' ')}+0000`;
}

export function poPath(locale) {
	return path.join(languagesDir, `${TEXT_DOMAIN}-${locale}.po`);
}

/**
 * Parse a .po/.pot file, or return null when it does not exist.
 *
 * @param {string} file Absolute path.
 * @returns {object|null} gettext-parser table.
 */
export function readPo(file) {
	return fs.existsSync(file) ? gettextParser.po.parse(fs.readFileSync(file)) : null;
}

/**
 * Iterate the real entries of a gettext-parser table (the header entry is skipped).
 *
 * @param {object} table gettext-parser table.
 * @returns {Generator<object>} Entries.
 */
export function* entriesOf(table) {
	for (const context of Object.values(table.translations)) {
		for (const [msgid, entry] of Object.entries(context)) {
			if (msgid !== '') {
				yield entry;
			}
		}
	}
}

export function isTranslated(entry) {
	return (entry.msgstr ?? []).length > 0 && entry.msgstr.every((value) => value !== '');
}

/**
 * Build a locale catalog from the template, keeping the existing translations of strings still in it.
 *
 * @param {object} template Parsed wc-account-genius.pot.
 * @param {object|null} existing Parsed wc-account-genius-<locale>.po.
 * @param {string} locale Locale code.
 * @returns {object} gettext-parser table.
 */
export function mergeTemplate(template, existing, locale) {
	const catalog = structuredClone(template);

	catalog.headers = {
		...template.headers,
		'PO-Revision-Date': existing?.headers?.['PO-Revision-Date'] || poDate(),
		'Language-Team': LOCALES[locale].name,
		Language: locale,
		'Plural-Forms': LOCALES[locale].pluralForms,
	};

	for (const entry of entriesOf(catalog)) {
		const previous = existing?.translations?.[entry.msgctxt ?? '']?.[entry.msgid];

		// A string that gained or lost its plural form must be translated again.
		if (previous && isTranslated(previous) && Boolean(previous.msgid_plural) === Boolean(entry.msgid_plural)) {
			entry.msgstr = previous.msgstr;
		} else {
			entry.msgstr = entry.msgid_plural ? ['', ''] : [''];
		}
	}

	return catalog;
}

/**
 * Jed 1.x payload read by wp_set_script_translations(), limited to the admin app strings: like
 * `wp i18n make-json`, strings only referenced from PHP never reach the browser.
 *
 * @param {object} catalog Locale catalog.
 * @param {string} locale Locale code.
 * @returns {object} JSON payload.
 */
function scriptTranslations(catalog, locale) {
	const messages = {
		'': { domain: TEXT_DOMAIN, lang: locale, 'plural-forms': LOCALES[locale].pluralForms },
	};

	for (const entry of entriesOf(catalog)) {
		if (isTranslated(entry) && String(entry.comments?.reference ?? '').includes(SCRIPT_SOURCES)) {
			messages[entry.msgctxt ? `${entry.msgctxt}\u0004${entry.msgid}` : entry.msgid] = entry.msgstr;
		}
	}

	return { domain: TEXT_DOMAIN, locale_data: { [TEXT_DOMAIN]: messages } };
}

/**
 * Write the .po, .mo, .l10n.php and admin app JSON of one locale.
 *
 * @param {object} catalog Locale catalog.
 * @param {string} locale Locale code.
 * @returns {{ total: number, translated: number }} Coverage.
 */
export function writeLocale(catalog, locale) {
	const base = path.join(languagesDir, `${TEXT_DOMAIN}-${locale}`);
	const entries = [...entriesOf(catalog)];

	fs.writeFileSync(`${base}.po`, gettextParser.po.compile(catalog));
	// The MO compiler leaves untranslated entries out, so WordPress falls back to the English text.
	fs.writeFileSync(`${base}.mo`, gettextParser.mo.compile(catalog));
	fs.writeFileSync(`${base}.l10n.php`, catalogToPhp(catalog));
	const json = `${JSON.stringify(scriptTranslations(catalog, locale))}\n`;

	for (const handle of SCRIPT_HANDLES) {
		fs.writeFileSync(`${base}-${handle}.json`, json);
	}

	return { total: entries.length, translated: entries.filter(isTranslated).length };
}

function main() {
	const template = readPo(TEMPLATE);

	if (!template) {
		throw new Error(`${path.basename(TEMPLATE)} not found. Run "npm run pot" first.`);
	}

	for (const locale of selectLocales(process.argv.slice(2))) {
		const { total, translated } = writeLocale(mergeTemplate(template, readPo(poPath(locale)), locale), locale);
		const missing = total - translated;

		console.log(`${locale}: ${translated}/${total} strings translated${missing ? ` (${missing} missing, run "npm run translate:ai")` : ''}.`);
	}
}

if (process.argv[1] && path.resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
	try {
		main();
	} catch (error) {
		console.error(error.message);
		process.exit(1);
	}
}
