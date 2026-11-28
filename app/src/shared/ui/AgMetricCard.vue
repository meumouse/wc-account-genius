<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgSparkline from './AgSparkline.vue';
import AgTrendBadge from './AgTrendBadge.vue';
import type { IconRef } from '@/shared/icons/types';

/**
 * A number that matters (orders, total spent…): icon in a tinted box, label, value, an optional trend
 * badge with its comparison and a sparkline. With `to` or `href` the whole card is a link.
 */
const props = withDefaults(
  defineProps<{
    label: string;
    value: string | number;
    icon?: IconRef | string;
    /** Change in percent (AgTrendBadge); null or undefined hides it. */
    trend?: number | null;
    /** What the trend compares ("vs. previous 30 days"). */
    trendLabel?: string;
    hint?: string;
    sparkline?: number[];
    to?: string;
    href?: string;
  }>(),
  { icon: undefined, trend: null, trendLabel: '', hint: '', sparkline: () => [], to: undefined, href: undefined },
);

const tag = computed(() => (props.to ? RouterLink : props.href ? 'a' : 'div'));
const attrs = computed(() => (props.to ? { to: props.to } : props.href ? { href: props.href } : {}));

/** A flat line (no orders, the same total every month) says nothing: no sparkline then. */
const showSparkline = computed(() => props.sparkline.length > 1 && props.sparkline.some((value) => value !== props.sparkline[0]));
</script>

<template>
  <component
    :is="tag"
    v-bind="attrs"
    :class="[
      'ag:flex ag:min-w-0 ag:flex-col ag:gap-5 ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-card-bg) ag:p-5 ag:shadow-(--ag-card-shadow) ag:@xs:p-6',
      to || href ? 'ag:transition-colors ag:hover:border-(--ag-metric-hover-border) ag:focus-visible:outline-2 ag:focus-visible:outline-primary' : '',
    ]"
    data-ag-component="metric-card"
  >
    <div class="ag:flex ag:items-start ag:justify-between ag:gap-3">
      <span v-if="icon" class="ag:flex ag:size-12 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-(--ag-metric-icon-radius) ag:bg-(--ag-metric-icon-bg) ag:text-(--ag-metric-icon-color)">
        <AgIcon :icon="icon" :size="24" />
      </span>
      <AgSparkline v-if="showSparkline" :values="sparkline" :width="88" :height="30" />
    </div>
    <div class="ag:flex ag:flex-wrap ag:items-end ag:justify-between ag:gap-2">
      <div class="ag:min-w-0">
        <p class="ag:text-sm ag:text-muted">{{ label }}</p>
        <p class="ag:mt-2 ag:truncate ag:text-[1.75rem] ag:font-bold ag:leading-tight ag:text-text">{{ value }}</p>
      </div>
      <AgTrendBadge v-if="trend !== null && trend !== undefined" :value="trend" />
    </div>
    <p v-if="hint || (trendLabel && trend !== null && trend !== undefined)" class="ag:-mt-2 ag:text-xs ag:text-muted">{{ hint || trendLabel }}</p>
  </component>
</template>
