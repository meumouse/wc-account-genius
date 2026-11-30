import { reactive, readonly } from 'vue';
import { ApiError, type ApiClient } from '@/shared/api/client';
import { detectBrand, normalizeHolder, onlyDigits, parseExpiry, type CardValues } from './brands';
import {
  cardAad,
  createDek,
  deriveKek,
  derivePassword,
  newCardId,
  newKdf,
  openCard,
  rewrapDek,
  sealCard,
  unwrapDek,
  type CardSecret,
  type Sealed,
  type VaultKdf,
} from './vault-crypto';

/** A saved card as the server lists it: metadata in clear, the rest encrypted. */
export interface VaultCard {
  id: string;
  brand: string;
  last4: string;
  exp_month: number;
  exp_year: number;
  /** "MM/AA". */
  expires: string;
  expired: boolean;
  nickname: string;
  created: number;
  last_used: number | null;
  sealed: Sealed;
}

/** GET /customer/card-vault. */
export interface VaultState {
  ready: boolean;
  configured: boolean;
  kdf: VaultKdf | null;
  cards: VaultCard[];
  /** Unix time until which wrong passwords locked the vault. */
  locked_until: number | null;
  max_cards: number;
}

interface VaultSession {
  token: string;
  expires: number;
}

type WithSession = VaultState & { session: VaultSession };
type Unlocked = WithSession & { server_share: string; wrapped_dek: Sealed };

export interface CardVaultOptions {
  /** Customer id: part of each card's additional data. */
  userId: number;
  /** Minutes the vault stays open. */
  lockMinutes: number;
}

/**
 * The card vault in the browser: talks to the customer routes and keeps the vault key (a
 * non-extractable CryptoKey) in memory only while the vault is open. Cards are encrypted and opened
 * here; the server never gets a number. Used by the customer panel and the checkout entry.
 */
