<script setup lang="ts">
withDefaults(
  defineProps<{
    width?: string;
    height?: string;
    /** Number of stacked lines. */
    lines?: number;
    rounded?: 'control' | 'card' | 'full';
  }>(),
  { width: '100%', height: '1rem', lines: 1, rounded: 'control' },
);
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-2" aria-hidden="true" data-ag-component="skeleton">
    <div
      v-for="line in lines"
      :key="line"
      :class="[
        'ag:animate-ag-pulse ag:bg-surface-muted',
        rounded === 'full' ? 'ag:rounded-full' : rounded === 'card' ? 'ag:rounded-card' : 'ag:rounded-control',
      ]"
      :style="{ width: lines > 1 && line === lines ? '60%' : width, height }"
    />
  </div>
</template>
