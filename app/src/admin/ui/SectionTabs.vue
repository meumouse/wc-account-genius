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
 * Segmented section tabs of the MeuMouse admin design system (Joinotify, Headpress): one bar sized to
 * its tabs, rounded at its ends only, with a divider between two inactive tabs. On narrow screens the
 * tabs fill the width and wrap.
 */
const props = defineProps<{
  tabs: SectionTab[];
  activeId: string;
  label: string;
}>();

defineEmits<{ select: [id: string] }>();

/** A divider separates a tab from the previous one when neither of them is active. */
const divided = (index: number) => index > 0 && props.tabs[index].id !== props.activeId && props.tabs[index - 1].id !== props.activeId;

const tabClasses = (active: boolean, index: number) => [
  'ag:flex ag:min-w-[9.5rem] ag:flex-1 ag:items-center ag:justify-center ag:gap-2 ag:rounded-none ag:px-6 ag:py-5 ag:text-[15px] ag:font-semibold ag:uppercase ag:tracking-wide ag:whitespace-nowrap',
  'ag:transition-colors ag:duration-(--ag-duration) ag:focus-visible:outline-2 ag:focus-visible:-outline-offset-2 ag:focus-visible:outline-primary-800 ag:@4xl:flex-none',
  index === 0 ? 'ag:rounded-l-lg' : '',
  index === props.tabs.length - 1 ? 'ag:rounded-r-lg' : '',
  // Dividers only on the one-row bar: wrapped rows would start with one.
  divided(index) ? 'ag:@4xl:border-l ag:border-[#d0dce9]' : '',
  active ? 'ag:bg-primary-700 ag:text-white ag:shadow-sm' : 'ag:text-slate-600 ag:hover:bg-[#d0dce9] ag:hover:text-slate-800',
];
</script>

<template>
  <nav
    :aria-label="label"
    class="ag:flex ag:w-full ag:max-w-full ag:flex-wrap ag:overflow-hidden ag:rounded-lg ag:bg-[#e7edf5] ag:p-0.5 ag:@4xl:w-fit"
    data-ag-component="admin-section-tabs"
  >
    <template v-for="(tab, index) in tabs" :key="tab.id">
      <RouterLink v-if="tab.to" :to="tab.to" :class="tabClasses(tab.id === activeId, index)" :aria-current="tab.id === activeId ? 'page' : undefined">
        <AgIcon v-if="tab.icon" :icon="tab.icon" :size="20" />
        <span>{{ tab.label }}</span>
      </RouterLink>
      <button v-else type="button" :class="tabClasses(tab.id === activeId, index)" :aria-pressed="tab.id === activeId" @click="$emit('select', tab.id)">
        <AgIcon v-if="tab.icon" :icon="tab.icon" :size="20" />
        <span>{{ tab.label }}</span>
      </button>
    </template>
  </nav>
</template>
