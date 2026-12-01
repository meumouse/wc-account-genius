<script setup lang="ts">
import { computed, ref } from 'vue';
import Badge from '@/shared/ui/Badge.vue';
import Checkbox from '@/shared/ui/Checkbox.vue';
import Icon from '@/shared/icons/Icon.vue';
import IconButton from '@/shared/ui/IconButton.vue';
import { __ } from '@/shared/i18n';
import type { Tab } from '../types';

/**
 * Picks navigation tabs for a menu and orders them: the chosen ones first, in menu order (drag or
 * the arrows), then the others in navigation order. The value is the list of chosen tab ids; ids of
 * tabs that are gone (a plugin was deactivated) keep their place at the end of it.
 *
 * - `pinnedLast`: a tab that always shows last when chosen ("Log out" in the account menu);
 * - `max`: most tabs that can be chosen (the others can't be ticked);
 * - `min`: fewest tabs that must stay chosen.
 */
const props = withDefaults(
  defineProps<{
    tabs: Tab[];
    modelValue: string[];
    pinnedLast?: string;
    max?: number;
    min?: number;
    /** Prefix of the `data-ag-action` of each checkbox (`<prefix>-<tab id>`). */
    action: string;
    /** `data-ag-component` of the list. */
    component: string;
  }>(),
  { pinnedLast: '', max: Infinity, min: 0 },
);

const emit = defineEmits<{ 'update:modelValue': [value: string[]] }>();

const dragIndex = ref<number | null>(null);
const overIndex = ref<number | null>(null);

const rows = computed(() => {
  const byId = new Map(props.tabs.map((tab) => [tab.id, tab]));
  const chosen = props.modelValue.filter((id) => byId.has(id) && id !== props.pinnedLast);

  if (props.pinnedLast && props.modelValue.includes(props.pinnedLast) && byId.has(props.pinnedLast)) {
    chosen.push(props.pinnedLast);
  }

  return [
    ...chosen.map((id) => ({ tab: byId.get(id) as Tab, enabled: true })),
    ...props.tabs.filter((tab) => !chosen.includes(tab.id)).map((tab) => ({ tab, enabled: false })),
  ];
});

const chosenCount = computed(() => rows.value.filter((row) => row.enabled).length);

/** Chosen rows that can move (not the pinned one). */
const movable = computed(() => rows.value.filter((row) => row.enabled && row.tab.id !== props.pinnedLast).length);

const isMovable = (row: { tab: Tab; enabled: boolean }) => row.enabled && row.tab.id !== props.pinnedLast;

function locked(row: { tab: Tab; enabled: boolean }): boolean {
  return row.enabled ? chosenCount.value <= props.min : chosenCount.value >= props.max;
}

function toggle(id: string, enabled: boolean): void {
  emit('update:modelValue', enabled ? [...props.modelValue.filter((item) => item !== id), id] : props.modelValue.filter((item) => item !== id));
}

function move(from: number, to: number): void {
  if (from === to || to < 0 || to >= movable.value) {
    return;
  }

  const order = rows.value.filter((row) => row.enabled).map((row) => row.tab.id);
  const [id] = order.splice(from, 1);

  order.splice(to, 0, id);
  emit('update:modelValue', [...order, ...props.modelValue.filter((item) => !order.includes(item))]);
}

function onDragStart(event: DragEvent, index: number): void {
  dragIndex.value = index;
  // Firefox starts a drag only when some data is set.
  event.dataTransfer?.setData('text/plain', rows.value[index].tab.id);
}

function onDrop(index: number): void {
  if (dragIndex.value !== null) {
    move(dragIndex.value, index);
  }

  dragIndex.value = null;
  overIndex.value = null;
}
</script>

<template>
  <ul class="ag:grid ag:gap-2 ag:@3xl:max-w-3xl" :data-ag-component="component">
    <li
      v-for="(row, index) in rows"
      :key="row.tab.id"
      :draggable="isMovable(row)"
      :class="[
        'ag:flex ag:items-center ag:gap-3 ag:rounded-lg ag:border ag:px-4 ag:py-3 ag:transition-colors',
        dragIndex === index ? 'ag:border-primary-600 ag:bg-primary-50 ag:opacity-60' : overIndex === index && dragIndex !== null ? 'ag:border-primary-600 ag:bg-primary-50' : 'ag:border-slate-200 ag:bg-white ag:hover:bg-shell-50',
        row.enabled ? '' : 'ag:text-slate-500',
      ]"
      @dragstart="onDragStart($event, index)"
      @dragenter.prevent="row.enabled && (overIndex = index)"
      @dragover.prevent
      @drop.prevent="onDrop(index)"
      @dragend="dragIndex = null; overIndex = null"
    >
      <span :class="['ag:text-muted', isMovable(row) ? 'ag:cursor-grab ag:active:cursor-grabbing' : 'ag:invisible']" aria-hidden="true"><Icon icon="menu" :size="18" /></span>
      <span class="ag:flex ag:size-8 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-lg ag:bg-primary-50 ag:text-primary-700">
        <Icon v-if="!Array.isArray(row.tab.icon)" :icon="row.tab.icon" :size="18" />
      </span>
      <div class="ag:flex ag:min-w-0 ag:flex-1 ag:flex-wrap ag:items-center ag:gap-2">
        <Checkbox
          :model-value="row.enabled"
          :label="row.tab.label"
          :disabled="locked(row)"
          :data-ag-action="`${action}-${row.tab.id}`"
          @update:model-value="toggle(row.tab.id, Boolean($event))"
        />
        <Badge v-if="!row.tab.enabled" tone="warning">{{ __('Hidden in the navigation') }}</Badge>
        <Badge v-if="row.enabled && row.tab.id === pinnedLast" tone="neutral">{{ __('Always last') }}</Badge>
      </div>
      <template v-if="isMovable(row)">
        <IconButton icon="chevron-left" class="ag:rotate-90" :label="__('Move up')" size="sm" :disabled="index === 0" @click="move(index, index - 1)" />
        <IconButton icon="chevron-right" class="ag:rotate-90" :label="__('Move down')" size="sm" :disabled="index >= movable - 1" @click="move(index, index + 1)" />
      </template>
    </li>
  </ul>
</template>
