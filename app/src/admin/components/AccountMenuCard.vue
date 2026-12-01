<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import SectionCard from '../ui/SectionCard.vue';
import { useScreenForm } from '../composables/useSettingsScreen';
import { adminApi } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import type { Tab } from '../types';

/**
 * Items of the account menu: the avatar menu of the Canvas top bar and the site menu widget
 * (shortcode, Elementor). Stored in the layout option `user_menu` (ids of navigation tabs, in order);
 * the layout save merges, so only that key is sent. "Log out" always shows last.
 */
const props = defineProps<{ tabs: Tab[]; loading: boolean }>();

const LOGOUT = 'customer-logout';

const toasts = useToasts();
const fetching = ref(true);
const selected = ref<string[]>([]);
const saved = ref('');
const dragIndex = ref<number | null>(null);
const overIndex = ref<number | null>(null);

const dirty = computed(() => !fetching.value && JSON.stringify(selected.value) !== saved.value);

/** Chosen tabs in menu order ("Log out" last), then the others in navigation order. */
const rows = computed(() => {
  const tabs = props.tabs.filter((tab) => tab.type !== 'heading');
  const byId = new Map(tabs.map((tab) => [tab.id, tab]));
  const chosen = selected.value.filter((id) => byId.has(id) && id !== LOGOUT);

  if (selected.value.includes(LOGOUT) && byId.has(LOGOUT)) {
    chosen.push(LOGOUT);
  }

  return [
    ...chosen.map((id) => ({ tab: byId.get(id) as Tab, enabled: true })),
    ...tabs.filter((tab) => !chosen.includes(tab.id)).map((tab) => ({ tab, enabled: false })),
  ];
});

/** Chosen rows that can move (not "Log out"). */
const movable = computed(() => rows.value.filter((row) => row.enabled && row.tab.id !== LOGOUT).length);

onMounted(async () => {
  try {
    const appearance = await adminApi.appearance();
    const option = appearance.layout.find((item) => item.key === 'user_menu');
    const value = (appearance.values.layout as Record<string, unknown>).user_menu ?? option?.default ?? [];

    selected.value = Array.isArray(value) ? value.map(String) : [];
    saved.value = JSON.stringify(selected.value);
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    fetching.value = false;
  }
});

function toggle(id: string, enabled: boolean): void {
  selected.value = enabled ? [...selected.value.filter((item) => item !== id), id] : selected.value.filter((item) => item !== id);
}

/** Move a chosen row; ids of tabs that are gone (a plugin was deactivated) keep their place at the end. */
function move(from: number, to: number): void {
  if (from === to || to < 0 || to >= movable.value) {
    return;
  }

  const order = rows.value.filter((row) => row.enabled).map((row) => row.tab.id);
  const [id] = order.splice(from, 1);

  order.splice(to, 0, id);
  selected.value = [...order, ...selected.value.filter((item) => !order.includes(item))];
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

async function save(): Promise<boolean> {
  try {
    await adminApi.saveAppearance({ layout: { user_menu: selected.value } });
    saved.value = JSON.stringify(selected.value);

    return true;
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));

    return false;
  }
}

useScreenForm({ dirty, save, discard: () => (selected.value = JSON.parse(saved.value)) });
</script>

<template>
  <SectionCard
    plain
    :title="__('Account menu')"
    :description="__('Shortcuts in the menu that opens from the customer\'s avatar: in the top bar of the Canvas dashboard and in the account menu of your site header. Customers only see the tabs they can open; \'Log out\' always comes last.')"
  >
    <div v-if="fetching || loading" class="ag:grid ag:gap-2"><AgSkeleton v-for="n in 4" :key="n" height="3rem" /></div>
    <ul v-else class="ag:grid ag:gap-2 ag:@3xl:max-w-3xl" data-ag-component="account-menu-editor">
      <li
        v-for="(row, index) in rows"
        :key="row.tab.id"
        :draggable="row.enabled && row.tab.id !== 'customer-logout'"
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
        <span :class="['ag:text-muted', row.enabled && row.tab.id !== 'customer-logout' ? 'ag:cursor-grab ag:active:cursor-grabbing' : 'ag:invisible']" aria-hidden="true"><AgIcon icon="menu" :size="18" /></span>
        <span class="ag:flex ag:size-8 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-lg ag:bg-primary-50 ag:text-primary-700">
          <AgIcon v-if="!Array.isArray(row.tab.icon)" :icon="row.tab.icon" :size="18" />
        </span>
        <div class="ag:flex ag:min-w-0 ag:flex-1 ag:flex-wrap ag:items-center ag:gap-2">
          <AgCheckbox :model-value="row.enabled" :label="row.tab.label" :data-ag-action="`account-menu-item-${row.tab.id}`" @update:model-value="toggle(row.tab.id, Boolean($event))" />
          <AgBadge v-if="!row.tab.enabled" tone="warning">{{ __('Hidden in the navigation') }}</AgBadge>
          <AgBadge v-if="row.enabled && row.tab.id === 'customer-logout'" tone="neutral">{{ __('Always last') }}</AgBadge>
        </div>
        <template v-if="row.enabled && row.tab.id !== 'customer-logout'">
          <AgIconButton icon="chevron-left" class="ag:rotate-90" :label="__('Move up')" size="sm" :disabled="index === 0" @click="move(index, index - 1)" />
          <AgIconButton icon="chevron-right" class="ag:rotate-90" :label="__('Move down')" size="sm" :disabled="index >= movable - 1" @click="move(index, index + 1)" />
        </template>
      </li>
    </ul>
  </SectionCard>
</template>
