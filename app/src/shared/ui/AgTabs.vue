<script setup lang="ts">
import { useId } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { IconRef } from '@/shared/icons/types';

export interface TabItem {
  value: string;
  label: string;
  icon?: IconRef | string;
  badge?: string | number;
}

const model = defineModel<string>({ required: true });

const props = withDefaults(
  defineProps<{
    tabs: TabItem[];
    variant?: 'underline' | 'pills';
    /** Tabs share the whole width (narrow sidebars). */
    stretch?: boolean;
    /** Accessible name of the tab list ("Order status"). */
    label?: string;
  }>(),
  { variant: 'underline', stretch: false, label: undefined },
);

const id = `ag-tabs-${useId()}`;

function onKeydown(event: KeyboardEvent, index: number): void {
  const step = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;

  if (!step) {
    return;
  }

  event.preventDefault();

  const next = props.tabs[(index + step + props.tabs.length) % props.tabs.length];

  model.value = next.value;
  document.getElementById(`${id}-${next.value}`)?.focus();
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-4" data-ag-component="tabs">
    <div
      role="tablist"
      :aria-label="label"
      :class="[
        'ag:flex ag:max-w-full ag:gap-1 ag:overflow-x-auto ag:[scrollbar-width:none] ag:overflow-y-hidden',
        variant === 'underline' ? 'ag:border-b ag:border-border' : 'ag:rounded-control ag:bg-surface-muted ag:p-1',
        variant === 'pills' && !stretch ? 'ag:self-start' : '',
      ]"
    >
      <button
        v-for="(tab, index) in tabs"
        :id="`${id}-${tab.value}`"
        :key="tab.value"
        type="button"
        role="tab"
        :aria-selected="model === tab.value"
        :tabindex="model === tab.value ? 0 : -1"
        :class="[
          'ag:inline-flex ag:items-center ag:gap-2 ag:whitespace-nowrap ag:py-2 ag:text-sm ag:font-medium ag:transition-colors ag:duration-(--ag-duration)',
          stretch ? 'ag:flex-1 ag:justify-center ag:px-1.5' : 'ag:px-3',
          'ag:focus-visible:outline-2 ag:focus-visible:outline-offset-[-2px] ag:focus-visible:outline-primary',
          variant === 'underline'
            ? model === tab.value
              ? 'ag:-mb-px ag:border-b-2 ag:border-primary ag:text-primary'
              : 'ag:-mb-px ag:border-b-2 ag:border-transparent ag:text-muted ag:hover:text-text'
            : model === tab.value
              ? 'ag:rounded-[calc(var(--ag-radius-control)-2px)] ag:bg-surface ag:text-text ag:shadow-sm'
              : 'ag:rounded-[calc(var(--ag-radius-control)-2px)] ag:text-muted ag:hover:text-text',
        ]"
        @click="model = tab.value"
        @keydown="onKeydown($event, index)"
      >
        <AgIcon v-if="tab.icon" :icon="tab.icon" :size="18" />
        {{ tab.label }}
        <span v-if="tab.badge !== undefined" class="ag:rounded-full ag:bg-surface-muted ag:px-1.5 ag:text-xs">{{ tab.badge }}</span>
      </button>
    </div>
    <div :id="`${id}-panel`" role="tabpanel" :aria-labelledby="`${id}-${model}`">
      <slot :active="model" />
    </div>
  </div>
</template>
