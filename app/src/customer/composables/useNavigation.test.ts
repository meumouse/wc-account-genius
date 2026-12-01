// @vitest-environment happy-dom
import { mount, flushPromises } from '@vue/test-utils';
import { createPinia } from 'pinia';
import { defineComponent, h } from 'vue';
import { createMemoryHistory, createRouter } from 'vue-router';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { NavItem } from '../types';

/** A navigation item as the boot payload sends it. */
function item(id: string, extra: Partial<NavItem> = {}): NavItem {
  return { id, label: id, icon: [], css_class: '', path: id === 'dashboard' ? '' : id, url: '', new_tab: false, renderer: 'vue', endpoint: id, group: '', parent: '', badge: '', count: '', highlight: false, ...extra };
}

const navigation: NavItem[] = [
  item('dashboard', { group: 'Overview' }),
  item('orders', { group: 'Shopping', count: 'orders' }),
  item('tracking', { group: 'Shopping', parent: 'orders', renderer: 'link', url: 'https://example.test/track', path: '' }),
  item('licenses', { group: 'Shopping', renderer: 'server', path: 'licenses', endpoint: 'licenses' }),
  item('orphan', { group: 'Account', parent: 'missing' }),
  item('customer-logout', { group: 'Account', path: 'customer-logout' }),
];

/** Mount a component that exposes useNavigation() with a boot payload; the modules read the payload on import. */
async function setup(counts: Record<string, number> = { orders: 7 }) {
  vi.resetModules();
  window.accountGeniusCustomer = {
    baseUrl: '/my-account/',
    restUrl: '/wp-json/account-genius/v1/',
    nonce: 'n',
    mode: 'canvas',
    boot: { user: { id: 1, display_name: 'Alex', first_name: 'Alex', last_name: '', email: 'a@example.test', avatar: '', has_avatar: false }, navigation, endpoints: {}, modules: {}, layout: {}, icons: {}, notices: [], store: { name: 'Store', logo: '' }, urls: { home: '/', shop: '/shop/', cart: '/cart/', account: '/my-account/' } },
  } as unknown as Window['accountGeniusCustomer'];

  const fetchMock = vi.fn().mockResolvedValue(new Response(JSON.stringify({ counts }), { status: 200, headers: { 'Content-Type': 'application/json' } }));

  vi.stubGlobal('fetch', fetchMock);

  const { useNavigation } = await import('./useNavigation');
  const router = createRouter({ history: createMemoryHistory('/my-account/'), routes: [{ path: '/:path(.*)*', component: { render: () => null }, meta: { nav: 'tracking' } }] });
  let state: ReturnType<typeof useNavigation> | null = null;

  await router.push('/');
  mount(defineComponent({ setup: () => ((state = useNavigation()), () => h('div')) }), { global: { plugins: [createPinia(), router] } });
  await flushPromises();

  return { state: state as unknown as ReturnType<typeof useNavigation>, fetchMock };
}

describe('useNavigation', () => {
  beforeEach(() => vi.unstubAllGlobals());
  afterEach(() => vi.unstubAllGlobals());

  it('nests children under their parent and keeps the group titles', async () => {
    const { state } = await setup();

    expect(state.tree.value.map((entry) => entry.id)).toEqual(['dashboard', 'orders', 'licenses', 'orphan', 'customer-logout']);
    expect(state.tree.value[1].children?.map((child) => child.id)).toEqual(['tracking']);
    expect(state.tree.value.map((entry) => entry.group)).toEqual(['Overview', 'Shopping', 'Shopping', 'Account', 'Account']);
  });

  it('lists children right after their parent in the flat list', async () => {
    const { state } = await setup();

    expect(state.items.value.map((entry) => entry.id)).toEqual(['dashboard', 'orders', 'tracking', 'licenses', 'orphan', 'customer-logout']);
  });

  it('links each renderer the right way', async () => {
    const { state } = await setup();
    const byId = Object.fromEntries(state.items.value.map((entry) => [entry.id, entry]));

    expect(byId.orders.to).toBe('/orders/');
    expect(byId.tracking.href).toBe('https://example.test/track');
    expect(byId.licenses.href).toBe('/my-account/licenses/');
  });

  it('loads the counters once and puts them on their items', async () => {
    const { state, fetchMock } = await setup({ orders: 7 });

    expect(fetchMock).toHaveBeenCalledTimes(1);
    expect(String(fetchMock.mock.calls[0][0])).toContain('customer/navigation/counts');
    expect(state.tree.value[1].count).toBe(7);
  });

  it('follows meta.nav for the active item', async () => {
    const { state } = await setup();

    expect(state.activeId.value).toBe('tracking');
    expect(state.active.value?.label).toBe('tracking');
  });
});
