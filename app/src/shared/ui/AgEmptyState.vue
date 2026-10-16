<script setup lang="ts">
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { IconRef } from '@/shared/icons/types';

withDefaults(defineProps<{ icon?: IconRef | string; title: string; description?: string }>(), { icon: 'package', description: '' });
</script>

<template>
  <div class="ag:flex ag:flex-col ag:items-center ag:gap-3 ag:px-4 ag:py-10 ag:text-center" data-ag-component="empty-state">
    <span class="ag:flex ag:size-14 ag:items-center ag:justify-center ag:rounded-full ag:bg-surface-muted ag:text-muted">
      <AgIcon :icon="icon" :size="28" />
    </span>
    <div class="ag:max-w-sm">
      <p class="ag:text-base ag:font-medium ag:text-text">{{ title }}</p>
      <p v-if="description" class="ag:mt-1 ag:text-sm ag:text-muted">{{ description }}</p>
    </div>
    <div v-if="$slots.default" class="ag:mt-2 ag:flex ag:flex-wrap ag:justify-center ag:gap-2"><slot /></div>
  </div>
</template>
