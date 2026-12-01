// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { createMemoryHistory, createRouter } from 'vue-router';
import AgNodeRenderer from './AgNodeRenderer.vue';
import { nodeContextKey, type NodeContext } from './context';
import type { UiNode } from './types';
import { ApiError } from '@/shared/api/client';

const form: UiNode = {
  component: 'form',
  props: {
    submit_label: 'Redeem',
    fields: [
      { key: 'points', type: 'number', label: 'Points', value: 100 },
      { key: 'note', type: 'textarea', label: 'Note' },
      { key: 'gift', type: 'checkbox', label: 'Gift', checked: true },
      { key: 'source', type: 'hidden', value: 'panel' },
    ],
  },
  action: { type: 'request', method: 'POST', url: '/wp-json/my/v1/redeem', body: { campaign: 'winter' }, then: 'reload' },
};

function setup(request: NodeContext['request']) {
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:path(.*)*', component: { render: () => null } }] });

  return mount(AgNodeRenderer, {
    props: { nodes: [form] },
    global: { plugins: [router], provide: { [nodeContextKey as symbol]: { request, endpointPath: () => '' } } },
    attachTo: document.body,
  });
}

describe('AgNodeForm', () => {
  afterEach(() => {
    document.body.innerHTML = '';
  });

  it('sends its values with the body of the action and lets the host reload', async () => {
    const request = vi.fn().mockResolvedValue({ message: 'Done.' });
    const wrapper = setup(request);

    expect(wrapper.findAll('label').map((label) => label.text())).toContain('Points');
    expect(wrapper.find('input[type="hidden"]').exists()).toBe(false);

    await wrapper.get('textarea').setValue('Thanks');
    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(request).toHaveBeenCalledWith('POST', '/wp-json/my/v1/redeem', { campaign: 'winter', points: 100, note: 'Thanks', gift: true, source: 'panel' });
    expect(wrapper.emitted('reload')).toHaveLength(1);
  });

  it('shows the field errors of a 422 answer', async () => {
    const request = vi.fn().mockRejectedValue(new ApiError('Check the points.', 'invalid', 422, { points: 'Use a multiple of 100.' }));
    const wrapper = setup(request);

    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(wrapper.text()).toContain('Use a multiple of 100.');
    expect(wrapper.emitted('reload')).toBeUndefined();
  });
});
