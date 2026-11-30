/**
 * Cryptography of the card vault, in the browser only (WebCrypto, no library).
 *
 *   vault password ─PBKDF2-SHA256 (salt, iterations)─► k_pw ─HKDF "auth"─► auth hash (to the server)
 *   k_pw ‖ server share (released by the server once the auth hash matches) ─HKDF "kek"─► KEK
 *   KEK ─AES-GCM─► wraps the DEK (random AES-256-GCM key) ─► encrypts each card
 *
 * The server keeps the salt, an HMAC of the auth hash, its share (encrypted with its own key), the
 * wrapped DEK and the encrypted cards: it can't open them without the password, and the database
 * alone can't be used to try passwords offline without the server share. The DEK is unwrapped as a
 * non-extractable key and lives in memory only.
 */

/** PBKDF2 iterations for new vaults (OWASP recommendation for PBKDF2-HMAC-SHA256). */
export const DEFAULT_ITERATIONS = 600_000;

/** Key derivation parameters the server stores for the vault (base64 salt). */
export interface VaultKdf {
  salt: string;
  iterations: number;
}

/** AES-GCM output: base64 IV (12 bytes) and ciphertext with its tag. */
export interface Sealed {
  iv: string;
  data: string;
}

/** What a card's ciphertext holds. The security code is never part of it. */
export interface CardSecret {
  number: string;
  holder: string;
  exp_month: number;
  exp_year: number;
}

const encoder = new TextEncoder();
const decoder = new TextDecoder();

function subtle(): SubtleCrypto {
  if (!globalThis.crypto?.subtle) {
    throw new Error('vault_unsupported');
  }

  return globalThis.crypto.subtle;
}

export function toBase64(bytes: ArrayBuffer | Uint8Array): string {
  const view = bytes instanceof Uint8Array ? bytes : new Uint8Array(bytes);
  let binary = '';

  for (const byte of view) {
    binary += String.fromCharCode(byte);
  }

  return btoa(binary);
}

export function fromBase64(value: string): Uint8Array<ArrayBuffer> {
  const binary = atob(value);
  const bytes = new Uint8Array(binary.length);

  for (let index = 0; index < binary.length; index++) {
    bytes[index] = binary.charCodeAt(index);
  }

  return bytes;
}

export function randomBytes(length: number): Uint8Array<ArrayBuffer> {
  return globalThis.crypto.getRandomValues(new Uint8Array(length));
}

/** Fresh parameters for a new vault (or a new password). */
export function newKdf(iterations = DEFAULT_ITERATIONS): VaultKdf {
  return { salt: toBase64(randomBytes(16)), iterations };
}

/** The secret behind the password: what both the auth hash and the KEK come from. */
export interface PasswordSecret {
  /** Sent to the server to prove the password (base64, 32 bytes). */
  authHash: string;
  /** Raw k_pw, kept only until the KEK is derived. */
  material: Uint8Array<ArrayBuffer>;
}

async function hkdf(ikm: Uint8Array<ArrayBuffer>, salt: Uint8Array<ArrayBuffer>, info: string, bits = 256): Promise<ArrayBuffer> {
  const key = await subtle().importKey('raw', ikm, 'HKDF', false, ['deriveBits']);

  return subtle().deriveBits({ name: 'HKDF', hash: 'SHA-256', salt, info: encoder.encode(info) }, key, bits);
}

/** Stretch the vault password (PBKDF2) and derive the auth hash from it. */
export async function derivePassword(password: string, kdf: VaultKdf): Promise<PasswordSecret> {
  const base = await subtle().importKey('raw', encoder.encode(password.normalize('NFKC')), 'PBKDF2', false, ['deriveBits']);
  const material = new Uint8Array(await subtle().deriveBits({ name: 'PBKDF2', hash: 'SHA-256', salt: fromBase64(kdf.salt), iterations: kdf.iterations }, base, 256));
  const authHash = toBase64(await hkdf(material, fromBase64(kdf.salt), 'account-genius:vault:auth'));

  return { authHash, material };
}

