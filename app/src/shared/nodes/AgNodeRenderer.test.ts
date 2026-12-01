// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, nextTick } from 'vue';
import { createMemoryHistory, createRouter } from 'vue-router';
import AgNodeRenderer from './AgNodeRenderer.vue';
import { nodeContextKey, type NodeContext } from './context';
import { registerNodeComponent } from './custom';
import { nodeRegistry, primitiveNodes } from './registry';
import type { UiNode } from './types';
import { useToasts } from '@/shared/composables/useToasts';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgMetricCard from '@/shared/ui/AgMetricCard.vue';

/** Components of the PHP catalog (admin/src/Ui/Catalog.php): every one must render. */
const CATALOG = ['stack', 'grid', 'card', 'section', 'heading', 'text', 'notice', 'badge', 'button', 'link', 'icon', 'description_list', 'list', 'metric', 'stat_tile', 'progress', 'timeline', 'copy_field', 'empty_state', 'divider', 'image', 'html', 'form'];

function setup(nodes: UiNode[], context: Partial<NodeContext> = {}) {
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:path(.*)*', component: { render: () => null } }] });
  const provided: NodeContext = { request: vi.fn().mockResolvedValue({}), endpointPath: (endpoint, value = '') => `/${[endpoint, value].filter(Boolean).join('/')}/`, ...context };
  const wrapper = mount(AgNodeRenderer, { props: { nodes }, global: { plugins: [router], provide: { [nodeContextKey as symbol]: provided } }, attachTo: document.body });

  return { wrapper, context: provided };
}

/**
 * Markup without the node markers and the placeholders of the (closed) confirm and modal dialogs a
 * node may carry, to compare with components written by hand.
 */
const clean = (html: string) => html.replace(/ data-ag-node="[^"]*"/g, '').replace(/<!--v-if-->/g, '');

