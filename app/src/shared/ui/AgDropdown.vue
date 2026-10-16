<script setup lang="ts">
import { onBeforeUnmount, ref, useId, watch } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from './AgIconButton.vue';
import type { IconRef } from '@/shared/icons/types';

export interface DropdownItem {
  id: string;
  label: string;
  icon?: IconRef | string;
  danger?: boolean;
  disabled?: boolean;
}

withDefaults(defineProps<{ items: DropdownItem[]; label: string; icon?: IconRef | string; align?: 'left' | 'right' }>(), { icon: 'dots-vertical', align: 'right' });

const emit = defineEmits<{ select: [id: string] }>();

const open = ref(false);
const root = ref<HTMLElement | null>(null);
const id = `ag-dropdown-${useId()}`;

function onDocumentClick(event: MouseEvent): void {
  if (root.value && !root.value.contains(event.target as Node)) {
    open.value = false;
  }
}

function choose(item: DropdownItem): void {
  if (!item.disabled) {
    open.value = false;
    emit('select', item.id);
  }
}

watch(open, (value) => {
  if (value) {
    document.addEventListener('click', onDocumentClick, true);
  } else {
    document.removeEventListener('click', onDocumentClick, true);
  }
});

onBeforeUnmount(() => document.removeEventListener('click', onDocumentClick, true));
</script>

<template>
  <div ref="root" class="ag:relative ag:inline-flex" data-ag-component="dropdown" @keydown.escape="open = false">
    <slot name="trigger" :open="open" :toggle="() => (open = !open)">
      <AgIconButton :icon="icon" :label="label" size="sm" :aria-expanded="open" :aria-controls="id" @click="open = !open" />
    </slot>
    <ul
      v-if="open"
      :id="id"
      role="menu"
      :class="[
        'ag:absolute ag:top-full ag:z-50 ag:mt-1 ag:min-w-44 ag:rounded-control ag:border ag:border-border ag:bg-surface ag:p-1 ag:shadow-lg ag:animate-ag-fade-in',
        align === 'right' ? 'ag:right-0' : 'ag:left-0',
      ]"
    >
      <li v-for="item in items" :key="item.id" role="none">
        <button
          type="button"
          role="menuitem"
          :disabled="item.disabled"
          :class="[
            'ag:flex ag:w-full ag:items-center ag:gap-2 ag:rounded-[calc(var(--ag-radius-control)-2px)] ag:px-3 ag:py-2 ag:text-left ag:text-sm ag:transition-colors',
            'ag:disabled:opacity-50 ag:disabled:cursor-not-allowed',
            item.danger ? 'ag:text-danger ag:hover:bg-danger/10' : 'ag:text-text ag:hover:bg-surface-muted',
          ]"
          @click="choose(item)"
        >
          <AgIcon v-if="item.icon" :icon="item.icon" :size="18" />
          {{ item.label }}
        </button>
      </li>
    </ul>
  </div>
</template>
