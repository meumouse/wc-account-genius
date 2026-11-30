<script setup lang="ts">
import { computed } from 'vue';

/**
 * Progress: a bar or a ring (downloads left, profile completion, days to a renewal). The value is a
 * percentage; `label` names it for assistive technology and the ring shows `display` in its center.
 */
const props = withDefaults(
  defineProps<{
    value: number;
    label: string;
    variant?: 'bar' | 'ring';
    tone?: 'primary' | 'success' | 'warning' | 'danger';
    /** Ring size in pixels. */
    size?: number;
    /** Text in the center of the ring (default: the percentage). */
    display?: string;
  }>(),
  { variant: 'bar', tone: 'primary', size: 96, display: undefined },
);

const percent = computed(() => Math.min(100, Math.max(0, Number.isFinite(props.value) ? props.value : 0)));
const color = computed(() => ({ primary: 'var(--ag-color-primary)', success: 'var(--ag-color-success)', warning: 'var(--ag-color-warning)', danger: 'var(--ag-color-danger)' })[props.tone]);
</script>

<template>
  <div
    v-if="variant === 'bar'"
    role="progressbar"
    :aria-label="label"
    :aria-valuenow="Math.round(percent)"
    aria-valuemin="0"
    aria-valuemax="100"
    class="ag:h-2 ag:w-full ag:overflow-hidden ag:rounded-full ag:bg-(--ag-progress-track)"
    data-ag-component="progress"
  >
    <div class="ag:h-full ag:rounded-full ag:transition-[width] ag:duration-500" :style="{ width: `${percent}%`, background: color }" />
  </div>
  <div
    v-else
    role="progressbar"
    :aria-label="label"
    :aria-valuenow="Math.round(percent)"
    :aria-valuetext="display"
    aria-valuemin="0"
    aria-valuemax="100"
    class="ag:relative ag:shrink-0"
    :style="{ width: `${size}px`, height: `${size}px` }"
    data-ag-component="progress"
  >
    <svg viewBox="0 0 42 42" class="ag:size-full ag:-rotate-90" aria-hidden="true">
      <circle cx="21" cy="21" r="17" fill="none" stroke="var(--ag-progress-track)" stroke-width="4" />
      <circle cx="21" cy="21" r="17" fill="none" :stroke="color" stroke-width="4" stroke-linecap="round" :stroke-dasharray="`${(percent / 100) * 106.8} 106.8`" class="ag:transition-[stroke-dasharray] ag:duration-500" />
    </svg>
    <!-- The value is announced through aria-valuenow / aria-valuetext: the center text would repeat it. -->
    <span aria-hidden="true" class="ag:absolute ag:inset-0 ag:flex ag:items-center ag:justify-center ag:text-sm ag:font-semibold ag:text-text">{{ display ?? `${Math.round(percent)}%` }}</span>
  </div>
</template>
