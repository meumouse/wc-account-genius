// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import { createMemoryHistory, createRouter } from 'vue-router';
import { afterEach, describe, expect, it } from 'vitest';
import AgCommandPalette, { type CommandGroup } from './AgCommandPalette.vue';

const groups: CommandGroup[] = [
  { label: 'Pages', items: [{ id: 'orders', label: 'Orders', to: '/orders/' }, { id: 'downloads', label: 'Downloads', to: '/downloads/' }] },
  { label: 'Orders', items: [{ id: 'order-1', label: 'Order #1042', description: 'Completed', to: '/view-order/1042/' }] },
];

async function open() {
  const portal = document.createElement('div');

  portal.setAttribute('data-ag-portal', '');
  document.body.appendChild(portal);

  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:path(.*)*', component: { render: () => null } }] });
  const wrapper = mount(AgCommandPalette, { props: { open: true, query: 'or', groups }, global: { plugins: [router] }, attachTo: document.body });

  await flushPromises();
  await nextTick();

  return { wrapper, router };
}

describe('AgCommandPalette', () => {
  afterEach(() => {
    document.body.innerHTML = '';
  });

  it('lists the results by group with the first one active', async () => {
    await open();

    expect([...document.querySelectorAll('[role="option"]')].map((option) => option.textContent?.trim())).toEqual(['Orders', 'Downloads', 'Order #1042Completed']);
    expect(document.querySelector('[role="option"][aria-selected="true"]')?.textContent).toContain('Orders');
  });

  it('moves with the arrow keys and opens the active result with Enter', async () => {
    const { wrapper, router } = await open();
    const input = document.querySelector('input[role="combobox"]') as HTMLInputElement;

    input.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
    input.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
    await nextTick();

    expect(input.getAttribute('aria-activedescendant')).toMatch(/-option-2$/);

    input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
    await flushPromises();

    expect(router.currentRoute.value.path).toBe('/view-order/1042/');
    expect(wrapper.emitted('update:open')?.slice(-1)[0]).toEqual([false]);
  });

  it('closes with Escape', async () => {
    const { wrapper } = await open();

    document.querySelector('input[role="combobox"]')?.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));

    expect(wrapper.emitted('update:open')?.slice(-1)[0]).toEqual([false]);
  });
});
