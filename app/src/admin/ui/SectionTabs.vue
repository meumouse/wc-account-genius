<script setup lang="ts">
import { RouterLink } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { IconRef } from '@/shared/icons/types';

export interface SectionTab {
  id: string;
  label: string;
  /** Router location; without it the tab emits `select`. */
  to?: string;
  icon?: IconRef | string;
}

/**
 * Segmented section tabs of the MeuMouse admin design system. The bar scrolls sideways when the tabs
 * don't fit (narrow screens), instead of wrapping.
 */
defineProps<{
  tabs: SectionTab[];
  activeId: string;
  label: string;
}>();

defineEmits<{ select: [id: string] }>();

const tabClasses = (active: boolean) => [
  'ag:flex ag:shrink-0 ag:items-center ag:justify-center ag:gap-2 ag:px-5 ag:py-4 ag:text-sm ag:font-semibold ag:uppercase ag:tracking-wide ag:whitespace-nowrap',
  'ag:transition-colors ag:duration-(--ag-duration) ag:first:rounded-l-lg ag:last:rounded-r-lg ag:focus-visible:outline-2 ag:focus-visible:-outline-offset-2 ag:focus-visible:outline-primary-800',
  'ag:@4xl:min-w-[10rem] ag:@4xl:px-6',
  active ? 'ag:bg-primary-700 ag:text-white ag:shadow-sm' : 'ag:text-slate-600 ag:hover:text-slate-900',
];
</script>

<template>
  <nav :aria-label="label" class="ag:max-w-full ag:overflow-x-auto" data-ag-component="admin-section-tabs">
    <ul class="ag:flex ag:w-max ag:rounded-lg ag:bg-[#e7edf5] ag:p-0.5">
      <li v-for="tab in tabs" :key="tab.id" class="ag:flex">
        <RouterLink v-if="tab.to" :to="tab.to" :class="tabClasses(tab.id === activeId)" :aria-current="tab.id === activeId ? 'page' : undefined">
          <AgIcon v-if="tab.icon" :icon="tab.icon" :size="20" />
          <span>{{ tab.label }}</span>
        </RouterLink>
        <button v-else type="button" :class="tabClasses(tab.id === activeId)" :aria-pressed="tab.id === activeId" @click="$emit('select', tab.id)">
          <AgIcon v-if="tab.icon" :icon="tab.icon" :size="20" />
          <span>{{ tab.label }}</span>
        </button>
      </li>
    </ul>
  </nav>
</template>
