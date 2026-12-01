// @vitest-environment happy-dom
import { afterEach, describe, expect, it } from 'vitest';
import { fillFields, findFields, formatExpiryFor, locate } from './fill';

const card = { number: '4111111111111111', holder: 'ANA SOUZA', exp_month: 9, exp_year: 2030 };

afterEach(() => {
  document.body.innerHTML = '';
});

describe('checkout card fields', () => {
  it('finds the chosen method of the classic checkout and fills WooCommerce\'s card form', () => {
    document.body.innerHTML = `
      <ul class="wc_payment_methods">
        <li><input type="radio" name="payment_method" value="bacs"><div class="payment_box payment_method_bacs">Transfer</div></li>
        <li><input type="radio" name="payment_method" value="my_gateway" checked>
          <div class="payment_box payment_method_my_gateway">
            <input id="my_gateway-card-number" autocomplete="cc-number" name="my_gateway-card-number">
            <input id="my_gateway-card-expiry" autocomplete="cc-exp" placeholder="MM / YY">
            <input id="my_gateway-card-cvc" autocomplete="cc-csc" value="999">
          </div>
        </li>
      </ul>`;

    const located = locate();

    expect(located?.gateway).toBe('my_gateway');

    const fields = findFields(located!.container);
    const events: string[] = [];

    fields!.number.addEventListener('input', () => events.push('input'));
    fields!.number.addEventListener('change', () => events.push('change'));
    fillFields(fields!, card);

    expect(fields!.number.value).toBe('4111111111111111');
    expect(fields!.expiry!.value).toBe('09 / 30');
    expect(fields!.cvv!.value).toBe('');
    expect(document.activeElement).toBe(fields!.cvv);
    expect(events).toEqual(['input', 'change']);
  });

  it('fills split month and year selects and a holder field', () => {
    document.body.innerHTML = `
      <div class="box">
        <input name="gateway[card_number]">
        <input name="gateway[holder_name]">
        <select name="gateway[exp_month]"><option value="">MM</option><option value="09">09</option></select>
        <select name="gateway[exp_year]"><option value="">YYYY</option><option value="2030">2030</option></select>
        <input name="gateway[cvv]">
      </div>`;

    const fields = findFields(document.querySelector('.box') as HTMLElement);

    fillFields(fields!, card);

    expect(fields!.holder!.value).toBe('ANA SOUZA');
    expect(fields!.month!.value).toBe('09');
    expect(fields!.year!.value).toBe('2030');
  });

  it('uses the selectors of an adapter', () => {
    document.body.innerHTML = '<div class="box"><input class="pan"><input class="validity" placeholder="MM/AAAA"></div>';

    const fields = findFields(document.querySelector('.box') as HTMLElement, { number: '.pan', expiry: '.validity' });

    fillFields(fields!, card);
    expect(fields!.expiry!.value).toBe('09/2030');
  });

  it('finds the chosen method of the Checkout block', () => {
    document.body.innerHTML = `
      <div class="wc-block-components-radio-control-accordion-option">
        <input type="radio" name="radio-control-wc-payment-method-options" value="block_gateway" checked>
        <div class="wc-block-components-radio-control-accordion-content"><input autocomplete="cc-number"></div>
      </div>`;

    expect(locate()?.gateway).toBe('block_gateway');
    expect(findFields(locate()!.container)).not.toBeNull();
  });

  it('gives up without a fillable number field (iframes, hidden inputs)', () => {
    document.body.innerHTML = '<div class="box"><iframe></iframe><input type="hidden" name="card_number"></div>';

    expect(findFields(document.querySelector('.box') as HTMLElement)).toBeNull();
  });

  it('formats a single expiry field', () => {
    expect(formatExpiryFor('MM/YY', 3, 2031)).toBe('03/31');
    expect(formatExpiryFor('MM/YYYY', 3, 2031)).toBe('03/2031');
  });
});
