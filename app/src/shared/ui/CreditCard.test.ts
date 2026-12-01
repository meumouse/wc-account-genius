// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { nextTick, ref } from 'vue';
import CardForm from './CardForm.vue';
import CreditCard from './CreditCard.vue';

describe('CreditCard', () => {
  it('draws the typed card and hides itself from assistive technology', () => {
    const card = mount(CreditCard, { props: { number: '4111 1111', holder: 'Ana Souza', expiry: '09/30' } });

    expect(card.attributes('aria-hidden')).toBe('true');
    expect(card.attributes('data-ag-variant')).toBe('visa');
    expect(card.find('[data-ag-part="number"]').text()).toBe('4111 1111 •••• ••••');
    expect(card.find('[data-ag-part="holder"]').text()).toBe('Ana Souza');
    expect(card.find('[data-ag-part="expiry"]').text()).toBe('09/30');
  });

  it('shows only the last digits of a saved card', () => {
    const card = mount(CreditCard, { props: { brand: 'American Express', last4: '0005', masked: true } });

    expect(card.attributes('data-ag-variant')).toBe('amex');
    expect(card.find('[data-ag-part="number"]').text()).toBe('•••• •••••• •0005');
  });

  it('turns to the back', async () => {
    const card = mount(CreditCard, { props: { flipped: false } });

    expect(card.find('[data-flipped]').exists()).toBe(false);
    await card.setProps({ flipped: true });
    expect(card.find('[data-flipped]').exists()).toBe(true);
  });
});

describe('CardForm', () => {
  it('masks the number and the expiry, and has no security code field', async () => {
    const values = ref({ number: '', holder: '', expiry: '' });
    const form = mount(CardForm, {
      props: { modelValue: values.value, 'onUpdate:modelValue': (value: typeof values.value) => form.setProps({ modelValue: value }) },
    });
    const inputs = form.findAll('input');

    expect(inputs.map((input) => input.attributes('autocomplete'))).toEqual(['cc-number', 'cc-name', 'cc-exp']);

    await inputs[0].setValue('4111x111111111111');
    await nextTick();
    await nextTick();
    expect(form.props('modelValue').number).toBe('4111 1111 1111 1111');
    expect((inputs[0].element as HTMLInputElement).value).toBe('4111 1111 1111 1111');

    await inputs[2].setValue('0930');
    await nextTick();
    await nextTick();
    expect(form.props('modelValue').expiry).toBe('09/30');
    expect(form.find('[data-ag-part="expiry"]').text()).toBe('09/30');
  });
});
