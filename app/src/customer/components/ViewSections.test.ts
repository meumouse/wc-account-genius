// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { defineComponent, h } from 'vue';
import ViewSections from './ViewSections.vue';
import { registerSectionComponent } from '@/shared/nodes/custom';
import type { ViewManifest } from '@/shared/nodes/types';

/** A view with two areas and three native sections, drawn as `area:id` markers. */
function view(manifest: ViewManifest | null, data: unknown = null) {
  return mount(ViewSections, {
    props: { view: 'order', manifest, data },
    slots: {
      layout: ({ area }: { area: (name: string) => unknown }) => [
        h('main', { id: 'main' }, [h(area('main') as never)]),
        h('aside', { id: 'sidebar' }, [h(area('sidebar') as never)]),
      ],
      items: ({ props }: { props: Record<string, unknown> }) => h('p', { 'data-section': 'items' }, String(props.title ?? 'Items')),
      tracking: () => h('p', { 'data-section': 'tracking' }, 'Tracking'),
      note: () => h('p', { 'data-section': 'note' }, 'Note'),
    },
  });
}

const sections = (wrapper: ReturnType<typeof view>, area: string) => wrapper.findAll(`#${area} [data-section], #${area} [data-ag-node]`).map((element) => element.attributes('data-section') ?? element.attributes('data-ag-node'));

describe('ViewSections', () => {
  it('uses the default sections of the view without a manifest', () => {
    const wrapper = view(null);

    expect(sections(wrapper, 'main')).toEqual(['items']);
    expect(sections(wrapper, 'sidebar')).toEqual(['tracking', 'note']);
  });

  it('follows the manifest: order, areas, hidden sections and props', () => {
    const wrapper = view({
      sections: [
        { id: 'tracking', area: 'main' },
        { id: 'items', area: 'main', props: { title: 'Products' } },
      ],
    });

    expect(sections(wrapper, 'main')).toEqual(['tracking', 'items']);
    expect(sections(wrapper, 'sidebar')).toEqual([]);
    expect(wrapper.get('[data-section="items"]').text()).toBe('Products');
  });

  it('draws inserted nodes and wraps sections in nodes', () => {
    const wrapper = view({
      sections: [
        { id: 'notice', area: 'main', node: { component: 'text', props: { text: 'Ships tomorrow' } } },
        { id: 'items', area: 'main', wrap: { component: 'stack', props: { gap: 'lg' }, children: [{ component: 'heading', props: { text: 'Wrapped' } }] } },
      ],
    });

    expect(wrapper.get('#main [data-ag-node="text"]').text()).toBe('Ships tomorrow');

    const stack = wrapper.get('#main [data-ag-node="stack"]');

    expect(stack.find('h3').text()).toBe('Wrapped');
    expect(stack.find('[data-section="items"]').exists()).toBe(true);
  });

  it('draws sections with the components add-ons register', () => {
    registerSectionComponent('order', 'loyalty', defineComponent({ props: { data: Object, points: Number }, setup: (props) => () => h('output', `${props.points} points for #${(props.data as { number: string }).number}`) }));
    registerSectionComponent('order', 'note', defineComponent({ setup: () => () => h('output', 'Replaced note') }));

    const wrapper = view(
      {
        sections: [
          { id: 'loyalty', area: 'sidebar', component: true, props: { points: 30 } },
          { id: 'note', area: 'sidebar' },
          { id: 'missing', area: 'sidebar', component: true },
        ],
      },
      { number: '1042' },
    );

    expect(wrapper.findAll('#sidebar output').map((element) => element.text())).toEqual(['30 points for #1042', 'Replaced note']);
  });
});
