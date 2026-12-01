<script setup lang="ts">
import { RouterLink } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { IconRef } from '@/shared/icons/types';

export interface ListItem {
  id: string;
  title: string;
  description?: string;
  icon?: IconRef | string;
  /** Tints the icon box. */
  tone?: 'neutral' | 'info' | 'success' | 'warning' | 'danger';
  /** Text on the right (date, amount). */
  meta?: string;
  /** Link of the whole row or of its action. */
  action?: { label: string; to?: string; href?: string };
  /** Unread or new item (bold title, dot). */
  highlight?: boolean;
}

/**
 * Stacked rows with an icon, a title, a description, a meta text and an action (notifications, things
 * to do, activity). The `item` slot replaces the row content.
 */
withDefaults(defineProps<{ items: ListItem[]; divided?: boolean }>(), { divided: true });

const tones: Record<string, string> = {
  neutral: 'ag:bg-surface-muted ag:text-muted',
  info: 'ag:bg-info/10 ag:text-info',
  success: 'ag:bg-success/10 ag:text-success',
  warning: 'ag:bg-warning/10 ag:text-warning',
  danger: 'ag:bg-danger/10 ag:text-danger',
};
</script>

<template>
  <ul :class="['ag:flex ag:flex-col', divided ? 'ag:divide-y ag:divide-(--ag-card-border)' : 'ag:gap-2']" data-ag-component="list">
    <li v-for="item in items" :key="item.id" class="ag:flex ag:items-start ag:gap-3 ag:py-3 ag:first:pt-0 ag:last:pb-0">
      <slot name="item" :item="item">
        <span v-if="item.icon" :class="['ag:flex ag:size-10 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-control', tones[item.tone ?? 'neutral']]">
          <AgIcon :icon="item.icon" :size="20" />
        </span>
        <div class="ag:min-w-0 ag:flex-1">
          <p :class="['ag:flex ag:items-center ag:gap-2 ag:text-sm ag:text-text', item.highlight ? 'ag:font-semibold' : 'ag:font-medium']">
            <span v-if="item.highlight" class="ag:size-2 ag:shrink-0 ag:rounded-full ag:bg-primary" aria-hidden="true" />
            <span class="ag:min-w-0">{{ item.title }}</span>
          </p>
          <p v-if="item.description" class="ag:mt-0.5 ag:text-sm ag:text-muted">{{ item.description }}</p>
        </div>
        <div class="ag:flex ag:shrink-0 ag:flex-col ag:items-end ag:gap-1">
          <span v-if="item.meta" class="ag:text-xs ag:text-muted">{{ item.meta }}</span>
          <component
            :is="item.action.to ? RouterLink : 'a'"
            v-if="item.action"
            v-bind="item.action.to ? { to: item.action.to } : { href: item.action.href }"
            class="ag:whitespace-nowrap ag:text-sm ag:font-medium ag:text-(--ag-link-color) ag:hover:text-(--ag-link-hover-color)"
          >
            {{ item.action.label }}
          </component>
        </div>
      </slot>
    </li>
  </ul>
</template>