export function createCardVault(api: ApiClient, options: CardVaultOptions) {
  const state = reactive({
    data: null as VaultState | null,
    loading: false,
    /** Whether the vault key is in memory. */
    unlocked: false,
    /** When the vault locks itself (ms). */
    lockAt: 0,
  });

  let dek: CryptoKey | null = null;
  let session: VaultSession | null = null;
  let timer = 0;

  function keep(data: VaultState): VaultState {
    const { ready, configured, kdf, cards, locked_until, max_cards } = data;

    state.data = { ready, configured, kdf, cards, locked_until, max_cards };

    return state.data;
  }

  function open(key: CryptoKey, next: VaultSession): void {
    dek = key;
    session = next;
    state.unlocked = true;
    state.lockAt = Math.min(next.expires * 1000, Date.now() + options.lockMinutes * 60_000);
    window.clearTimeout(timer);
    timer = window.setTimeout(lock, Math.max(0, state.lockAt - Date.now()));
  }

  /** Forget the vault key and the session. */
  function lock(): void {
    dek = null;
    session = null;
    state.unlocked = false;
    state.lockAt = 0;
    window.clearTimeout(timer);
  }

  function key(): CryptoKey {
    if (!dek || Date.now() >= state.lockAt) {
      lock();
      throw new ApiError('', 'vault_locked', 401);
    }

    return dek;
  }

  /** A write that needs the vault session; an expired session locks the vault. */
  async function write<T extends VaultState>(method: 'POST' | 'PATCH' | 'DELETE', path: string, body: Record<string, unknown> = {}): Promise<T> {
    key();

    try {
      const result = await api.request<T>(method, path, { ...body, session: session?.token ?? '' });

      keep(result);

      return result;
    } catch (error) {
      if (error instanceof ApiError && error.code === 'account_genius_vault_session_expired') {
        lock();
      }

      throw error;
    }
  }

  async function load(): Promise<VaultState> {
    state.loading = true;

    try {
      return keep(await api.request<VaultState>('GET', 'customer/card-vault'));
    } finally {
      state.loading = false;
    }
  }

  /** Create the vault with its password and leave it open. */
  async function setup(password: string): Promise<VaultState> {
    const kdf = newKdf();
    const secret = await derivePassword(password, kdf);
    const { server_share } = await api.request<{ server_share: string }>('POST', 'customer/card-vault/setup', {
      auth_hash: secret.authHash,
      salt: kdf.salt,
      iterations: kdf.iterations,
    });
    const kek = await deriveKek(secret, server_share, kdf);
    const created = await createDek(kek);

    secret.material.fill(0);

    const result = await api.request<WithSession>('POST', 'customer/card-vault/setup/commit', { auth_hash: secret.authHash, wrapped_dek: created.wrapped });

    open(created.dek, result.session);

    return keep(result);
  }

  async function release(password: string): Promise<{ result: Unlocked; secret: Awaited<ReturnType<typeof derivePassword>>; kdf: VaultKdf }> {
    const kdf = state.data?.kdf ?? (await load()).kdf;

    if (!kdf) {
      throw new ApiError('', 'account_genius_vault_missing', 404);
    }

    const secret = await derivePassword(password, kdf);
    const result = await api.request<Unlocked>('POST', 'customer/card-vault/unlock', { auth_hash: secret.authHash });

    return { result, secret, kdf };
  }

  /** Check the password and open the vault. */
  async function unlock(password: string): Promise<VaultState> {
    try {
      const { result, secret, kdf } = await release(password);
      const kek = await deriveKek(secret, result.server_share, kdf);

      secret.material.fill(0);
      open(await unwrapDek(result.wrapped_dek, kek), result.session);

      return keep(result);
    } catch (error) {
      if (error instanceof ApiError && error.code === 'account_genius_vault_locked') {
        await load().catch(() => undefined);
      }

      throw error;
    }
  }

  /** Encrypt and save a card (the number, holder and expiry; never a security code). */
  async function addCard(values: CardValues, nickname = ''): Promise<VaultState> {
    const id = newCardId();
    const number = onlyDigits(values.number);
    const expiry = parseExpiry(values.expiry);

    if (!expiry) {
      throw new ApiError('', 'invalid_expiry', 422);
    }

    const sealed = await sealCard(key(), { number, holder: normalizeHolder(values.holder).trim(), exp_month: expiry.month, exp_year: expiry.year }, cardAad(options.userId, id));

    return write('POST', 'customer/card-vault/cards', {
      id,
      sealed,
      brand: detectBrand(number) ?? '',
      last4: number.slice(-4),
      exp_month: expiry.month,
      exp_year: expiry.year,
      nickname,
    });
  }

  /** The card's number, holder and expiry (the vault must be open). */
  async function reveal(card: VaultCard): Promise<CardSecret> {
    return openCard(key(), card.sealed, cardAad(options.userId, card.id));
  }

  const rename = (card: VaultCard, nickname: string) => write('PATCH', `customer/card-vault/cards/${card.id}`, { nickname });
  const remove = (card: VaultCard) => write('DELETE', `customer/card-vault/cards/${card.id}`);
  const markUsed = (card: VaultCard) => write('POST', `customer/card-vault/cards/${card.id}/used`);

  /** Change the vault password: the same vault key, wrapped under the new one. */
  async function changePassword(current: string, next: string): Promise<VaultState> {
    const { result, secret, kdf } = await release(current);
    const oldKek = await deriveKek(secret, result.server_share, kdf);
    const nextKdf = newKdf();
    const nextSecret = await derivePassword(next, nextKdf);
    const nextKek = await deriveKek(nextSecret, result.server_share, nextKdf);
    const wrapped = await rewrapDek(result.wrapped_dek, oldKek, nextKek);

    secret.material.fill(0);
    nextSecret.material.fill(0);

    const changed = await api.request<WithSession>('POST', 'customer/card-vault/password', {
      session: result.session.token,
      auth_hash: secret.authHash,
      new_auth_hash: nextSecret.authHash,
      salt: nextKdf.salt,
      iterations: nextKdf.iterations,
      wrapped_dek: wrapped,
    });

    open(await unwrapDek(wrapped, nextKek), changed.session);

    return keep(changed);
  }

  const sendResetCode = () => api.request<{ sent: boolean; email: string }>('POST', 'customer/card-vault/reset/code');

  /** Delete the vault and its cards (password forgotten). */
  async function reset(proof: { password?: string; code?: string }): Promise<VaultState> {
    lock();

    return keep(await api.request<VaultState>('DELETE', 'customer/card-vault', proof));
  }

  return {
    state: readonly(state),
    load,
    setup,
    unlock,
    lock,
    addCard,
    reveal,
    rename,
    remove,
    markUsed,
    changePassword,
    sendResetCode,
    reset,
  };
}

export type CardVault = ReturnType<typeof createCardVault>;
