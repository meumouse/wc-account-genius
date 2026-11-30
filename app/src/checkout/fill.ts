import type { CardSecret } from '@/shared/cards/vault-crypto';

/**
 * Finding and filling the card fields of the payment method the customer chose, on the classic
 * checkout (shortcode, order-pay) and the Checkout block. No Vue: tested on plain DOM.
 */

/** Selectors of a gateway's fields (Account_Genius/Card_Vault/Checkout_Adapters), inside its box. */
export interface AdapterSpec {
  number?: string;
  holder?: string;
  expiry?: string;
  month?: string;
  year?: string;
  cvv?: string;
  /** `MM/YY`, `MM / YY` or `MM/YYYY` for a single expiry field. */
  expiry_format?: string;
}

/** The chosen payment method and the box that holds its fields. */
export interface Located {
  gateway: string;
  container: HTMLElement;
}

export interface CardFields {
  number: HTMLInputElement;
  holder?: HTMLInputElement;
  expiry?: HTMLInputElement;
  month?: HTMLInputElement | HTMLSelectElement;
  year?: HTMLInputElement | HTMLSelectElement;
  cvv?: HTMLInputElement;
  format: string;
}

/** A gateway's own filler (`window.accountGeniusCardFillers[gatewayId]`): true when it filled. */
export type CardFiller = (context: { container: HTMLElement; card: CardSecret }) => boolean | Promise<boolean>;

/** The payment method selected on the page, classic or block checkout. */
export function locate(doc: Document = document): Located | null {
  const classic = doc.querySelector<HTMLInputElement>('input[name="payment_method"]:checked');

  if (classic?.value) {
    const box = doc.querySelector<HTMLElement>(`.payment_box.payment_method_${cssEscape(classic.value)}`);

    return box ? { gateway: classic.value, container: box } : null;
  }

  const block = doc.querySelector<HTMLInputElement>('input[name="radio-control-wc-payment-method-options"]:checked');

  if (block?.value) {
    const option = block.closest('.wc-block-components-radio-control-accordion-option');
    const box = option?.querySelector<HTMLElement>('.wc-block-components-radio-control-accordion-content');

    return box ? { gateway: block.value, container: box } : null;
  }

  return null;
}

const GUESSES: Record<'number' | 'holder' | 'expiry' | 'month' | 'year' | 'cvv', string[]> = {
  number: ['[autocomplete="cc-number"]', '[name*="card_number" i]', '[name*="cardnumber" i]', '[name*="card-number" i]', '[id*="card-number" i]', '[id*="card_number" i]', '[id*="cardnumber" i]', '[name*="ccnum" i]'],
  holder: ['[autocomplete="cc-name"]', '[name*="holder" i]', '[id*="holder" i]', '[name*="card_name" i]', '[name*="cardname" i]', '[name*="name_on_card" i]', '[id*="card-name" i]'],
  expiry: ['[autocomplete="cc-exp"]', '[name*="card-expiry" i]', '[id*="card-expiry" i]', '[name*="card_expiry" i]', '[name*="expiry" i]:not([name*="month" i]):not([name*="year" i])', '[name*="expiration" i]:not([name*="month" i]):not([name*="year" i])'],
  month: ['[autocomplete="cc-exp-month"]', '[name*="exp_month" i]', '[name*="expiry_month" i]', '[name*="expiration_month" i]', '[name*="exp-month" i]', '[id*="exp-month" i]', '[id*="exp_month" i]'],
  year: ['[autocomplete="cc-exp-year"]', '[name*="exp_year" i]', '[name*="expiry_year" i]', '[name*="expiration_year" i]', '[name*="exp-year" i]', '[id*="exp-year" i]', '[id*="exp_year" i]'],
  cvv: ['[autocomplete="cc-csc"]', '[name*="cvv" i]', '[name*="cvc" i]', '[name*="csc" i]', '[name*="security_code" i]', '[id*="card-cvc" i]', '[id*="cvv" i]', '[id*="cvc" i]'],
};

function visible(element: Element): boolean {
  if (!(element instanceof HTMLElement) || element.hidden || (element as HTMLInputElement).type === 'hidden' || (element as HTMLInputElement).disabled) {
    return false;
  }

  const style = element.ownerDocument.defaultView?.getComputedStyle(element);

  return !style || (style.display !== 'none' && style.visibility !== 'hidden');
}

