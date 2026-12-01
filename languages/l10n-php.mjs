/**
 * Build WordPress 6.5+ `.l10n.php` translation files from gettext-parser catalogs.
 *
 * WordPress (WP_Translation_File_PHP) expects a PHP file returning the PO headers as lowercase
 * top-level keys plus a `messages` array, and prefers it to the .mo of the same locale. Inside
 * `messages`:
 *   - a context is encoded as  msgctxt . "\4" . msgid   (EOT, 0x04)
 *   - a plural is encoded as   msgid . "\0" . msgid_plural  (NUL, 0x00),
 *     and its value joins the msgstr forms with "\0".
 */

const EOT = '\u0004';
const NUL = '\u0000';

/**
 * Escape a string for a single-quoted PHP literal (no `$var` interpolation).
 *
 * @param {string} value Raw string.
 * @returns {string} Escaped string.
 */
const escapeSingleQuoted = (value) => value.replace(/\\/g, '\\\\').replace(/'/g, "\\'");

/**
 * Render a string as a PHP literal. NUL/EOT cannot live in a single-quoted literal, so those
 * characters are emitted as double-quoted escapes and concatenated.
 *
 * @param {string} value Raw string.
 * @returns {string} PHP expression.
 */
function toPhpString(value) {
	if (!value.includes(NUL) && !value.includes(EOT)) {
		return `'${escapeSingleQuoted(value)}'`;
	}

	return value
		.split(/([\u0000\u0004])/)
		.filter(Boolean)
		.map((part) => (part === NUL ? '"\\0"' : part === EOT ? '"\\4"' : `'${escapeSingleQuoted(part)}'`))
		.join(' . ');
}

/**
 * Contents of the `.l10n.php` file of a catalog; untranslated entries are left out.
 *
 * @param {object} catalog gettext-parser table.
 * @returns {string} PHP source.
 */
export function catalogToPhp(catalog) {
	// Translations are text: a host name in a string (".apps.googleusercontent.com") loads nothing.
	const lines = ['<?php', '// phpcs:disable PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- translated strings only; nothing is loaded from the hosts they name.', 'return ['];

	for (const [name, value] of Object.entries(catalog.headers ?? {})) {
		lines.push(`\t${toPhpString(name.toLowerCase())} => ${toPhpString(value)},`);
	}

	lines.push("\t'messages' => [");

	for (const [context, entries] of Object.entries(catalog.translations)) {
		for (const [msgid, entry] of Object.entries(entries)) {
			const msgstr = entry.msgstr ?? [];

			if (msgid === '' || !msgstr.some(Boolean)) {
				continue;
			}

			const key = (context ? context + EOT : '') + msgid + (entry.msgid_plural ? NUL + entry.msgid_plural : '');

			lines.push(`\t\t${toPhpString(key)} => ${toPhpString(msgstr.join(NUL))},`);
		}
	}

	lines.push('\t],', '];', '');

	return lines.join('\n');
}
