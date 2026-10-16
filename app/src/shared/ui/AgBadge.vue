<script setup lang="ts">
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { IconRef } from '@/shared/icons/types';

export type BadgeTone = 'neutral' | 'success' | 'info' | 'warning' | 'danger';

withDefaults(defineProps<{ tone?: BadgeTone; icon?: IconRef | string }>(), { tone: 'neutral', icon: undefined });

const tones: Record<BadgeTone, string> = {
  neutral: 'ag:bg-(--ag-badge-neutral-bg) ag:text-(--ag-badge-neutral-text)',
  success: 'ag:bg-(--ag-badge-success-bg) ag:text-(--ag-badge-success-text)',
  info: 'ag:bg-(--ag-badge-info-bg) ag:text-(--ag-badge-info-text)',
  warning: 'ag:bg-(--ag-badge-warning-bg) ag:text-(--ag-badge-warning-text)',
  danger: 'ag:bg-(--ag-badge-danger-bg) ag:text-(--ag-badge-danger-text)',
};
</script>

<template>
  <span
    :class="['ag:inline-flex ag:items-center ag:gap-1 ag:rounded-(--ag-badge-radius) ag:px-2.5 ag:py-0.5 ag:text-xs ag:font-medium ag:whitespace-nowrap', tones[tone]]"
    data-ag-component="badge"
    :data-ag-variant="tone"
  >
    <AgIcon v-if="icon" :icon="icon" :size="14" />
    <slot />
  </span>
</template>
