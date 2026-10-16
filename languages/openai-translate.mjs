/**
 * AI translation engine backed by the OpenAI Chat Completions API (global `fetch`, no dependency).
 *
 * Unlike a plain machine-translation service, the model gets each string's context (msgctxt, the
 * "translators:" comment, the singular of a plural form) and is told to keep placeholders, tags,
 * code identifiers and brand names. Needs OPENAI_API_KEY; OPENAI_MODEL and OPENAI_BASE_URL are
 * optional overrides.
 */

const DEFAULT_MODEL = 'gpt-4o-mini';
const DEFAULT_BASE_URL = 'https://api.openai.com/v1';
const BATCH_SIZE = 20;
const DELAY_BETWEEN_BATCHES = 500;
const MAX_RETRIES = 4;

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

// Errors no retry or later batch can get past: exhausted quota, rejected key or model.
class FatalError extends Error {}

function systemPrompt(language) {
	return [
		'You are a professional software localizer for Account Genius, a WordPress plugin that turns WordPress and WooCommerce into the headless backend of a Next.js storefront (REST API, settings screens, SEO, analytics, checkout and account features).',
		`Translate each UI string from English into ${language} (natural, concise, as used in software interfaces).`,
		'',
		'Strict rules:',
		'- Preserve EXACTLY, without translating or reordering: sprintf placeholders (%s, %d, %1$s, %2$d, %%), {token} placeholders (e.g. {slug}, {order_id}), HTML tags and anything inside angle brackets (e.g. <code>, <key>, <order id>), HTML entities, URLs, REST paths (e.g. /store/products), hook names (e.g. Account Genius/Events/<event>), option keys, HTTP headers and other code identifiers.',
		'- Keep leading and trailing whitespace, line breaks and surrounding punctuation identical to the source.',
		'- Do NOT translate brand/product names: Account Genius, WordPress, WooCommerce, Next.js, Vercel, Google, Google Analytics, GA4, Google Merchant Center, Meta, Facebook, Pinterest, Yoast SEO, Rank Math, Advanced Custom Fields, ACF, Joinotify, WhatsApp, reCAPTCHA, Cloudflare Turnstile, MDS, MeuMouse.com.',
		'- Translate UI text only. Never add explanations, quotes or extra characters.',
		'',
		'You will receive a JSON object keyed by numeric ids. Each value is either the string to translate or an object { "text": string, "context": string }, where the context only disambiguates the text (a message context, a note for translators, or "plural form of ..." for the plural of a count) and must never be translated or included in the answer.',
		'Respond with a JSON object using the SAME ids as keys and the translated strings as values. Do not add or omit keys.',
	].join('\n');
}

async function requestBatch(batch, language, config) {
	const payload = Object.fromEntries(batch.map((item, index) => [String(index), item.context ? { text: item.text, context: item.context } : item.text]));
	const body = JSON.stringify({
		model: config.model,
		temperature: 0,
		response_format: { type: 'json_object' },
		messages: [
			{ role: 'system', content: systemPrompt(language) },
			{ role: 'user', content: JSON.stringify(payload) },
		],
	});

	let lastError;

	for (let attempt = 0; attempt <= MAX_RETRIES; attempt++) {
		let response;

		try {
			response = await fetch(`${config.baseUrl}/chat/completions`, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${config.apiKey}` },
				body,
			});
		} catch (error) {
			lastError = error;
			const delay = 2 ** attempt * 1000;
			console.log(`    Network error, retrying in ${delay / 1000}s (${attempt + 1}/${MAX_RETRIES})...`);
			await sleep(delay);
			continue;
		}

		// A 429 also means the account ran out of credits, which no retry fixes.
		if (response.status === 429) {
			const detail = await response.clone().json().catch(() => null);

			if (detail?.error?.type === 'insufficient_quota') {
				throw new FatalError(`OpenAI quota exhausted: ${detail.error.message}`);
			}
		}

		if (response.status === 429 || response.status >= 500) {
			lastError = new Error(`HTTP ${response.status}`);
			const delay = 2 ** (attempt + 1) * 1000;
			console.log(`    Rate limited / server error (${response.status}), retrying in ${delay / 1000}s (${attempt + 1}/${MAX_RETRIES})...`);
			await sleep(delay);
			continue;
		}

		if (!response.ok) {
			const error = new Error(`OpenAI request failed (${response.status}): ${await response.text()}`);

			throw [400, 401, 403, 404].includes(response.status) ? new FatalError(error.message) : error;
		}

		const content = (await response.json())?.choices?.[0]?.message?.content;

		if (!content) {
			throw new Error('OpenAI response did not contain any content.');
		}

		let parsed;

		try {
			parsed = JSON.parse(content);
		} catch (error) {
			throw new Error(`Could not parse the OpenAI JSON response: ${error.message}`);
		}

		const translations = new Map();

		batch.forEach((item, index) => {
			if (typeof parsed[String(index)] === 'string') {
				translations.set(item.key, parsed[String(index)]);
			}
		});

		return translations;
	}

	throw lastError ?? new Error('OpenAI request failed after retries.');
}

/**
 * Translate queued items into one locale.
 *
 * @param {{ key: string, text: string, context?: string }[]} items Queue.
 * @param {{ name: string }} locale Locale definition (LOCALES).
 * @returns {Promise<Map<string, string>>} Item key → translation.
 */
export async function translateWithOpenAI(items, locale) {
	const apiKey = process.env.OPENAI_API_KEY;

	if (!apiKey) {
		throw new Error('OPENAI_API_KEY is not set. Add it to languages/.env or the root .env (see .env.example), or to the environment.\nGet a key at https://platform.openai.com/api-keys');
	}

	const config = {
		apiKey,
		model: process.env.OPENAI_MODEL || DEFAULT_MODEL,
		baseUrl: (process.env.OPENAI_BASE_URL || DEFAULT_BASE_URL).replace(/\/+$/, ''),
	};
	const translations = new Map();
	const total = Math.ceil(items.length / BATCH_SIZE);

	console.log(`  Using OpenAI model "${config.model}".`);

	for (let i = 0; i < items.length; i += BATCH_SIZE) {
		const batch = items.slice(i, i + BATCH_SIZE);
		console.log(`    Batch ${i / BATCH_SIZE + 1}/${total} (${batch.length} strings)...`);

		try {
			for (const [key, value] of await requestBatch(batch, locale.name, config)) {
				translations.set(key, value);
			}
		} catch (error) {
			// Every later batch would fail the same way, so stop the whole run.
			if (error instanceof FatalError) {
				throw error;
			}

			console.error(`    ! Batch ${i / BATCH_SIZE + 1}: ${error.message}`);
		}

		if (i + BATCH_SIZE < items.length) {
			await sleep(DELAY_BETWEEN_BATCHES);
		}
	}

	return translations;
}
