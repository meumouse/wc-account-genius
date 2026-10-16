/**
 * Tokens a translation must give back unchanged: printf conversions (%s, %1$d, %%), {token}
 * placeholders and HTML-like tags (<code>, <key>). A broken printf placeholder throws in PHP 8, so
 * every engine's output goes through samePlaceholders() before it is kept.
 */

export const TOKEN = /%(?:\d+\$)?[-+0#]*\d*(?:\.\d+)?[bcdeEfFgGosuxX%]|\{[A-Za-z0-9_]+\}|<\/?[A-Za-z][^<>]*>/g;

const tokensOf = (text) => JSON.stringify((text.match(TOKEN) ?? []).sort());

/**
 * Whether a translation carries exactly the tokens of its source string.
 *
 * @param {string} source Source string.
 * @param {string} translation Translated string.
 * @returns {boolean} True when the tokens match.
 */
export const samePlaceholders = (source, translation) => tokensOf(source) === tokensOf(translation);
