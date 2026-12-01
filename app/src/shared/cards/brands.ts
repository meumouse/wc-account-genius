/**
 * Card numbers in the browser: the brand by the first digits, the Luhn check, the masks of the card
 * form and the grouping the 3D card draws. No framework and no DOM, so the checkout entry and
 * headless storefronts can reuse it.
 *
 * Brand ids follow WooCommerce's `card_type` of credit card tokens (`visa`, `mastercard`, `amex`…).
 */

export type CardBrand = 'visa' | 'mastercard' | 'amex' | 'elo' | 'hipercard' | 'diners' | 'discover' | 'jcb' | 'unionpay';

/**
 * Elo and Hipercard come before Visa, Mastercard and Discover: many of their BINs fall in the
 * others' ranges.
 */
const PATTERNS: [CardBrand, RegExp][] = [
  ['elo', /^(4011(78|79)|43(1274|8935)|45(1416|7393|763[12])|50(4175|6699|67\d{2}|9\d{3})|627780|63(6297|6368)|650(0(3[1-9]|[4-9]\d)|4(0[5-9]|[1-3]\d|8[5-9]|9\d)|5([0-2]\d|3[0-8]|4[1-9]|[5-8]\d|9[0-8])|7(0\d|1[0-8]|2[0-7])|9(0[1-9]|[1-6]\d|7[0-8]))|6516(5[2-9]|[6-7]\d)|6550([0-1]\d|2[1-9]|[3-4]\d|5[0-8]))/],
  ['hipercard', /^(606282|3841)/],
  ['amex', /^3[47]/],
  ['diners', /^3(0[0-5]|[68])/],
  ['jcb', /^35(2[89]|[3-8])/],
  ['unionpay', /^62/],
  ['discover', /^6(011|5|4[4-9])/],
  ['mastercard', /^(5[1-5]|2(2(2[1-9]|[3-9])|[3-6]|7([01]|20)))/],
  ['visa', /^4/],
];

export const CARD_BRANDS: readonly CardBrand[] = ['visa', 'mastercard', 'elo', 'amex', 'hipercard', 'diners', 'discover', 'jcb', 'unionpay'];

const LABELS: Record<CardBrand, string> = {
  visa: 'Visa',
  mastercard: 'Mastercard',
  amex: 'American Express',
  elo: 'Elo',
  hipercard: 'Hipercard',
  diners: 'Diners Club',
  discover: 'Discover',
  jcb: 'JCB',
  unionpay: 'UnionPay',
};

/** Names gateways use for the same brands ("Master", "American Express", "Diners Club"…). */
const ALIASES: Record<string, CardBrand> = {
  master: 'mastercard',
  americanexpress: 'amex',
  dinersclub: 'diners',
  hiper: 'hipercard',
};

export function onlyDigits(value: string): string {
  return value.replace(/\D/g, '');
}

/** The brand of a number (four digits at least), or null. */
export function detectBrand(number: string): CardBrand | null {
  const digits = onlyDigits(number);

  if (digits.length < 4) {
    return null;
  }

  return PATTERNS.find(([, pattern]) => pattern.test(digits))?.[0] ?? null;
}

/** A brand id from any spelling ("VISA", "Master", "American Express"), or null. */
export function normalizeBrand(value: string | null | undefined): CardBrand | null {
  const key = (value ?? '').replace(/[^A-Za-z]/g, '').toLowerCase();

  if (!key) {
    return null;
  }

  return ALIASES[key] ?? CARD_BRANDS.find((brand) => brand === key) ?? null;
}

export function brandLabel(brand: string | null | undefined): string {
  const id = normalizeBrand(brand);

  return id ? LABELS[id] : (brand ?? '');
}

/** Amex has a 4-digit security code; the others, 3. */
export function cvvLength(brand: string | null | undefined): number {
  return normalizeBrand(brand) === 'amex' ? 4 : 3;
}

/** Digit groups of the brand: 4-6-5 (Amex), 4-6-4 (Diners 14 digits) or 4-4-4-4(-3). */
export function digitGroups(brand: string | null | undefined, length = 16): number[] {
  const id = normalizeBrand(brand);

  if (id === 'amex') {
    return [4, 6, 5];
  }

  if (id === 'diners' && length <= 14) {
    return [4, 6, 4];
  }

  return length > 16 ? [4, 4, 4, 4, 3] : [4, 4, 4, 4];
}

export function luhn(number: string): boolean {
  const digits = onlyDigits(number);
  let sum = 0;

  for (let index = 0; index < digits.length; index++) {
    let digit = Number(digits[digits.length - 1 - index]);

    if (index % 2 === 1) {
      digit *= 2;

      if (digit > 9) {
        digit -= 9;
      }
    }

    sum += digit;
  }

  return digits.length > 0 && sum % 10 === 0;
}

