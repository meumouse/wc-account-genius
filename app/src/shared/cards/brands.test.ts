import { describe, expect, it } from 'vitest';
import { brandLabel, cvvLength, detectBrand, displayNumber, luhn, maskCardNumber, maskExpiry, normalizeBrand, normalizeHolder, parseExpiry, validateCard } from './brands';

describe('card brands', () => {
  it('detects brands by the first digits', () => {
    expect(detectBrand('4111 1111 1111 1111')).toBe('visa');
    expect(detectBrand('5555555555554444')).toBe('mastercard');
    expect(detectBrand('2223000048400011')).toBe('mastercard');
    expect(detectBrand('378282246310005')).toBe('amex');
    expect(detectBrand('6362970000457013')).toBe('elo');
    expect(detectBrand('4011780000000000')).toBe('elo');
    expect(detectBrand('6062825624254001')).toBe('hipercard');
    expect(detectBrand('30569309025904')).toBe('diners');
    expect(detectBrand('6011111111111117')).toBe('discover');
    expect(detectBrand('3530111333300000')).toBe('jcb');
    expect(detectBrand('411')).toBeNull();
    expect(detectBrand('9999 9999')).toBeNull();
  });

  it('normalizes gateway brand names', () => {
    expect(normalizeBrand('Master')).toBe('mastercard');
    expect(normalizeBrand('American Express')).toBe('amex');
    expect(normalizeBrand('VISA')).toBe('visa');
    expect(normalizeBrand('Diners Club')).toBe('diners');
    expect(normalizeBrand('unknown')).toBeNull();
    expect(brandLabel('amex')).toBe('American Express');
    expect(cvvLength('Amex')).toBe(4);
    expect(cvvLength('visa')).toBe(3);
  });

  it('checks Luhn', () => {
    expect(luhn('4111111111111111')).toBe(true);
    expect(luhn('4111111111111112')).toBe(false);
    expect(luhn('')).toBe(false);
  });

  it('masks while typing', () => {
    expect(maskCardNumber('4111111111111111')).toBe('4111 1111 1111 1111');
    expect(maskCardNumber('378282246310005')).toBe('3782 822463 10005');
    expect(maskCardNumber('41a1')).toBe('411');
    expect(maskExpiry('1228')).toBe('12/28');
    expect(maskExpiry('3')).toBe('03/');
    expect(maskExpiry('1')).toBe('1');
  });

  it('draws the number on the card', () => {
    expect(displayNumber('4111')).toBe('4111 •••• •••• ••••');
    expect(displayNumber('4111111111111111', { masked: true })).toBe('•••• •••• •••• 1111');
    expect(displayNumber('', { brand: 'amex', last4: '0005' })).toBe('•••• •••••• •0005');
  });

  it('parses expiry and holder', () => {
    expect(parseExpiry('09/30')).toEqual({ month: 9, year: 2030 });
    expect(parseExpiry('09/2030')).toEqual({ month: 9, year: 2030 });
    expect(parseExpiry('13/30')).toBeNull();
    expect(normalizeHolder('  joão  da silva')).toBe('JOAO DA SILVA');
  });

  it('validates a card', () => {
    const now = new Date(2026, 10, 30);

    expect(validateCard({ number: '4111 1111 1111 1111', holder: 'Ana Souza', expiry: '11/26' }, [], now)).toEqual({});
    expect(validateCard({ number: '4111 1111 1111 1112', holder: 'A', expiry: '10/26' }, [], now)).toEqual({ number: 'number', holder: 'holder', expiry: 'expired' });
    expect(validateCard({ number: '4111 1111 1111 1111', holder: 'Ana Souza', expiry: '1/2' }, ['mastercard'], now)).toEqual({ number: 'brand', expiry: 'expiry' });
  });
});