/** The KEK from the password secret and the server share (base64). */
export async function deriveKek(secret: PasswordSecret, serverShare: string, kdf: VaultKdf): Promise<CryptoKey> {
  const share = fromBase64(serverShare);
  const ikm = new Uint8Array(secret.material.length + share.length);

  ikm.set(secret.material);
  ikm.set(share, secret.material.length);

  const bits = await hkdf(ikm, fromBase64(kdf.salt), 'account-genius:vault:kek');

  ikm.fill(0);

  return subtle().importKey('raw', bits, { name: 'AES-GCM' }, false, ['wrapKey', 'unwrapKey']);
}

/** A new DEK, wrapped by the KEK. Returns the wrapped key and the DEK ready to use. */
export async function createDek(kek: CryptoKey): Promise<{ wrapped: Sealed; dek: CryptoKey }> {
  const extractable = await subtle().generateKey({ name: 'AES-GCM', length: 256 }, true, ['encrypt', 'decrypt']);
  const wrapped = await wrapDek(extractable, kek);

  return { wrapped, dek: await unwrapDek(wrapped, kek) };
}

async function wrapDek(dek: CryptoKey, kek: CryptoKey): Promise<Sealed> {
  const iv = randomBytes(12);
  const data = await subtle().wrapKey('raw', dek, kek, { name: 'AES-GCM', iv, additionalData: encoder.encode('account-genius:vault:dek') });

  return { iv: toBase64(iv), data: toBase64(data) };
}

/** The DEK, non-extractable. Fails (OperationError) when the KEK is wrong. */
export async function unwrapDek(wrapped: Sealed, kek: CryptoKey): Promise<CryptoKey> {
  return subtle().unwrapKey(
    'raw',
    fromBase64(wrapped.data),
    kek,
    { name: 'AES-GCM', iv: fromBase64(wrapped.iv), additionalData: encoder.encode('account-genius:vault:dek') },
    { name: 'AES-GCM', length: 256 },
    false,
    ['encrypt', 'decrypt'],
  );
}

/**
 * Wrap the same DEK under a new KEK (password change): the DEK is unwrapped once more as
 * extractable, only for this.
 */
export async function rewrapDek(wrapped: Sealed, oldKek: CryptoKey, newKek: CryptoKey): Promise<Sealed> {
  const dek = await subtle().unwrapKey(
    'raw',
    fromBase64(wrapped.data),
    oldKek,
    { name: 'AES-GCM', iv: fromBase64(wrapped.iv), additionalData: encoder.encode('account-genius:vault:dek') },
    { name: 'AES-GCM', length: 256 },
    true,
    ['encrypt', 'decrypt'],
  );

  return wrapDek(dek, newKek);
}

/** Additional data binding a card's ciphertext to its account and id. */
export function cardAad(userId: number, cardId: string): string {
  return `account-genius:card:${userId}:${cardId}`;
}

export async function sealCard(dek: CryptoKey, card: CardSecret, aad: string): Promise<Sealed> {
  const iv = randomBytes(12);
  const data = await subtle().encrypt({ name: 'AES-GCM', iv, additionalData: encoder.encode(aad) }, dek, encoder.encode(JSON.stringify(card)));

  return { iv: toBase64(iv), data: toBase64(data) };
}

/** Fails (OperationError) when the key, the ciphertext or the additional data don't match. */
export async function openCard(dek: CryptoKey, sealed: Sealed, aad: string): Promise<CardSecret> {
  const plain = await subtle().decrypt({ name: 'AES-GCM', iv: fromBase64(sealed.iv), additionalData: encoder.encode(aad) }, dek, fromBase64(sealed.data));
  const value = JSON.parse(decoder.decode(plain)) as Partial<CardSecret>;

  return {
    number: String(value.number ?? ''),
    holder: String(value.holder ?? ''),
    exp_month: Number(value.exp_month ?? 0),
    exp_year: Number(value.exp_year ?? 0),
  };
}

/** A random card id (UUID v4). */
export function newCardId(): string {
  return globalThis.crypto.randomUUID();
}
