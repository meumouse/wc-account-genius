import { describe, expect, it } from 'vitest';
import { cardAad, createDek, deriveKek, derivePassword, fromBase64, newKdf, openCard, randomBytes, rewrapDek, sealCard, toBase64, unwrapDek } from './vault-crypto';

// Few iterations: the tests check the construction, not the cost.
const kdf = newKdf(1000);
const share = toBase64(randomBytes(32));
const card = { number: '4111111111111111', holder: 'ANA SOUZA', exp_month: 9, exp_year: 2030 };

async function kek(password: string, serverShare = share) {
  return deriveKek(await derivePassword(password, kdf), serverShare, kdf);
}

describe('vault crypto', () => {
  it('derives the same auth hash for the same password only', async () => {
    const one = await derivePassword('correct horse', kdf);
    const two = await derivePassword('correct horse', kdf);
    const other = await derivePassword('wrong horse', kdf);

    expect(fromBase64(one.authHash)).toHaveLength(32);
    expect(one.authHash).toBe(two.authHash);
    expect(other.authHash).not.toBe(one.authHash);
    expect(one.authHash).not.toBe(toBase64(one.material));
  });

  it('seals and opens a card', async () => {
    const { wrapped, dek } = await createDek(await kek('correct horse'));
    const sealed = await sealCard(dek, card, cardAad(7, 'a'));

    expect(sealed.data).not.toContain('4111');
    expect(await openCard(dek, sealed, cardAad(7, 'a'))).toEqual(card);

    const again = await unwrapDek(wrapped, await kek('correct horse'));

    expect(await openCard(again, sealed, cardAad(7, 'a'))).toEqual(card);
  });

  it('refuses a wrong password, a wrong server share and moved ciphertexts', async () => {
    const { wrapped, dek } = await createDek(await kek('correct horse'));
    const sealed = await sealCard(dek, card, cardAad(7, 'a'));

    await expect(unwrapDek(wrapped, await kek('wrong horse'))).rejects.toThrow();
    await expect(unwrapDek(wrapped, await kek('correct horse', toBase64(randomBytes(32))))).rejects.toThrow();
    await expect(openCard(dek, sealed, cardAad(8, 'a'))).rejects.toThrow();
    await expect(openCard(dek, sealed, cardAad(7, 'b'))).rejects.toThrow();
  });

  it('keeps the cards when the password changes', async () => {
    const oldKek = await kek('correct horse');
    const { wrapped, dek } = await createDek(oldKek);
    const sealed = await sealCard(dek, card, cardAad(7, 'a'));
    const newKdf2 = newKdf(1000);
    const newKek = await deriveKek(await derivePassword('battery staple', newKdf2), share, newKdf2);
    const rewrapped = await rewrapDek(wrapped, oldKek, newKek);

    expect(await openCard(await unwrapDek(rewrapped, newKek), sealed, cardAad(7, 'a'))).toEqual(card);
    await expect(unwrapDek(rewrapped, oldKek)).rejects.toThrow();
  });

  it('never exposes the DEK', async () => {
    const { dek } = await createDek(await kek('correct horse'));

    expect(dek.extractable).toBe(false);
    await expect(globalThis.crypto.subtle.exportKey('raw', dek)).rejects.toThrow();
  });
});
