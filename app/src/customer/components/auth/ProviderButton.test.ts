// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import ProviderButton from './ProviderButton.vue';
import type { AuthProvider } from '../../types';

const base: AuthProvider = { id: 'facebook', label: 'Continue with Facebook', labels: { register: 'Sign up with Facebook' }, mark: '', type: 'redirect', position: 'above', contexts: ['login', 'register'] };

describe('ProviderButton', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('opens the URL of the screen', async () => {
    const assign = vi.fn();

    vi.stubGlobal('location', { ...window.location, assign });

    const wrapper = mount(ProviderButton, { props: { provider: { ...base, urls: { login: 'https://social.test/login', register: 'https://social.test/register' } }, context: 'register' } });

    expect(wrapper.text()).toContain('Sign up with Facebook');

    await wrapper.get('[data-ag-action="facebook-login"]').trigger('click');
    await flushPromises();

    expect(assign).toHaveBeenCalledWith('https://social.test/register');
  });

  it('asks the start route for the URL', async () => {
    const assign = vi.fn();
    const fetch = vi.fn().mockResolvedValue(new Response(JSON.stringify({ url: 'https://social.test/consent' }), { status: 200 }));

    vi.stubGlobal('location', { ...window.location, assign, href: window.location.href, origin: window.location.origin });
    vi.stubGlobal('fetch', fetch);

    const wrapper = mount(ProviderButton, { props: { provider: { ...base, start: `${window.location.origin}/wp-json/my/v1/start` }, context: 'login' } });

    await wrapper.get('button').trigger('click');
    await flushPromises();

    expect(JSON.parse(fetch.mock.calls[0][1].body)).toEqual({ context: 'login' });
    expect(assign).toHaveBeenCalledWith('https://social.test/consent');
  });

  it('reports a failure', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(JSON.stringify({ message: 'Not configured.' }), { status: 500 })));

    const wrapper = mount(ProviderButton, { props: { provider: { ...base, start: `${window.location.origin}/wp-json/my/v1/start` }, context: 'login' } });

    await wrapper.get('button').trigger('click');
    await flushPromises();

    expect(wrapper.emitted('error')?.[0]).toEqual(['Not configured.']);
  });
});