/** The first visible element matching one of the selectors (in order of preference). */
function find<T extends Element>(container: HTMLElement, selectors: string[]): T | undefined {
  for (const selector of selectors) {
    for (const element of container.querySelectorAll<T>(selector)) {
      if (visible(element)) {
        return element;
      }
    }
  }

  return undefined;
}

/**
 * The card fields in a gateway's box, or null when there is no fillable number field (no card
 * form, or one inside an iframe).
 */
export function findFields(container: HTMLElement, spec: AdapterSpec = {}): CardFields | null {
  // Adapter selectors are used as given; the guesses are attribute selectors for the given tags.
  const pick = <T extends Element>(key: keyof typeof GUESSES, tags = ['input']) =>
    find<T>(container, spec[key] ? [spec[key] as string] : GUESSES[key].map((guess) => tags.map((tag) => tag + guess).join(',')));
  const number = pick<HTMLInputElement>('number');

  if (!number) {
    return null;
  }

  const expiry = pick<HTMLInputElement>('expiry');

  return {
    number,
    holder: pick<HTMLInputElement>('holder'),
    expiry,
    month: expiry ? undefined : pick<HTMLInputElement | HTMLSelectElement>('month', ['input', 'select']),
    year: expiry ? undefined : pick<HTMLInputElement | HTMLSelectElement>('year', ['input', 'select']),
    cvv: pick<HTMLInputElement>('cvv'),
    format: spec.expiry_format || expiryFormat(expiry),
  };
}

/** The expiry format a single field expects, from its placeholder and length. */
export function expiryFormat(field?: HTMLInputElement): string {
  const hint = `${field?.placeholder ?? ''}`.toUpperCase();

  if (/YYYY|AAAA/.test(hint) || (field?.maxLength ?? 0) === 7) {
    return 'MM/YYYY';
  }

  return /\s\/\s/.test(hint) ? 'MM / YY' : 'MM/YY';
}

export function formatExpiryFor(format: string, month: number, year: number): string {
  const mm = String(month).padStart(2, '0');
  const yyyy = String(year);

  return format.replace('MM', mm).replace('YYYY', yyyy).replace('YY', yyyy.slice(-2));
}

/**
 * Set a field's value the way typing would: through the native setter (so React-controlled inputs
 * of the Checkout block notice it) followed by the events masks and validators listen to.
 */
export function setValue(element: HTMLInputElement | HTMLSelectElement, value: string): void {
  const prototype = element instanceof HTMLSelectElement ? HTMLSelectElement.prototype : HTMLInputElement.prototype;
  const setter = Object.getOwnPropertyDescriptor(prototype, 'value')?.set;

  element.focus({ preventScroll: true });

  if (setter) {
    setter.call(element, value);
  } else {
    element.value = value;
  }

  for (const type of ['input', 'change', 'keyup']) {
    element.dispatchEvent(new Event(type, { bubbles: true }));
  }

  element.dispatchEvent(new Event('blur'));
}

/** A select's option for a month or year ("1", "01", "2030", "30"). */
function option(select: HTMLSelectElement, candidates: string[]): string | null {
  for (const candidate of candidates) {
    const found = Array.from(select.options).find((item) => item.value === candidate || item.text.trim() === candidate);

    if (found) {
      return found.value;
    }
  }

  return null;
}

function setPart(field: HTMLInputElement | HTMLSelectElement, candidates: string[]): void {
  const value = field instanceof HTMLSelectElement ? option(field, candidates) : candidates[0];

  if (value !== null) {
    setValue(field, value);
  }
}

/** Fill the fields with a card and move the focus to the security code. */
export function fillFields(fields: CardFields, card: CardSecret): void {
  setValue(fields.number, card.number);

  if (fields.holder) {
    setValue(fields.holder, card.holder);
  }

  if (fields.expiry) {
    setValue(fields.expiry, formatExpiryFor(fields.format, card.exp_month, card.exp_year));
  }

  if (fields.month) {
    const month = String(card.exp_month);

    setPart(fields.month, [month.padStart(2, '0'), month]);
  }

  if (fields.year) {
    const year = String(card.exp_year);
    const short = year.slice(-2);
    const max = fields.year instanceof HTMLInputElement ? fields.year.maxLength : -1;

    setPart(fields.year, max === 2 ? [short] : fields.year instanceof HTMLSelectElement ? [year, short] : [year]);
  }

  if (fields.cvv) {
    fields.cvv.value = '';
    fields.cvv.focus();
  }
}

function cssEscape(value: string): string {
  return typeof CSS !== 'undefined' && CSS.escape ? CSS.escape(value) : value.replace(/[^\w-]/g, '\\$&');
}
