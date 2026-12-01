<script setup lang="ts">
import { nextTick, ref } from 'vue';
import { RouterLink } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from './AgIconButton.vue';
import AgPopover from './AgPopover.vue';
import type { IconRef } from '@/shared/icons/types';

export interface DropdownItem {
  id: string;
  label: string;
  icon?: IconRef | string;
  danger?: boolean;
  disabled?: boolean;
  /** Router path: the item navigates inside the panel. */
  to?: string;
  /** URL: the item is a link. */
  href?: string;
  /** Open the link in a new tab. */
  newTab?: boolean;
  /** Counter at the end of the item (hidden when zero or missing). */
  count?: number | null;
  /** A divider line instead of an item (label unused). */
  separator?: boolean;
}

withDefaults(
  defineProps<{
    items: DropdownItem[];
    label: string;
    icon?: IconRef | string;
    align?: 'left' | 'right';
    width?: string;
    /** On phones, open as a bottom sheet (AgPopover `sheet`). */
    sheet?: boolean;
  }>(),
  { icon: 'dots-vertical', align: 'right', width: undefined, sheet: false },
);

const emit = defineEmits<{ select: [id: string] }>();

const open = ref(false);
const list = ref<HTMLElement | null>(null);

function menuItems(): HTMLElement[] {
  return [...(list.value?.querySelectorAll<HTMLElement>('[role="menuitem"]:not([aria-disabled="true"])') ?? [])];
}

/** Arrow keys, Home and End move between the items (WAI-ARIA menu pattern). */
function onKeydown(event: KeyboardEvent): void {
  const items = menuItems();
  const index = items.indexOf(document.activeElement as HTMLElement);
  const moves: Record<string, number> = { ArrowDown: index + 1, ArrowUp: index - 1, Home: 0, End: items.length - 1 };

  if (event.key in moves && items.length) {
    event.preventDefault();
    items[(moves[event.key] + items.length) % items.length]?.focus();
  }
}

async function onOpen(toggle: () => void): Promise<void> {
  toggle();
  await nextTick();
  menuItems()[0]?.focus();
}

function choose(item: DropdownItem, close: () => void): void {
  if (item.disabled) {
    return;
  }

  close();
  emit('select', item.id);
}

const countClass = 'ag:ml-auto ag:min-w-6 ag:rounded-(--ag-radius-badge) ag:bg-(--ag-nav-count-bg) ag:px-1.5 ag:py-0.5 ag:text-center ag:text-xs ag:tabular-nums ag:text-(--ag-nav-count-text)';

const itemClass = (item: DropdownItem) => [
  'ag:flex ag:w-full ag:items-center ag:gap-2 ag:rounded-[calc(var(--ag-dropdown-radius)-4px)] ag:px-3 ag:py-2 ag:text-left ag:text-sm ag:max-sm:min-h-11 ag:transition-colors ag:focus-visible:outline-none',
  item.disabled ? 'ag:cursor-not-allowed ag:opacity-50' : '',
  item.danger ? 'ag:text-danger ag:hover:bg-danger/10 ag:focus-visible:bg-danger/10' : 'ag:text-(--ag-dropdown-item-text) ag:hover:bg-(--ag-dropdown-item-hover-bg) ag:focus-visible:bg-(--ag-dropdown-item-hover-bg)',
];
</script>

<template>
  <AgPopover v-model:open="open" :sheet="sheet" role="menu" :align="align === 'right' ? 'end' : 'start'" :width="width" data-ag-component="dropdown">
    <template #trigger="{ toggle, attrs }">
      <slot name="trigger" :open="open" :toggle="() => onOpen(toggle)" :attrs="attrs">
        <AgIconButton :icon="icon" :label="label" size="sm" v-bind="attrs" @click="onOpen(toggle)" />
      </slot>
    </template>
    <template #default="{ close }">
      <slot name="header" :close="close" />
      <ul ref="list" role="menu" :aria-label="label" class="ag:min-w-44 ag:p-1" @keydown="onKeydown">
        <template v-for="item in items" :key="item.id">
          <li v-if="item.separator" role="separator" class="ag:my-1 ag:h-px ag:bg-(--ag-dropdown-border)" />
          <li v-else role="none">
            <RouterLink v-if="item.to" :to="item.to" role="menuitem" :class="itemClass(item)" @click="choose(item, close)">
              <AgIcon v-if="item.icon" :icon="item.icon" :size="18" />
              {{ item.label }}
              <span v-if="item.count" :class="countClass">{{ item.count }}</span>
            </RouterLink>
            <a v-else-if="item.href" :href="item.href" role="menuitem" :target="item.newTab ? '_blank' : undefined" :rel="item.newTab ? 'noopener' : undefined" :class="itemClass(item)" @click="choose(item, close)">
              <AgIcon v-if="item.icon" :icon="item.icon" :size="18" />
              {{ item.label }}
              <span v-if="item.count" :class="countClass">{{ item.count }}</span>
            </a>
            <button v-else type="button" role="menuitem" :aria-disabled="item.disabled ? 'true' : undefined" :class="itemClass(item)" @click="choose(item, close)">
              <AgIcon v-if="item.icon" :icon="item.icon" :size="18" />
              {{ item.label }}
            </button>
          </li>
        </template>
      </ul>
      <slot name="footer" :close="close" />
    </template>
  </AgPopover>
</template>
