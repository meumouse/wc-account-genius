/**
 * Thin wrapper around the WordPress `wp.i18n` runtime (loaded as a script dependency).
 * Falls back to the untranslated text when the runtime is unavailable.
 *
 * Always pass the literal 'wc-account-genius' text domain so the .pot extractor picks the string up.
 */
export const textDomain = 'wc-account-genius';

export function __(text: string, domain: string = textDomain): string {
  return window.wp?.i18n?.__(text, domain) ?? text;
}

export function _n(single: string, plural: string, number: number, domain: string = textDomain): string {
  return window.wp?.i18n?._n(single, plural, number, domain) ?? (number === 1 ? single : plural);
}

export function sprintf(format: string, ...args: unknown[]): string {
  const formatter = window.wp?.i18n?.sprintf;

  if (formatter) {
    return formatter(format, ...args);
  }

  let index = 0;

  return format.replace(/%(\d+\$)?[sd]/g, () => String(args[index++] ?? ''));
}
