<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { CHART_COLORS } from '@/shared/charts/scale';

export interface DonutSegment {
  label: string;
  value: number;
  /** CSS color (default: the chart palette in order). */
  color?: string;
}

/**
 * Donut chart with its legend (orders by status…). The center shows the total, or the hovered
 * segment. Segments are circles with a dash array, so the chart scales with its box.
 */
const props = withDefaults(
  defineProps<{
    segments: DonutSegment[];
    /** Accessible name of the chart. */
    label: string;
    /** Text under the total. */
    totalLabel?: string;
    size?: number;
  }>(),
  { totalLabel: '', size: 168 },
);

const id = `ag-donut-${useId()}`;
const active = ref<number | null>(null);

const RADIUS = 15.915; // circumference 100: dash lengths are percentages.
const total = computed(() => props.segments.reduce((sum, segment) => sum + Math.max(0, segment.value), 0));

const arcs = computed(() => {
  let offset = 0;

  return props.segments.map((segment, index) => {
    const share = total.value > 0 ? (Math.max(0, segment.value) / total.value) * 100 : 0;
    const arc = { ...segment, index, share, color: segment.color ?? CHART_COLORS[index % CHART_COLORS.length], offset };

    offset += share;

    return arc;
  });
});

const center = computed(() => (active.value === null ? null : arcs.value[active.value]));
</script>

<template>
  <!-- Its own container: the legend goes beside the ring only when the card itself is wide enough. -->
  <div class="ag:@container" data-ag-component="chart">
  <div class="ag:flex ag:flex-col ag:items-center ag:gap-5 ag:@md:flex-row">
    <div class="ag:relative ag:shrink-0" :style="{ width: `${size}px`, height: `${size}px` }">
      <svg viewBox="0 0 42 42" class="ag:size-full ag:-rotate-90" role="img" :aria-labelledby="`${id}-title`">
        <title :id="`${id}-title`">{{ label }}</title>
        <circle cx="21" cy="21" :r="RADIUS" fill="none" stroke="var(--ag-chart-grid)" stroke-width="5" />
        <circle
          v-for="arc in arcs"
          :key="arc.label"
          cx="21"
          cy="21"
          :r="RADIUS"
          fill="none"
          :stroke="arc.color"
          :stroke-width="active === arc.index ? 6.5 : 5"
          :stroke-dasharray="`${Math.max(0, arc.share - (arcs.length > 1 ? 0.6 : 0))} ${100 - Math.max(0, arc.share - (arcs.length > 1 ? 0.6 : 0))}`"
          :stroke-dashoffset="-arc.offset"
          class="ag:transition-[stroke-width] ag:duration-(--ag-duration)"
          @mouseenter="active = arc.index"
          @mouseleave="active = null"
        />
      </svg>
      <div class="ag:pointer-events-none ag:absolute ag:inset-0 ag:flex ag:flex-col ag:items-center ag:justify-center ag:text-center">
        <span class="ag:text-2xl ag:font-semibold ag:leading-none ag:text-text">{{ center ? center.value : total }}</span>
        <span class="ag:mt-1 ag:max-w-[70%] ag:truncate ag:text-xs ag:text-muted">{{ center ? center.label : totalLabel }}</span>
      </div>
    </div>
    <ul class="ag:flex ag:w-full ag:min-w-0 ag:flex-col ag:gap-2">
      <li
        v-for="arc in arcs"
        :key="arc.label"
        class="ag:flex ag:items-center ag:gap-2 ag:rounded-control ag:px-2 ag:py-1 ag:text-sm ag:transition-colors"
        :class="active === arc.index ? 'ag:bg-surface-muted' : ''"
        @mouseenter="active = arc.index"
        @mouseleave="active = null"
      >
        <span class="ag:size-2.5 ag:shrink-0 ag:rounded-full" :style="{ background: arc.color }" aria-hidden="true" />
        <span class="ag:min-w-0 ag:flex-1 ag:truncate ag:text-text">{{ arc.label }}</span>
        <span class="ag:tabular-nums ag:text-muted">{{ arc.value }}</span>
        <span class="ag:w-12 ag:text-right ag:tabular-nums ag:text-xs ag:text-muted">{{ Math.round(arc.share) }}%</span>
      </li>
    </ul>
  </div>
  </div>
</template>
