<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { compactNumber, labelStep, niceMax, ticks, useElementWidth, type ChartPoint } from '@/shared/charts/scale';

/**
 * Bar chart (spending per month…) drawn in SVG at the width it gets. Bars and grid read the chart
 * tokens; the values are announced through a visually hidden table and shown in a tooltip on hover or
 * keyboard focus.
 */
const props = withDefaults(
  defineProps<{
    data: ChartPoint[];
    /** Accessible name of the chart. */
    label: string;
    height?: number;
    /** Bar color (CSS color or variable). */
    color?: string;
  }>(),
  { height: 220, color: 'var(--ag-chart-1)' },
);

const id = `ag-chart-${useId()}`;
const root = ref<HTMLElement | null>(null);
const width = useElementWidth(root);
const active = ref<number | null>(null);

const AXIS = 40;
const BOTTOM = 26;
const TOP = 8;

const max = computed(() => niceMax(Math.max(0, ...props.data.map((point) => point.value))));
const axis = computed(() => ticks(max.value, 4));
const plotWidth = computed(() => Math.max(0, width.value - AXIS));
const plotHeight = computed(() => props.height - BOTTOM - TOP);
const slot = computed(() => (props.data.length ? plotWidth.value / props.data.length : 0));
const barWidth = computed(() => Math.max(4, Math.min(36, slot.value * 0.56)));
const step = computed(() => labelStep(props.data.length, plotWidth.value));

const y = (value: number) => TOP + plotHeight.value - (value / max.value) * plotHeight.value;

const bars = computed(() =>
  props.data.map((point, index) => {
    const top = y(point.value);

    return {
      ...point,
      index,
      x: AXIS + slot.value * index + (slot.value - barWidth.value) / 2,
      center: AXIS + slot.value * index + slot.value / 2,
      y: top,
      height: Math.max(point.value > 0 ? 2 : 0, TOP + plotHeight.value - top),
    };
  }),
);

const tooltip = computed(() => (active.value === null ? null : bars.value[active.value] ?? null));
</script>

<template>
  <div ref="root" class="ag:relative ag:w-full" data-ag-component="chart">
    <svg v-if="width > 0" :width="width" :height="height" role="img" :aria-labelledby="`${id}-title`" class="ag:block ag:overflow-visible">
      <title :id="`${id}-title`">{{ label }}</title>
      <g v-for="tick in axis" :key="tick">
        <line :x1="AXIS" :x2="width" :y1="y(tick)" :y2="y(tick)" stroke="var(--ag-chart-grid)" stroke-dasharray="3 4" />
        <text :x="AXIS - 8" :y="y(tick)" text-anchor="end" dominant-baseline="middle" class="ag:fill-(--ag-chart-axis) ag:text-[11px]">{{ compactNumber(tick) }}</text>
      </g>
      <g v-for="bar in bars" :key="bar.label">
        <rect
          :x="bar.x"
          :y="bar.y"
          :width="barWidth"
          :height="bar.height"
          rx="4"
          :fill="color"
          :opacity="active === null || active === bar.index ? 1 : 0.45"
          class="ag:transition-opacity ag:duration-(--ag-duration) ag:focus:outline-none"
          tabindex="0"
          :aria-label="`${bar.label}: ${bar.formatted ?? bar.value}`"
          @mouseenter="active = bar.index"
          @mouseleave="active = null"
          @focus="active = bar.index"
          @blur="active = null"
        />
        <text v-if="bar.index % step === 0" :x="bar.center" :y="height - 6" text-anchor="middle" class="ag:fill-(--ag-chart-axis) ag:text-[11px]">{{ bar.label }}</text>
      </g>
    </svg>
    <div
      v-if="tooltip"
      class="ag:pointer-events-none ag:absolute ag:z-10 ag:-translate-x-1/2 ag:-translate-y-full ag:whitespace-nowrap ag:rounded-control ag:bg-(--ag-chart-tooltip-bg) ag:px-2.5 ag:py-1.5 ag:text-xs ag:text-(--ag-chart-tooltip-text) ag:shadow-lg"
      :style="{ left: `${tooltip.center}px`, top: `${tooltip.y - 6}px` }"
      aria-hidden="true"
    >
      <span class="ag:block ag:text-[11px] ag:opacity-75">{{ tooltip.label }}</span>
      <strong class="ag:font-semibold">{{ tooltip.formatted ?? tooltip.value }}</strong>
    </div>
    <table class="ag:sr-only">
      <caption>{{ label }}</caption>
      <tbody>
        <tr v-for="point in data" :key="point.label"><th scope="row">{{ point.label }}</th><td>{{ point.formatted ?? point.value }}</td></tr>
      </tbody>
    </table>
  </div>
</template>
