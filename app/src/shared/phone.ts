import { ref, watch, type Ref } from 'vue';

/**
 * Phone numbers for reading: an E.164 number (`+5511987654321`) shown the international way
 * (`+55 11 98765-4321`) with libphonenumber's data from intl-tel-input, which loads on demand (the
 * same chunk the phone field uses). Until it arrives, and for anything that isn't E.164, the number
 * shows as stored.
 */
type Utils = { formatNumber(number: string, iso2: string | undefined, format?: number): string; numberFormat: { INTERNATIONAL: number } };

let utils: Promise<Utils> | null = null;

function loadUtils(): Promise<Utils> {
  utils ??= import('intl-tel-input/utils').then((module) => module.default as Utils);

  return utils;
}

/** The international form of an E.164 number; the number itself when it can't be formatted. */
export async function formatPhone(number: string): Promise<string> {
  if (!/^\+\d{8,15}$/.test(number)) {
    return number;
  }

  try {
    const library = await loadUtils();

    return library.formatNumber(number, undefined, library.numberFormat.INTERNATIONAL) || number;
  } catch {
    return number;
  }
}

/** Reactive international form of a number that may change. */
export function useFormattedPhone(source: () => string): Ref<string> {
  const formatted = ref(source());

  watch(
    source,
    async (number) => {
      formatted.value = number;

      const result = await formatPhone(number);

      // A newer number may have arrived meanwhile.
      if (source() === number) {
        formatted.value = result;
      }
    },
    { immediate: true },
  );

  return formatted;
}
