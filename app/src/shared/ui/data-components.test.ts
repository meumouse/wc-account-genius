// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import AgChartBar from './AgChartBar.vue';
import AgChartDonut from './AgChartDonut.vue';
import AgCopyField from './AgCopyField.vue';
import AgLoadMore from './AgLoadMore.vue';
import AgOrderTracker from './AgOrderTracker.vue';
import AgProgress from './AgProgress.vue';
import AgSegmented from './AgSegmented.vue';
import AgTrendBadge from './AgTrendBadge.vue';

describe('AgTrendBadge', () => {
  it('shows a rise in green and a fall in red', () => {
    const up = mount(AgTrendBadge, { props: { value: 12.5 } });
    const down = mount(AgTrendBadge, { props: { value: -3 } });

    expect(up.text()).toContain('12.5%');
    expect(up.classes().join(' ')).toContain('trend-up');
    expect(down.classes().join(' ')).toContain('trend-down');
  });

  it('swaps the colors when less is better', () => {
    expect(mount(AgTrendBadge, { props: { value: 10, inverse: true } }).classes().join(' ')).toContain('trend-down');
  });

  it('renders nothing without a value', () => {
    expect(mount(AgTrendBadge, { props: { value: null } }).html()).toBe('<!--v-if-->');
  });
});

describe('AgSegmented', () => {
  it('moves the choice with the arrow keys and keeps one segment in the tab order', async () => {
    const wrapper = mount(AgSegmented, {
      props: { modelValue: 'bar', label: 'Chart', options: [{ value: 'bar', label: 'Bars' }, { value: 'area', label: 'Line' }], 'onUpdate:modelValue': (value: string) => wrapper.setProps({ modelValue: value }) },
    });
    const radios = wrapper.findAll('[role="radio"]');

    expect(radios.map((radio) => radio.attributes('tabindex'))).toEqual(['0', '-1']);

    await radios[0].trigger('keydown', { key: 'ArrowRight' });

    expect(wrapper.props('modelValue')).toBe('area');
    expect(wrapper.findAll('[role="radio"]')[1].attributes('aria-checked')).toBe('true');
  });
});

describe('AgProgress', () => {
  it('clamps the value and exposes it to assistive technology', () => {
    const bar = mount(AgProgress, { props: { value: 140, label: 'Done' } });
    const ring = mount(AgProgress, { props: { value: 42.4, label: 'Profile', variant: 'ring' } });

    expect(bar.attributes('aria-valuenow')).toBe('100');
    expect(ring.text()).toBe('42%');
  });
});

describe('AgOrderTracker', () => {
  const steps = [
    { key: 'placed', label: 'Placed', date: null, done: true },
    { key: 'paid', label: 'Paid', date: null, done: true },
    { key: 'processing', label: 'Preparing', date: null, done: false },
    { key: 'completed', label: 'Completed', date: null, done: false },
  ];

  it('marks the first step not done as the current one', () => {
    const wrapper = mount(AgOrderTracker, { props: { tracker: { state: 'active', steps } } });

    expect(wrapper.get('[aria-current="step"]').text()).toContain('Preparing');
  });

  it('shows the final state of an order that stopped, with no current step', () => {
    const wrapper = mount(AgOrderTracker, { props: { tracker: { state: 'cancelled', steps }, stateLabel: 'This order is cancelled.' } });

    expect(wrapper.find('[aria-current="step"]').exists()).toBe(false);
    expect(wrapper.get('[role="status"]').text()).toBe('This order is cancelled.');
  });
});

describe('AgLoadMore', () => {
  it('counts what shows and hides once everything is shown', async () => {
    const wrapper = mount(AgLoadMore, { props: { shown: 10, total: 25 } });

    expect(wrapper.text()).toContain('Showing 10 of 25');

    await wrapper.get('button').trigger('click');
    expect(wrapper.emitted('more')).toHaveLength(1);

    await wrapper.setProps({ shown: 25 });
    expect(wrapper.html()).toBe('<!--v-if-->');
  });
});

describe('AgCopyField', () => {
  it('copies the value and confirms', async () => {
    const writeText = vi.fn().mockResolvedValue(undefined);

    Object.defineProperty(navigator, 'clipboard', { value: { writeText }, configurable: true });

    const wrapper = mount(AgCopyField, { props: { value: 'AB123BR' } });

    await wrapper.get('button').trigger('click');
    await nextTick();

    expect(writeText).toHaveBeenCalledWith('AB123BR');
    expect(wrapper.get('[aria-live="polite"]').text()).toBe('Copied');
  });
});

describe('charts', () => {
  let observed: ResizeObserverCallback | null = null;

  beforeEach(() => {
    // happy-dom does not lay out: report a width as a browser would.
    vi.stubGlobal(
      'ResizeObserver',
      class {
        constructor(callback: ResizeObserverCallback) {
          observed = callback;
        }

        observe(): void {
          observed?.([{ contentRect: { width: 600 } } as ResizeObserverEntry], this as unknown as ResizeObserver);
        }

        disconnect(): void {}
      },
    );
  });

  afterEach(() => vi.unstubAllGlobals());

  it('draws one bar per value and lists the values for screen readers', async () => {
    const data = [
      { label: 'Jan', value: 10, formatted: '$10' },
      { label: 'Feb', value: 0, formatted: '$0' },
      { label: 'Mar', value: 40, formatted: '$40' },
    ];
    const wrapper = mount(AgChartBar, { props: { data, label: 'Spending' } });

    await nextTick();

    expect(wrapper.findAll('rect')).toHaveLength(3);
    expect(wrapper.findAll('tbody tr').map((row) => row.text())).toEqual(['Jan$10', 'Feb$0', 'Mar$40']);
    expect(wrapper.get('title').text()).toBe('Spending');
  });

  it('shows the hovered value in a tooltip', async () => {
    const wrapper = mount(AgChartBar, { props: { data: [{ label: 'Jan', value: 10, formatted: '$10' }], label: 'Spending' } });

    await nextTick();
    await wrapper.get('rect').trigger('mouseenter');

    expect(wrapper.get('[aria-hidden="true"]').text()).toContain('$10');
  });

  it('splits a donut by share and totals it', () => {
    const wrapper = mount(AgChartDonut, { props: { label: 'Statuses', totalLabel: 'orders', segments: [{ label: 'Done', value: 3 }, { label: 'Open', value: 1 }] } });

    expect(wrapper.text()).toContain('4');
    expect(wrapper.text()).toContain('75%');
    expect(wrapper.text()).toContain('25%');
  });
});
