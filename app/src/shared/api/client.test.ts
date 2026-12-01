// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from 'vitest';
import { ApiError, createApiClient } from './client';

describe('requestUrl', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('sends URLs of its own namespace through request(), preview transport included', async () => {
    const transport = vi.fn().mockResolvedValue({ data: { ok: true } });
    const client = createApiClient({ restUrl: 'https://shop.test/wp-json/account-genius/v1', nonce: 'n', transport });

    await expect(client.requestUrl('POST', 'https://shop.test/wp-json/account-genius/v1/customer/x', { a: 1 })).resolves.toEqual({ ok: true });
    expect(transport).toHaveBeenCalledWith('POST', 'customer/x', { a: 1 });
  });

  it('reaches other namespaces of the same site with the nonce', async () => {
    const fetch = vi.fn().mockResolvedValue(new Response(JSON.stringify({ done: true }), { status: 200 }));

    vi.stubGlobal('fetch', fetch);

    const client = createApiClient({ restUrl: `${window.location.origin}/wp-json/account-genius/v1/`, nonce: 'n' });

    await expect(client.requestUrl('POST', `${window.location.origin}/wp-json/my-plugin/v1/redeem`)).resolves.toEqual({ done: true });
    expect(fetch.mock.calls[0][0]).toBe(`${window.location.origin}/wp-json/my-plugin/v1/redeem`);
    expect(fetch.mock.calls[0][1].headers['X-WP-Nonce']).toBe('n');
  });

  it('refuses other origins', async () => {
    const fetch = vi.fn();

    vi.stubGlobal('fetch', fetch);

    const client = createApiClient({ restUrl: `${window.location.origin}/wp-json/account-genius/v1/`, nonce: 'n' });

    await expect(client.requestUrl('POST', 'https://evil.test/wp-json/x/v1/y')).rejects.toBeInstanceOf(ApiError);
    expect(fetch).not.toHaveBeenCalled();
  });
});
