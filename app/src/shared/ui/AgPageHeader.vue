<script setup lang="ts">
import { computed, inject } from 'vue';
import AgBreadcrumb, { type BreadcrumbItem } from './AgBreadcrumb.vue';
import AgIconButton from './AgIconButton.vue';
import { breadcrumbKey } from './breadcrumb';
import { __ } from '@/shared/i18n';

const props = withDefaults(defineProps<{ title: string; description?: string; back?: boolean }>(), { description: '', back: false });

defineEmits<{ back: [] }>();

/** Breadcrumb from the shell (when it shows one), ending with this page. */
const trail = inject(breadcrumbKey, null);

const crumbs = computed<BreadcrumbItem[]>(() => {
  const items = trail?.value ?? [];

  if (items.length === 0) {
    return [];
  }

  const last = items[items.length - 1];

  // The page is its navigation item: its title names the last step. Deeper pages add a step.
  return last.current ? [...items.slice(0, -1), { label: props.title }] : [...items, { label: props.title }];
});
</script>

<template>
  <header class="ag:flex ag:flex-col ag:gap-2" data-ag-component="page-header">
    <div class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-x-4 ag:gap-y-2">
      <div class="ag:flex ag:min-w-0 ag:items-center ag:gap-2">
        <AgIconButton v-if="back" icon="chevron-left" :label="__('Back', 'wc-account-genius')" size="sm" @click="$emit('back')" />
        <div class="ag:min-w-0">
          <h1 class="ag:truncate ag:text-xl ag:leading-tight ag:text-(--ag-heading-color) ag:[font-weight:var(--ag-heading-weight)] ag:@2xl:text-2xl">{{ title }}</h1>
          <p v-if="description" class="ag:mt-1 ag:text-sm ag:text-muted">{{ description }}</p>
        </div>
      </div>
      <div v-if="$slots.actions" class="ag:flex ag:flex-wrap ag:items-center ag:gap-2"><slot name="actions" /></div>
      <AgBreadcrumb v-else-if="crumbs.length > 1" :items="crumbs" class="ag:hidden ag:@2xl:block" />
    </div>
    <AgBreadcrumb v-if="crumbs.length > 1" :items="crumbs" :class="$slots.actions ? '' : 'ag:@2xl:hidden'" />
  </header>
</template>
