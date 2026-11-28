// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import GoogleButton from './GoogleButton.vue';

describe('GoogleButton', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('opens the consent screen the server answers', async () => {
    const assign = vi.fn();

    vi.stubGlobal('location', { ...window.location, assign });

    const start = vi.fn().mockResolvedValue({ url: 'https://accounts.google.com/o/oauth2/v2/auth?state=x' });
    const wrapper = mount(GoogleButton, { props: { start, label: 'Continue with Google' } });

    expect(wrapper.text()).toContain('Continue with Google');
    expect(wrapper.find('[data-ag-component="google-mark"]').exists()).toBe(true);

    await wrapper.get('[data-ag-action="google-login"]').trigger('click');
    await flushPromises();

    expect(start).toHaveBeenCalledOnce();
    expect(assign).toHaveBeenCalledWith('https://accounts.google.com/o/oauth2/v2/auth?state=x');
  });

  it('reports a failure to start and can be pressed again', async () => {
    const start = vi.fn().mockRejectedValue(new Error('Sign in with Google is not available right now.'));
    const wrapper = mount(GoogleButton, { props: { start, label: 'Continue with Google' } });

    await wrapper.get('[data-ag-action="google-login"]').trigger('click');
    await flushPromises();

    expect(wrapper.emitted('error')?.[0]).toEqual(['Sign in with Google is not available right now.']);
    expect(wrapper.get('[data-ag-action="google-login"]').attributes('disabled')).toBeUndefined();
  });
});
