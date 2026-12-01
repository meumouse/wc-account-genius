<script setup lang="ts">
import { computed } from 'vue';

/** Tiny decorative trend line (metric cards). Hidden from assistive technology: the value is in the card. */
const props = withDefaults(defineProps<{ values: number[]; color?: string; width?: number; height?: number }>(), {
  color: 'var(--ag-chart-1)',
  width: 96,
  height: 32,
});

const path = computed(() => {
  const values = props.values.length > 1 ? props.values : [0, ...props.values, 0];
  const max = Math.max(...values, 0);
  const min = Math.min(...values, 0);
  const range = max - min || 1;

  return values
    .map((value, index) => {
      const x = (index / (values.length - 1)) * props.width;
      const y = props.height - 2 - ((value - min) / range) * (props.height - 4);

      return `${index === 0 ? 'M' : 'L'}${x.toFixed(1)},${y.toFixed(1)}`;
    })
    .join(' ');
});
</script>

<template>
  <svg :width="width" :height="height" :viewBox="`0 0 ${width} ${height}`" aria-hidden="true" class="ag:block ag:overflow-visible" data-ag-component="sparkline">
    <path :d="path" fill="none" :stroke="color" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
  </svg>
</template>
