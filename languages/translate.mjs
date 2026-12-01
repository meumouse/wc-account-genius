#!/usr/bin/env node

/**
 * Translate the missing strings of every maintained locale, then write the .po, .mo, .l10n.php and
 * admin app JSON (see compile.mjs).
 *
 * Engines:
 *   openai   AI translation (openai-translate.mjs): gets each string's context and translators note.
 *   google   Google Cloud Translation (google-translate.mjs). The default, as in the other plugins.
 *   file     Hand translations in languages/manual/<locale>.json (file-translate.mjs); --export
 *            writes languages/manual/source.json with every string to translate.
 *
 * Incremental: only empty entries are sent, so translations already in wc-account-genius-<locale>.po
 * (machine or edited by hand) are kept. A translation that does not give back every placeholder
 * (%s, %1$d, {token}, <tag>) is discarded and the string stays in English.
 *
 * Usage:
 *   node languages/translate.mjs [--engine=openai|google] [--lang=<locale>] [--retranslate-identical] [--dry-run]
 *
 * --retranslate-identical (-r, or RETRANSLATE_IDENTICAL=1) also re-queues entries whose translation
 * equals the English source: a passthrough is counted as done and would otherwise stay forever.
 * Keys come from the environment, languages/.env or the root .env: OPENAI_API_KEY (OPENAI_MODEL, OPENAI_BASE_URL),
 * GOOGLE_TRANSLATE_API_KEY, and TRANSLATE_ENGINE for the default engine.
 */

import path from 'node:path';
import { fileURLToPath } from 'node:url';

import { loadEnv } from '../scripts/env.mjs';
import { LOCALES, TEMPLATE, entriesOf, languagesDir, mergeTemplate, poDate, poPath, readPo, selectLocales, writeLocale } from './compile.mjs';
import { exportSource, translateWithFile } from './file-translate.mjs';
import { translateWithGoogle } from './google-translate.mjs';
import { translateWithOpenAI } from './openai-translate.mjs';
import { samePlaceholders } from './placeholders.mjs';

// languages/.env (where Joinotify keeps its keys) wins over the root .env; neither overrides the environment.
loadEnv(languagesDir);
loadEnv(path.resolve(languagesDir, '..'));

const ENGINES = {
	google: { label: 'Google Cloud Translation', translate: translateWithGoogle },
	openai: { label: 'OpenAI (AI)', translate: translateWithOpenAI },
	file: { label: 'Hand translations (languages/manual)', translate: translateWithFile },
};

// Suffix of the queue key under which an entry's plural form is translated.
const PLURAL_SUFFIX = '\u0000plural';

function selectEngine(argv) {
	const index = argv.findIndex((arg) => arg === '--engine' || arg === '-e');
	const inline = argv.find((arg) => arg.startsWith('--engine='));
	const engine = (inline ? inline.slice('--engine='.length) : index !== -1 ? argv[index + 1] : process.env.TRANSLATE_ENGINE || 'google').toLowerCase();

	if (!ENGINES[engine]) {
		throw new Error(`Unsupported engine "${engine}". Engines: ${Object.keys(ENGINES).join(', ')}.`);
	}

	return engine;
}

/**
 * Queue what is still untranslated. A plural entry queues its singular and plural forms separately,
 * the plural with its singular as context.
 *
 * @param {object} catalog Locale catalog (mergeTemplate()).
 * @param {boolean} retranslateIdentical Re-queue translations equal to their source.
 * @returns {{ key: string, entry: object, form: number, text: string, context: string }[]} Queue.
 */
function queue(catalog, retranslateIdentical) {
	const items = [];
	const missing = (translation, source) => !translation || (retranslateIdentical && translation === source);

	for (const entry of entriesOf(catalog)) {
		const key = `${entry.msgctxt ?? ''}\u0004${entry.msgid}`;
		const notes = [entry.msgctxt && `message context: ${entry.msgctxt}`, entry.comments?.extracted].filter(Boolean);

		if (missing(entry.msgstr[0], entry.msgid)) {
			items.push({ key, entry, form: 0, text: entry.msgid, context: notes.join('; ') });
		}

		if (entry.msgid_plural && missing(entry.msgstr[1], entry.msgid_plural)) {
			items.push({ key: key + PLURAL_SUFFIX, entry, form: 1, text: entry.msgid_plural, context: [`plural form of "${entry.msgid}"`, ...notes].join('; ') });
		}
	}

	return items;
}

/**
 * Store the valid translations in the catalog. A plural entry is only stored with every form.
 *
 * @param {object[]} items Queue.
 * @param {Map<string, string>} translations Queue key → translation.
 * @returns {{ stored: number, rejected: string[] }} Outcome.
 */
function apply(items, translations) {
	const forms = new Map();
	const rejected = [];

	for (const item of items) {
		const translation = translations.get(item.key);

		if (translation && !samePlaceholders(item.text, translation)) {
			rejected.push(item.text);
			continue;
		}

		if (translation) {
			const msgstr = forms.get(item.entry) ?? [...item.entry.msgstr];
			msgstr[item.form] = translation;
			forms.set(item.entry, msgstr);
		}
	}

	let stored = 0;

	for (const [entry, msgstr] of forms) {
		if (msgstr.every(Boolean)) {
			entry.msgstr = msgstr;
			stored += 1;
		}
	}

	return { stored, rejected };
}

async function main() {
	const argv = process.argv.slice(2);
	const engine = selectEngine(argv);
	const dryRun = argv.includes('--dry-run');
	const retranslateIdentical = argv.includes('--retranslate-identical') || argv.includes('-r') || process.env.RETRANSLATE_IDENTICAL === '1';
	const template = readPo(TEMPLATE);

	if (!template) {
		throw new Error(`${path.basename(TEMPLATE)} not found. Run "npm run pot" first.`);
	}

	if (argv.includes('--export')) {
		console.log(`Wrote ${path.relative(languagesDir, exportSource(entriesOf(template)))}.`);

		return;
	}

	console.log(`Account Genius translations (${ENGINES[engine].label})${retranslateIdentical ? ', re-translating entries equal to their source' : ''}${dryRun ? ', dry run' : ''}`);

	for (const locale of selectLocales(argv)) {
		const catalog = mergeTemplate(template, readPo(poPath(locale)), locale);
		const items = queue(catalog, retranslateIdentical);

		console.log(`\n${LOCALES[locale].name} (${locale}): ${items.length} strings to translate.`);

		if (dryRun) {
			continue;
		}

		if (items.length) {
			const { stored, rejected } = apply(items, await ENGINES[engine].translate(items, { ...LOCALES[locale], locale }));

			for (const text of rejected) {
				console.warn(`    ! Placeholders changed, left untranslated: ${JSON.stringify(text)}`);
			}

			if (stored) {
				catalog.headers['PO-Revision-Date'] = poDate();
			}
		}

		const { total, translated } = writeLocale(catalog, locale);
		console.log(`  Wrote wc-account-genius-${locale}.{po,mo,l10n.php} and the admin app JSON: ${translated}/${total} translated.`);
	}
}

if (process.argv[1] && path.resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
	main().catch((error) => {
		console.error(`\n${error.message}`);
		process.exit(1);
	});
}
