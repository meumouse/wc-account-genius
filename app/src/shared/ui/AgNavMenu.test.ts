// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import { describe, expect, it } from 'vitest';
import AgNavMenu, { type NavMenuItem } from './AgNavMenu.vue';

const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:path(.*)*', component: { template: '<div />' } }] });

const items: NavMenuItem[] = [
  { id: 'dashboard', label: 'Dashboard', to: '/', group: 'Overview' },
  {
    id: 'orders',
    label: 'Orders',
    to: '/orders/',
    group: 'Shopping',
    count: 14,
    children: [{ id: 'tracking', label: 'Tracking', href: 'https://example.test/track', badge: 'New' }],
  },
  { id: 'downloads', label: 'Downloads', to: '/downloads/', group: 'Shopping', count: 0 },
];

function render(props: Partial<InstanceType<typeof AgNavMenu>['$props']> = {}) {
  return mount(AgNavMenu, { props: { items, label: 'Account', ...props }, global: { plugins: [router] } });
}

describe('AgNavMenu', () => {
  it('lists the items under their group titles', () => {
    const wrapper = render();
    const titles = wrapper.findAll('[data-ag-component="nav-group"]').map((title) => title.text());

    expect(titles).toEqual(['Overview', 'Shopping']);
    expect(wrapper.findAll('[role="group"]')).toHaveLength(2);
  });

  it('shows counters above zero only', () => {
    const wrapper = render();
    const links = wrapper.findAll('[data-ag-component="nav-item"]');

    expect(links.find((link) => link.text().startsWith('Orders'))?.text()).toContain('14');
    expect(links.find((link) => link.text().startsWith('Downloads'))?.text()).toBe('Downloads');
  });

  it('opens a submenu with its toggle and keeps it closed otherwise', async () => {
    const wrapper = render();
    const toggle = wrapper.get('button[aria-expanded]');

    expect(toggle.attributes('aria-expanded')).toBe('false');
    // v-show: the submenu is in the DOM, hidden.
    expect(wrapper.get('[id$="-sub-orders"]').attributes('style')).toContain('display: none');

    await toggle.trigger('click');

    expect(toggle.attributes('aria-expanded')).toBe('true');
    expect(wrapper.get('[id$="-sub-orders"]').attributes('style') ?? '').not.toContain('display: none');
    expect(wrapper.text()).toContain('New');
  });

  it('opens the submenu that holds the current page and marks its parent', () => {
    const wrapper = render({ activeId: 'tracking' });

    expect(wrapper.get('button[aria-expanded]').attributes('aria-expanded')).toBe('true');
    expect(wrapper.get('a[aria-current="page"]').text()).toContain('Tracking');
  });

  it('lists children after their parent in horizontal menus, without group titles', () => {
    const wrapper = render({ orientation: 'horizontal' });
    const labels = wrapper.findAll('[data-ag-component="nav-item"]').map((link) => link.text().replace(/\d+|New/g, '').trim());

    expect(labels).toEqual(['Dashboard', 'Orders', 'Tracking', 'Downloads']);
    expect(wrapper.find('[data-ag-component="nav-group"]').exists()).toBe(false);
  });

  it('keeps the labels for assistive technology in the icon rail', () => {
    const wrapper = render({ variant: 'icons' });

    expect(wrapper.findAll('.ag\\:sr-only').map((label) => label.text())).toContain('Orders');
    expect(wrapper.find('button[aria-expanded]').exists()).toBe(false);
  });
});
