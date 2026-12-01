/**
 * Google Cloud Translation (v2) engine, through the REST API and the global `fetch`.
 *
 * Strings are sent as HTML with every token wrapped in a translate="no" span, then unwrapped and
 * decoded. Needs GOOGLE_TRANSLATE_API_KEY.
 */

import { TOKEN } from './placeholders.mjs';

const ENDPOINT = 'https://translation.googleapis.com/language/translate/v2';
const BATCH_SIZE = 50;
const MAX_RETRIES = 3;

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

const escapeHtml = (text) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

function decodeHtml(html) {
	const named = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'", nbsp: ' ' };

	return html.replace(/&(#x[0-9a-f]+|#\d+|[a-z]+);/gi, (match, code) => {
		if (code[0] === '#') {
			return String.fromCodePoint(code[1].toLowerCase() === 'x' ? parseInt(code.slice(2), 16) : parseInt(code.slice(1), 10));
		}

		return named[code.toLowerCase()] ?? match;
	});
}

/**
 * Turn a source string into HTML where every token is wrapped in a translate="no" span.
 *
 * @param {string} text Source string.
 * @returns {string} HTML sent to the API.
 */
export function protect(text) {
	let html = '';
	let last = 0;

	for (const match of text.matchAll(TOKEN)) {
		html += escapeHtml(text.slice(last, match.index)) + `<span translate="no">${escapeHtml(match[0])}</span>`;
		last = match.index + match[0].length;
	}

	return html + escapeHtml(text.slice(last));
}

/**
 * Undo protect() on a translated string.
 *
 * @param {string} html Translated HTML.
 * @returns {string} Translation.
 */
export const restore = (html) => decodeHtml(html.replace(/<span[^>]*>([\s\S]*?)<\/span>/g, '$1')).trim();

async function requestBatch(texts, target, apiKey, attempt = 0) {
	const response = await fetch(ENDPOINT, {
		method: 'POST',
		headers: { 'Content-Type': 'application/json', 'X-Goog-Api-Key': apiKey },
		body: JSON.stringify({ q: texts.map(protect), source: 'en', target, format: 'html' }),
	});

	if ((response.status === 429 || response.status >= 500) && attempt < MAX_RETRIES) {
		const delay = 2 ** (attempt + 1) * 1000;
		console.log(`    HTTP ${response.status}, retrying in ${delay / 1000}s (${attempt + 1}/${MAX_RETRIES})...`);
		await sleep(delay);

		return requestBatch(texts, target, apiKey, attempt + 1);
	}

	const body = await response.json().catch(() => ({}));

	if (!response.ok) {
		// A rejected key or request fails every later batch the same way: stop the run.
		throw Object.assign(new Error(`Google Cloud Translation returned HTTP ${response.status}: ${body?.error?.message ?? response.statusText}`), {
			fatal: [400, 401, 403].includes(response.status),
		});
	}

	return body.data.translations.map((item) => restore(item.translatedText));
}

/**
 * Translate queued items into one locale.
 *
 * @param {{ key: string, text: string }[]} items Queue.
 * @param {{ target: string }} locale Locale definition (LOCALES).
 * @returns {Promise<Map<string, string>>} Item key → translation.
 */
export async function translateWithGoogle(items, locale) {
	const apiKey = process.env.GOOGLE_TRANSLATE_API_KEY;

	if (!apiKey) {
		throw new Error('GOOGLE_TRANSLATE_API_KEY is not set. Add it to languages/.env or the root .env (see .env.example), or to the environment.\nGet a key at https://console.cloud.google.com/apis/credentials');
	}

	const translations = new Map();

	for (let i = 0; i < items.length; i += BATCH_SIZE) {
		const batch = items.slice(i, i + BATCH_SIZE);
		console.log(`    Batch ${i / BATCH_SIZE + 1}/${Math.ceil(items.length / BATCH_SIZE)} (${batch.length} strings)...`);

		try {
			(await requestBatch(batch.map((item) => item.text), locale.target, apiKey)).forEach((translation, index) => translations.set(batch[index].key, translation));
		} catch (error) {
			if (error.fatal) {
				throw error;
			}

			console.error(`    ! ${error.message}`);
		}
	}

	return translations;
}
