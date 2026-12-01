// @vitest-environment happy-dom
import { describe, expect, it } from 'vitest';
import { ApiError, type ApiClient } from '@/shared/api/client';
import { createCardVault } from './vault-client';
import { fromBase64, randomBytes, toBase64 } from './vault-crypto';

/**
 * A server that behaves like Card_Vault_Service for these tests: it keeps the auth hash (the real one
 * keeps an HMAC), the share and what the browser sends, and never sees a card number.
 */
function fakeServer() {
  const store = {
    salt: '',
    iterations: 0,
    auth: '',
    share: toBase64(randomBytes(32)),
    wrapped: null as unknown,
    cards: [] as Record<string, unknown>[],
    bodies: [] as unknown[],
  };
  const state = () => ({
    ready: true,
    configured: store.wrapped !== null,
    kdf: store.wrapped ? { salt: store.salt, iterations: store.iterations } : null,
    cards: store.cards,
    locked_until: null,
    max_cards: 5,
  });
  const session = { token: 'session', expires: Math.floor(Date.now() / 1000) + 600 };

  const api = {
    async request<T>(method: string, path: string, body: Record<string, unknown> = {}): Promise<T> {
      store.bodies.push(body);

      if (path === 'customer/card-vault' && method === 'GET') return state() as T;
      if (path.endsWith('/setup')) {
        Object.assign(store, { salt: body.salt, iterations: body.iterations, auth: body.auth_hash });
        return { server_share: store.share } as T;
      }
      if (path.endsWith('/setup/commit')) {
        store.wrapped = body.wrapped_dek;
        return { ...state(), session } as T;
      }
      if (path.endsWith('/unlock')) {
        if (body.auth_hash !== store.auth) throw new ApiError('Wrong vault password.', 'account_genius_vault_wrong_password', 403);
        return { ...state(), session, server_share: store.share, wrapped_dek: store.wrapped } as T;
      }
      if (path.endsWith('/cards') && method === 'POST') {
        const { session: token, ...card } = body;
        expect(token).toBe('session');
        store.cards.push({ ...card, expires: '', expired: false, created: 0, last_used: null });
        return state() as T;
      }
      if (path.endsWith('/password')) {
        if (body.auth_hash !== store.auth) throw new ApiError('Wrong vault password.', 'account_genius_vault_wrong_password', 403);
        Object.assign(store, { salt: body.salt, iterations: body.iterations, auth: body.new_auth_hash, wrapped: body.wrapped_dek });
        return { ...state(), session } as T;
      }

      throw new Error(`Unexpected ${method} ${path}`);
    },
  } as unknown as ApiClient;

  return { api, store };
}

const card = { number: '4111 1111 1111 1111', holder: 'Ana Souza', expiry: '09/30' };

describe('card vault client', () => {
  it('creates a vault, saves a card the server can\'t read and opens it again after locking', { timeout: 30_000 }, async () => {
    const { api, store } = fakeServer();
    const vault = createCardVault(api, { userId: 7, lockMinutes: 10 });

    await vault.setup('correct horse battery');
    expect(vault.state.unlocked).toBe(true);
    expect(fromBase64(store.salt)).toHaveLength(16);

    const saved = await vault.addCard(card, 'Personal');

    expect(saved.cards[0]).toMatchObject({ brand: 'visa', last4: '1111', exp_month: 9, exp_year: 2030, nickname: 'Personal' });
    expect(JSON.stringify(store.bodies)).not.toContain('4111111111111111');
    expect(JSON.stringify(store.bodies)).not.toContain('correct horse');

    vault.lock();
    await expect(vault.reveal(saved.cards[0])).rejects.toThrow();
    await expect(vault.unlock('wrong horse battery')).rejects.toThrow('Wrong vault password.');

    await vault.unlock('correct horse battery');
    expect(await vault.reveal(saved.cards[0])).toEqual({ number: '4111111111111111', holder: 'ANA SOUZA', exp_month: 9, exp_year: 2030 });
  });

  it('keeps the cards when the vault password changes', { timeout: 30_000 }, async () => {
    const { api } = fakeServer();
    const vault = createCardVault(api, { userId: 7, lockMinutes: 10 });

    await vault.setup('correct horse battery');
    const saved = await vault.addCard(card);

    await vault.changePassword('correct horse battery', 'new vault password');
    vault.lock();
    await expect(vault.unlock('correct horse battery')).rejects.toThrow();
    await vault.unlock('new vault password');
    expect((await vault.reveal(saved.cards[0])).number).toBe('4111111111111111');
  });
});
