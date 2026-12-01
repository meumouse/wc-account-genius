<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgTooltip from './AgTooltip.vue';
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
    /** A child of this item is the current page (the item is styled as the active branch). */
    branchActive?: boolean;
    /** Short text next to the label ("New"). */
    badge?: string | number;
    /** Counter next to the label; hidden when zero or unknown. */
    count?: number | null;
    /** Accent style for an item the merchant wants to stand out. */
    highlight?: boolean;
    /**
     * "icons" shows only the icon (label stays for assistive technology and as a tooltip); "divided"
     * is a full-width row between dividers (the Classic panel card).
     */
    variant?: 'list' | 'pills' | 'icons' | 'divided';
    /** 1 for the items of a submenu. */
    level?: number;
    cssClass?: string;
  }>(),
  {
    to: undefined,
    href: undefined,
    newTab: false,
    icon: null,
    active: false,
    branchActive: false,
    badge: undefined,
    count: null,
    highlight: false,
    variant: 'list',
    level: 0,
    cssClass: '',
  },
);

const tag = computed(() => (props.to ? RouterLink : 'a'));
const attrs = computed(() =>
  props.to ? { to: props.to } : { href: props.href, target: props.newTab ? '_blank' : undefined, rel: props.newTab ? 'noopener' : undefined },
);
const showCount = computed(() => typeof props.count === 'number' && props.count > 0);
const compact = computed(() => props.variant === 'icons');
</script>

<template>
  <!-- Icons only: the label shows in a tooltip beside the rail (it repeats the hidden label). -->
  <AgTooltip :text="label" placement="right" :disabled="!compact" :describe="false">
    <component
      :is="tag"
      v-bind="attrs"
      :aria-current="active ? 'page' : undefined"
      :class="[
        'ag:group ag:relative ag:flex ag:items-center ag:gap-3 ag:whitespace-nowrap ag:transition-colors ag:duration-(--ag-duration)',
        variant === 'divided' ? '' : 'ag:font-medium',
        'ag:focus-visible:outline-2 ag:focus-visible:outline-offset-[-2px] ag:focus-visible:outline-primary',
        variant === 'divided' ? '' : 'ag:rounded-(--ag-nav-item-radius)',
        compact
          ? 'ag:justify-center ag:size-11'
          : variant === 'divided'
            ? level > 0
              ? 'ag:min-h-11 ag:py-2.5 ag:pl-14 ag:pr-5 ag:text-[0.8125rem]'
              : 'ag:min-h-12 ag:px-5 ag:py-3 ag:text-[0.9375rem]'
            : level > 0
              ? 'ag:min-h-10 ag:py-2 ag:pl-11 ag:pr-3 ag:text-[0.8125rem]'
              : 'ag:min-h-11 ag:px-3 ag:py-2.5 ag:text-sm',
        variant === 'pills' && active ? 'ag:bg-primary ag:text-primary-contrast ag:font-medium' : '',
        variant !== 'pills' && active ? 'ag:bg-(--ag-nav-item-active-bg) ag:text-(--ag-nav-item-active-text) ag:font-medium' : '',
        !active && branchActive ? 'ag:text-(--ag-nav-item-active-text) ag:font-medium ag:hover:bg-(--ag-nav-item-hover-bg)' : '',
        !active && !branchActive && highlight ? 'ag:text-primary ag:font-medium ag:hover:bg-(--ag-nav-item-hover-bg)' : '',
        !active && !branchActive && !highlight ? 'ag:text-(--ag-nav-item-text) ag:hover:bg-(--ag-nav-item-hover-bg) ag:hover:text-(--ag-nav-item-hover-text)' : '',
        cssClass,
      ]"
      data-ag-component="nav-item"
    >
      <AgIcon
        v-if="icon && level === 0"
        :icon="icon"
        :size="22"
        :class="['ag:shrink-0', active || branchActive || highlight ? '' : 'ag:text-(--ag-nav-item-icon) ag:transition-colors ag:group-hover:text-current']"
      />
      <span :class="compact ? 'ag:sr-only' : 'ag:min-w-0 ag:flex-1 ag:truncate'">{{ label }}</span>
      <template v-if="!compact">
        <span v-if="badge !== undefined && badge !== ''" class="ag:rounded-(--ag-radius-badge) ag:bg-(--ag-nav-badge-bg) ag:px-2 ag:py-0.5 ag:text-[0.6875rem] ag:font-semibold ag:uppercase ag:tracking-wide ag:text-(--ag-nav-badge-text)">{{ badge }}</span>
        <span
          v-if="showCount"
          :class="[
            'ag:min-w-6 ag:rounded-(--ag-radius-badge) ag:px-1.5 ag:py-0.5 ag:text-center ag:text-xs ag:tabular-nums',
            active && variant === 'pills' ? 'ag:bg-primary-contrast/20 ag:text-primary-contrast' : 'ag:bg-(--ag-nav-count-bg) ag:text-(--ag-nav-count-text)',
          ]"
        >
          {{ count }}
        </span>
        <slot name="end" />
      </template>
      <!-- Icons only: a dot tells there is something to see. -->
      <span v-else-if="showCount" aria-hidden="true" class="ag:absolute ag:right-2 ag:top-2 ag:size-2 ag:rounded-full ag:bg-primary" />
    </component>
  </AgTooltip>
</template>