/** "4111 1111 1111 1111" while typing (up to 19 digits). */
export function maskCardNumber(value: string): string {
  const digits = onlyDigits(value).slice(0, 19);
  const groups = digitGroups(detectBrand(digits), digits.length);
  const parts: string[] = [];
  let index = 0;

  for (const size of groups) {
    if (index >= digits.length) {
      break;
    }

    parts.push(digits.slice(index, index + size));
    index += size;
  }

  if (index < digits.length) {
    parts.push(digits.slice(index));
  }

  return parts.join(' ');
}

/**
 * The number the 3D card draws: the typed digits over the brand's groups and dots for the rest.
 * With `masked`, only the last four digits show.
 */
export function displayNumber(number: string, options: { brand?: string | null; masked?: boolean; last4?: string } = {}): string {
  const typed = onlyDigits(number);
  const brand = options.brand ?? detectBrand(typed);
  const groups = digitGroups(brand, typed.length || 16);
  const length = Math.max(groups.reduce((sum, size) => sum + size, 0), typed.length);
  let digits = typed.padEnd(length, '•');

  if (options.masked || (!typed && options.last4)) {
    const last4 = options.last4 ?? typed.slice(-4);

    digits = '•'.repeat(Math.max(0, length - last4.length)) + last4;
  }

  const parts: string[] = [];
  let index = 0;

  for (const size of groups) {
    parts.push(digits.slice(index, index + size));
    index += size;
  }

  if (index < digits.length) {
    parts.push(digits.slice(index));
  }

  return parts.join(' ');
}

/** "MM/AA" while typing. */
export function maskExpiry(value: string): string {
  const digits = onlyDigits(value).slice(0, 4);

  if (digits.length === 1 && Number(digits) > 1) {
    return `0${digits}/`;
  }

  return digits.length > 2 ? `${digits.slice(0, 2)}/${digits.slice(2)}` : digits;
}

/** "MM/AA" (or "MM/AAAA") as month and 4-digit year, or null when invalid. */
export function parseExpiry(value: string): { month: number; year: number } | null {
  const match = /^(\d{2})\s*\/\s*(\d{2}|\d{4})$/.exec(value.trim());

  if (!match) {
    return null;
  }

  const month = Number(match[1]);
  const year = match[2].length === 2 ? 2000 + Number(match[2]) : Number(match[2]);

  return month >= 1 && month <= 12 ? { month, year } : null;
}

/** "MM/AA" from a month and a year (2 or 4 digits). */
export function formatExpiry(month: number, year: number): string {
  return `${String(month).padStart(2, '0')}/${String(year).slice(-2)}`;
}

/** Whether the card still works in the month of `now` (cards expire at the end of the month). */
export function isExpired(month: number, year: number, now = new Date()): boolean {
  return new Date(year, month, 0, 23, 59, 59) < now;
}

/** The holder as printed on cards: unaccented capitals and single spaces, up to 64 characters. */
export function normalizeHolder(value: string): string {
  return value
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .replace(/[^A-Za-z ]/g, '')
    .replace(/\s+/g, ' ')
    .trimStart()
    .toUpperCase()
    .slice(0, 64);
}

export interface CardValues {
  number: string;
  holder: string;
  /** "MM/AA". */
  expiry: string;
}

export type CardErrorCode = 'number' | 'brand' | 'holder' | 'expiry' | 'expired';

/**
 * What is wrong with a card, by field (codes: the caller words them, so they can be translated).
 *
 * @param brands Accepted brands; empty accepts any.
 */
export function validateCard(values: CardValues, brands: readonly string[] = [], now = new Date()): Partial<Record<keyof CardValues, CardErrorCode>> {
  const errors: Partial<Record<keyof CardValues, CardErrorCode>> = {};
  const digits = onlyDigits(values.number);
  const brand = detectBrand(digits);

  if (digits.length < 13 || digits.length > 19 || !luhn(digits)) {
    errors.number = 'number';
  } else if (brands.length > 0 && (!brand || !brands.includes(brand))) {
    errors.number = 'brand';
  }

  if (normalizeHolder(values.holder).trim().length < 3) {
    errors.holder = 'holder';
  }

  const expiry = parseExpiry(values.expiry);

  if (!expiry) {
    errors.expiry = 'expiry';
  } else if (isExpired(expiry.month, expiry.year, now)) {
    errors.expiry = 'expired';
  }

  return errors;
}
