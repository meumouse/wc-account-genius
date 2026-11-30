<script setup lang="ts">
import { RouterLink } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import { __ } from '@/shared/i18n';

export interface BreadcrumbItem {
  label: string;
  /** Router path inside the panel. */
  to?: string;
  /** Full URL. */
  href?: string;
  /** The page itself (its own navigation item): a page header shows its title in this step. */
  current?: boolean;
}

/** Trail of the current page: every item links back except the last one (the current page). */
defineProps<{ items: BreadcrumbItem[] }>();
</script>

<template>
  <nav v-if="items.length > 1" :aria-label="__('Breadcrumb')" data-ag-component="breadcrumb">
    <ol class="ag:flex ag:flex-wrap ag:items-center ag:gap-1.5 ag:text-sm">
      <li v-for="(item, index) in items" :key="index" class="ag:flex ag:min-w-0 ag:items-center ag:gap-1.5">
        <AgIcon v-if="index > 0" icon="chevron-right" :size="16" class="ag:shrink-0 ag:text-(--ag-breadcrumb-separator)" />
        <!-- The current page is never truncated: the ancestors give way first. -->
        <span v-if="index === items.length - 1" aria-current="page" class="ag:min-w-0 ag:break-words ag:text-(--ag-breadcrumb-current)">{{ item.label }}</span>
        <component
          :is="item.to ? RouterLink : 'a'"
          v-else
          v-bind="item.to ? { to: item.to } : { href: item.href }"
          class="ag:truncate ag:text-(--ag-breadcrumb-link) ag:underline-offset-2 ag:transition-colors ag:hover:text-(--ag-breadcrumb-link-hover) ag:hover:underline ag:focus-visible:underline"
        >
          {{ item.label }}
        </component>
      </li>
    </ol>
  </nav>
</template>
