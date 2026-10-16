<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { IconRef } from '@/shared/icons/types';

const props = withDefaults(
  defineProps<{
    label: string;
    /** Router path inside the panel. */
    to?: string;
    /** Full URL (external links, endpoints rendered by the server). */
    href?: string;
    newTab?: boolean;
    icon?: IconRef | string | null;
    active?: boolean;
    badge?: string | number;
    /** "icons" shows only the icon (label stays for assistive technology and as a tooltip). */
    variant?: 'list' | 'pills' | 'icons';
    cssClass?: string;
  }>(),
  { to: undefined, href: undefined, newTab: false, icon: null, active: false, badge: undefined, variant: 'list', cssClass: '' },
);

const tag = computed(() => (props.to ? RouterLink : 'a'));
const attrs = computed(() =>
  props.to ? { to: props.to } : { href: props.href, target: props.newTab ? '_blank' : undefined, rel: props.newTab ? 'noopener' : undefined },
);
</script>

<template>
  <component
    :is="tag"
    v-bind="attrs"
    :aria-current="active ? 'page' : undefined"
    :title="variant === 'icons' ? label : undefined"
    :class="[
      'ag:flex ag:items-center ag:gap-3 ag:whitespace-nowrap ag:text-sm ag:transition-colors ag:duration-(--ag-duration)',
      'ag:focus-visible:outline-2 ag:focus-visible:outline-offset-[-2px] ag:focus-visible:outline-primary ag:rounded-(--ag-nav-item-radius)',
      variant === 'icons' ? 'ag:justify-center ag:size-11' : 'ag:px-3 ag:py-2.5',
      variant === 'pills' && active ? 'ag:bg-primary ag:text-primary-contrast ag:font-medium' : '',
      variant !== 'pills' && active ? 'ag:bg-(--ag-nav-item-active-bg) ag:text-(--ag-nav-item-active-text) ag:font-medium' : '',
      !active ? 'ag:text-(--ag-nav-item-text) ag:hover:bg-(--ag-nav-item-hover-bg) ag:hover:text-(--ag-nav-item-hover-text)' : '',
      cssClass,
    ]"
    data-ag-component="nav-item"
  >
    <AgIcon v-if="icon" :icon="icon" :size="20" />
    <span :class="variant === 'icons' ? 'ag:sr-only' : 'ag:min-w-0 ag:flex-1 ag:truncate'">{{ label }}</span>
    <span v-if="badge !== undefined && variant !== 'icons'" class="ag:rounded-full ag:bg-surface-muted ag:px-2 ag:text-xs ag:text-muted">{{ badge }}</span>
  </component>
</template>
