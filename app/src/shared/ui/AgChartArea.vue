<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { compactNumber, labelStep, niceMax, ticks, useElementWidth, type ChartPoint } from '@/shared/charts/scale';

/**
 * Area (line) chart drawn in SVG at the width it gets: a smooth line over a soft fill, the hovered or
 * focused point marked with its value. Same tokens, tooltip and hidden data table as AgChartBar.
 */
const props = withDefaults(
  defineProps<{
    data: ChartPoint[];
    label: string;
    height?: number;
    color?: string;
  }>(),
  { height: 220, color: 'var(--ag-chart-1)' },
);

const id = `ag-area-${useId()}`;
const root = ref<HTMLElement | null>(null);
const width = useElementWidth(root);
const active = ref<number | null>(null);

const AXIS = 40;
const BOTTOM = 26;
const TOP = 10;
const PAD = 12;

const max = computed(() => niceMax(Math.max(0, ...props.data.map((point) => point.value))));
const axis = computed(() => ticks(max.value, 4));
const plotWidth = computed(() => Math.max(0, width.value - AXIS - PAD * 2));
const plotHeight = computed(() => props.height - BOTTOM - TOP);
const step = computed(() => labelStep(props.data.length, plotWidth.value));

const y = (value: number) => TOP + plotHeight.value - (value / max.value) * plotHeight.value;

const points = computed(() =>
  props.data.map((point, index) => ({
    ...point,
    index,
    x: AXIS + PAD + (props.data.length > 1 ? (plotWidth.value / (props.data.length - 1)) * index : plotWidth.value / 2),
    y: y(point.value),
  })),
);

/** Smooth path through the points (cubic curves with horizontal tangents). */
const line = computed(() =>
  points.value
    .map((point, index) => {
      if (index === 0) {
        return `M${point.x},${point.y}`;
      }

      const previous = points.value[index - 1];
      const middle = (previous.x + point.x) / 2;

      return `C${middle},${previous.y} ${middle},${point.y} ${point.x},${point.y}`;
    })
    .join(' '),
);

const area = computed(() => {
  if (points.value.length === 0) {
    return '';
  }

  const bottom = TOP + plotHeight.value;

  return `${line.value} L${points.value[points.value.length - 1].x},${bottom} L${points.value[0].x},${bottom} Z`;
});

const tooltip = computed(() => (active.value === null ? null : points.value[active.value] ?? null));
</script>

<template>
  <div ref="root" class="ag:relative ag:w-full" data-ag-component="chart">
    <svg v-if="width > 0" :width="width" :height="height" role="img" :aria-labelledby="`${id}-title`" class="ag:block ag:overflow-visible">
      <title :id="`${id}-title`">{{ label }}</title>
      <defs>
        <linearGradient :id="`${id}-fill`" x1="0" x2="0" y1="0" y2="1">
          <stop offset="0%" :stop-color="color" stop-opacity="0.28" />
          <stop offset="100%" :stop-color="color" stop-opacity="0" />
        </linearGradient>
      </defs>
      <g v-for="tick in axis" :key="tick">
        <line :x1="AXIS" :x2="width" :y1="y(tick)" :y2="y(tick)" stroke="var(--ag-chart-grid)" stroke-dasharray="3 4" />
        <text :x="AXIS - 8" :y="y(tick)" text-anchor="end" dominant-baseline="middle" class="ag:fill-(--ag-chart-axis) ag:text-[11px]">{{ compactNumber(tick) }}</text>
      </g>
      <path :d="area" :fill="`url(#${id}-fill)`" />
      <path :d="line" fill="none" :stroke="color" stroke-width="2.5" stroke-linecap="round" />
      <g v-for="point in points" :key="point.label">
        <line v-if="active === point.index" :x1="point.x" :x2="point.x" :y1="TOP" :y2="TOP + plotHeight" stroke="var(--ag-chart-grid)" />
        <circle
          :cx="point.x"
          :cy="point.y"
          :r="active === point.index ? 5 : 3"
          :fill="active === point.index ? color : 'var(--ag-card-bg)'"
          :stroke="color"
          stroke-width="2"
          tabindex="0"
          class="ag:focus:outline-none"
          :aria-label="`${point.label}: ${point.formatted ?? point.value}`"
          @focus="active = point.index"
          @blur="active = null"
        />
        <rect :x="point.x - (plotWidth / Math.max(1, data.length - 1)) / 2" :y="TOP" :width="plotWidth / Math.max(1, data.length - 1)" :height="plotHeight" fill="transparent" @mouseenter="active = point.index" @mouseleave="active = null" />
        <text v-if="point.index % step === 0" :x="point.x" :y="height - 6" text-anchor="middle" class="ag:fill-(--ag-chart-axis) ag:text-[11px]">{{ point.label }}</text>
      </g>
    </svg>
    <div
      v-if="tooltip"
      class="ag:pointer-events-none ag:absolute ag:z-10 ag:-translate-x-1/2 ag:-translate-y-full ag:whitespace-nowrap ag:rounded-control ag:bg-(--ag-chart-tooltip-bg) ag:px-2.5 ag:py-1.5 ag:text-xs ag:text-(--ag-chart-tooltip-text) ag:shadow-lg"
      :style="{ left: `${tooltip.x}px`, top: `${tooltip.y - 10}px` }"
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
