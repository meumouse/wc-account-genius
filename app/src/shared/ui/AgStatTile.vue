<script setup lang="ts">
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { IconRef } from '@/shared/icons/types';

withDefaults(defineProps<{ label: string; value: string | number; icon?: IconRef | string; hint?: string }>(), { icon: undefined, hint: '' });
</script>

<template>
  <div
    class="ag:flex ag:items-center ag:gap-4 ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-card-bg) ag:p-4 ag:shadow-(--ag-card-shadow)"
    data-ag-component="stat-tile"
  >
    <span v-if="icon" class="ag:flex ag:size-11 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-control ag:bg-primary/10 ag:text-primary">
      <AgIcon :icon="icon" :size="22" />
    </span>
    <div class="ag:min-w-0">
      <p class="ag:text-xs ag:text-muted">{{ label }}</p>
      <p class="ag:truncate ag:text-xl ag:font-semibold ag:text-text">{{ value }}</p>
      <p v-if="hint" class="ag:text-xs ag:text-muted">{{ hint }}</p>
    </div>
  </div>
</template>
