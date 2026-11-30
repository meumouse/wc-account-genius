<script setup lang="ts">
import { computed, inject, onBeforeUnmount, ref, watch, watchEffect } from 'vue';
import AgBreadcrumb, { type BreadcrumbItem } from './AgBreadcrumb.vue';
import AgIconButton from './AgIconButton.vue';
import { breadcrumbKey } from './breadcrumb';
import { pageBarKey } from './pageBar';
import { __ } from '@/shared/i18n';

const props = withDefaults(defineProps<{ title: string; description?: string; back?: boolean }>(), { description: '', back: false });

const emit = defineEmits<{ back: [] }>();

/** Breadcrumb from the shell (when it shows one), ending with this page. */
const trail = inject(breadcrumbKey, null);

/** Top bar of the phone app layout: it takes the title and "Back"; the breadcrumb is left out. */
const bar = inject(pageBarKey, null);
const inBar = computed(() => bar?.active.value ?? false);

const crumbs = computed<BreadcrumbItem[]>(() => {
  const items = trail?.value ?? [];

  if (items.length === 0 || inBar.value) {
    return [];
  }

  const last = items[items.length - 1];

  // The page is its navigation item: its title names the last step. Deeper pages add a step.
  return last.current ? [...items.slice(0, -1), { label: props.title }] : [...items, { label: props.title }];
});

const heading = ref<HTMLElement | null>(null);
const owner = Symbol('page-header');
let observer: IntersectionObserver | null = null;

if (bar) {
  watchEffect(() => {
    bar.state.owner = owner;
    bar.state.title = props.title;
    bar.state.back = props.back ? () => emit('back') : null;
  });

  // The title scrolled under the top bar (its height: 4rem at most, below the WordPress toolbar).
  watch(
    [heading, inBar],
    ([element, active]) => {
      observer?.disconnect();
      observer = null;
      bar.state.scrolled = false;

      if (!element || !active || typeof IntersectionObserver === 'undefined') {
        return;
      }

      const toolbar = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--wp-admin--admin-bar--height')) || 0;

      observer = new IntersectionObserver(
        ([entry]) => {
          if (bar.state.owner === owner) {
            bar.state.scrolled = !entry.isIntersecting && entry.boundingClientRect.top < (entry.rootBounds?.top ?? 0) + 1;
          }
        },
        { rootMargin: `-${Math.round(64 + toolbar)}px 0px 0px 0px` },
      );
      observer.observe(element);
    },
    { flush: 'post' },
  );

  onBeforeUnmount(() => {
    observer?.disconnect();

    if (bar.state.owner === owner) {
      Object.assign(bar.state, { title: '', back: null, scrolled: false, owner: null });
    }
  });
}
</script>

<template>
  <header class="ag:flex ag:flex-col ag:gap-2" data-ag-component="page-header">
    <div class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-x-4 ag:gap-y-2">
      <div class="ag:flex ag:min-w-0 ag:items-center ag:gap-2">
        <AgIconButton v-if="back && !inBar" icon="chevron-left" :label="__('Back')" size="sm" @click="$emit('back')" />
        <div class="ag:min-w-0">
          <h1 ref="heading" class="ag:truncate ag:text-xl ag:leading-tight ag:text-(--ag-heading-color) ag:font-(--ag-heading-weight) ag:@2xl:text-2xl">{{ title }}</h1>
          <p v-if="description" class="ag:mt-1 ag:text-sm ag:text-muted">{{ description }}</p>
        </div>
      </div>
      <div v-if="$slots.actions" class="ag:flex ag:flex-wrap ag:items-center ag:gap-2"><slot name="actions" /></div>
      <AgBreadcrumb v-else-if="crumbs.length > 1" :items="crumbs" class="ag:hidden ag:@2xl:block" />
    </div>
    <AgBreadcrumb v-if="crumbs.length > 1" :items="crumbs" :class="$slots.actions ? '' : 'ag:@2xl:hidden'" />
  </header>
</template>
