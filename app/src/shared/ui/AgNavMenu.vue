<script setup lang="ts">
import AgNavItem from './AgNavItem.vue';
import type { IconRef } from '@/shared/icons/types';

export interface NavMenuItem {
  id: string;
  label: string;
  to?: string;
  href?: string;
  newTab?: boolean;
  icon?: IconRef | null;
  badge?: string | number;
  cssClass?: string;
}

withDefaults(
  defineProps<{
    items: NavMenuItem[];
    activeId?: string;
    orientation?: 'vertical' | 'horizontal';
    variant?: 'list' | 'pills' | 'icons';
    showIcons?: boolean;
    label: string;
  }>(),
  { activeId: '', orientation: 'vertical', variant: 'list', showIcons: true },
);
</script>

<template>
  <nav :aria-label="label" data-ag-component="nav-menu">
    <ul :class="['ag:flex ag:gap-1', orientation === 'vertical' ? 'ag:flex-col' : 'ag:flex-row ag:overflow-x-auto ag:pb-1']">
      <li v-for="item in items" :key="item.id">
        <AgNavItem
          :label="item.label"
          :to="item.to"
          :href="item.href"
          :new-tab="item.newTab"
          :icon="showIcons || variant === 'icons' ? item.icon : null"
          :badge="item.badge"
          :active="item.id === activeId"
          :variant="variant"
          :css-class="item.cssClass"
        />
      </li>
    </ul>
  </nav>
</template>