describe('AgNodeRenderer', () => {
  beforeEach(() => {
    const portal = document.createElement('div');

    portal.setAttribute('data-ag-portal', '');
    document.body.appendChild(portal);
  });

  afterEach(() => {
    document.body.innerHTML = '';
    const toasts = useToasts();

    [...toasts.toasts].forEach((toast) => toasts.dismiss(toast.id));
    vi.unstubAllGlobals();
  });

  it('maps every component of the PHP catalog', () => {
    expect([...Object.keys(nodeRegistry), ...primitiveNodes].sort()).toEqual([...CATALOG].sort());
  });

  it('renders a card exactly like the components written by hand', async () => {
    const { wrapper } = setup([
      {
        component: 'card',
        props: { title: 'Points' },
        children: [
          { component: 'metric', props: { label: 'Balance', value: 1250, trend_label: 'vs. last month', trend: 4 } },
          { component: 'button', props: { label: 'Redeem', variant: 'outline', icon_end: 'arrow-right' } },
        ],
      },
    ]);

    const byHand = mount(
      defineComponent({
        render: () =>
          h(AgCard, { title: 'Points' }, () => [
            h(AgMetricCard, { label: 'Balance', value: 1250, trendLabel: 'vs. last month', trend: 4 }),
            h(AgButton, { variant: 'outline', iconEnd: 'arrow-right' }, () => 'Redeem'),
          ]),
      }),
    );

    await nextTick();

    expect(clean(wrapper.get('[data-ag-component="nodes"]').element.innerHTML)).toBe(clean(byHand.html({ raw: true })));
  });

  it('asks before a request, sends it, confirms and lets the host reload', async () => {
    const request = vi.fn().mockResolvedValue({ message: 'Points redeemed.' });
    const { wrapper } = setup(
      [
        {
          component: 'button',
          props: { label: 'Redeem' },
          action: { type: 'request', method: 'POST', url: 'https://shop.test/wp-json/my/v1/redeem', body: { points: 1000 }, confirm: { title: 'Redeem 1,000 points?', danger: true }, then: 'reload' },
        },
      ],
      { request },
    );

    await wrapper.get('[data-ag-node="button"]').trigger('click');
    await flushPromises();

    expect(request).not.toHaveBeenCalled();
    expect(document.querySelector('[role="dialog"]')?.textContent).toContain('Redeem 1,000 points?');

    const confirm = [...document.querySelectorAll<HTMLButtonElement>('[role="dialog"] button')].find((button) => button.textContent?.trim() === 'Confirm');

    confirm?.click();
    await flushPromises();

    expect(request).toHaveBeenCalledWith('POST', 'https://shop.test/wp-json/my/v1/redeem', { points: 1000 });
    expect(useToasts().toasts.map((toast) => toast.message)).toContain('Points redeemed.');
    expect(wrapper.emitted('reload')).toHaveLength(1);
    expect(document.querySelector('[role="dialog"]')).toBeNull();
  });

  it('replaces its nodes with the ones a route answers', async () => {
    const request = vi.fn().mockResolvedValue({ nodes: [{ component: 'text', props: { text: 'Done' } }] });
    const { wrapper } = setup([{ component: 'button', props: { label: 'Go' }, action: { type: 'request', method: 'POST', url: '/wp-json/x/v1/y', then: 'replace' } }], { request });

    await wrapper.get('[data-ag-node="button"]').trigger('click');
    await flushPromises();

    expect(wrapper.find('[data-ag-node="button"]').exists()).toBe(false);
    expect(wrapper.get('[data-ag-node="text"]').text()).toBe('Done');
  });

  it('shows the error of a failed request', async () => {
    const request = vi.fn().mockRejectedValue(new Error('Not enough points.'));
    const { wrapper } = setup([{ component: 'button', props: { label: 'Go' }, action: { type: 'request', method: 'POST', url: '/wp-json/x/v1/y' } }], { request });

    await wrapper.get('[data-ag-node="button"]').trigger('click');
    await flushPromises();

    expect(useToasts().toasts.map((toast) => toast.message)).toContain('Not enough points.');
  });

  it('turns link and navigate actions into links', () => {
    const { wrapper } = setup([
      { component: 'button', props: { label: 'Store' }, action: { type: 'link', url: 'https://shop.test/', new_tab: true } },
      { component: 'link', props: { label: 'Order' }, action: { type: 'navigate', endpoint: 'view-order', value: '42' } },
      { component: 'list', props: { items: [{ id: 'a', title: 'First', link: { label: 'Open', endpoint: 'orders' } }] } },
    ]);
    const links = wrapper.findAll('a');

    expect(links[0].attributes()).toMatchObject({ href: 'https://shop.test/', target: '_blank' });
    expect(links[1].attributes('href')).toBe('/view-order/42/');
    expect(links[2].attributes('href')).toBe('/orders/');
    expect(links[2].text()).toBe('Open');
  });

  it('opens a dialog with more nodes', async () => {
    const { wrapper } = setup([{ component: 'button', props: { label: 'Details' }, action: { type: 'modal', title: 'Details', nodes: [{ component: 'text', props: { text: 'Inside the dialog' } }] } }]);

    await wrapper.get('[data-ag-node="button"]').trigger('click');
    await flushPromises();

    expect(document.querySelector('[role="dialog"]')?.textContent).toContain('Inside the dialog');
  });

  it('copies a value', async () => {
    const writeText = vi.fn().mockResolvedValue(undefined);

    vi.stubGlobal('navigator', { ...navigator, clipboard: { writeText } });

    const { wrapper } = setup([{ component: 'button', props: { label: 'Copy code' }, action: { type: 'copy', value: 'SAVE10', message: 'Code copied.' } }]);

    await wrapper.get('[data-ag-node="button"]').trigger('click');
    await flushPromises();

    expect(writeText).toHaveBeenCalledWith('SAVE10');
    expect(useToasts().toasts.map((toast) => toast.message)).toContain('Code copied.');
  });

  it('renders text as text, html inside .ag-raw and skips unknown components', () => {
    const { wrapper } = setup([
      { component: 'text', props: { text: '<b>bold</b>' } },
      { component: 'html', props: { html: '<strong>kept</strong>' } },
      { component: 'nope', props: { text: 'hidden' } },
    ]);

    expect(wrapper.get('[data-ag-node="text"]').text()).toBe('<b>bold</b>');
    expect(wrapper.get('.ag-raw').html()).toContain('<strong>kept</strong>');
    expect(wrapper.text()).not.toContain('hidden');
  });

  it('renders slot nodes and layout', () => {
    const { wrapper } = setup([
      {
        component: 'grid',
        props: { columns: 3, gap: 'lg' },
        children: [{ component: 'card', props: { title: 'A', actions: [{ component: 'badge', props: { text: 'New', tone: 'success' } }] }, children: [{ component: 'heading', props: { text: 'Inside', level: 4 } }] }],
      },
    ]);

    expect(wrapper.get('[data-ag-node="grid"]').classes()).toEqual(expect.arrayContaining(['ag:grid', 'ag:@4xl:grid-cols-3', 'ag:gap-6']));
    expect(wrapper.get('[data-ag-node="card"]').text()).toContain('New');
    expect(wrapper.get('h4').text()).toBe('Inside');
  });

  it('uses components add-ons register', () => {
    registerNodeComponent('my-plugin/points', defineComponent({ props: { balance: Number }, setup: (props) => () => h('output', `${props.balance} points`) }));

    const { wrapper } = setup([{ component: 'my-plugin/points', props: { balance: 30 } }]);

    expect(wrapper.get('output').text()).toBe('30 points');
  });
});
