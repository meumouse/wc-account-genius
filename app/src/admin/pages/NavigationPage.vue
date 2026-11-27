<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import TabEditor from '../components/TabEditor.vue';
import SectionCard from '../ui/SectionCard.vue';
import { useScreenForm } from '../composables/useSettingsScreen';
import { adminApi } from '../api';
import { ApiError } from '@/shared/api/client';
import { registerIconData } from '@/shared/icons/registry';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import type { Endpoint, Tab, TabsPayload } from '../types';

const toasts = useToasts();
const tabs = ref<Tab[]>([]);
const saved = ref('');
const endpoints = ref<Endpoint[]>([]);
const loading = ref(true);
const saving = ref(false);
const editing = ref<Tab | null>(null);
const editorOpen = ref(false);
const removing = ref<Tab | null>(null);
const dragIndex = ref<number | null>(null);

const dirty = computed(() => JSON.stringify(tabs.value) !== saved.value);
const typeLabels = computed(() => ({
  endpoint: __('Endpoint', 'wc-account-genius'),
  content: __('Content', 'wc-account-genius'),
  link: __('Link', 'wc-account-genius'),
}));

function apply(payload: TabsPayload): void {
  registerIconData(payload.icons);
  tabs.value = payload.tabs;
  saved.value = JSON.stringify(payload.tabs);
  endpoints.value = payload.endpoints;
}

onMounted(async () => {
  try {
    apply(await adminApi.tabs());
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    loading.value = false;
  }
});

function move(from: number, to: number): void {
  if (to < 0 || to >= tabs.value.length || from === to) {
    return;
  }

  const next = [...tabs.value];
  const [tab] = next.splice(from, 1);

  next.splice(to, 0, tab);
  tabs.value = next;
}

function onDrop(index: number): void {
  if (dragIndex.value !== null) {
    move(dragIndex.value, index);
  }

  dragIndex.value = null;
}

function edit(tab: Tab | null): void {
  editing.value = tab;
  editorOpen.value = true;
}

function onSave(tab: Tab): void {
  const index = tabs.value.findIndex((item) => item.id === tab.id);

  if (index === -1) {
    // New tabs go before "Log out".
    const logout = tabs.value.findIndex((item) => item.id === 'customer-logout');

    tabs.value.splice(logout === -1 ? tabs.value.length : logout, 0, tab);
  } else {
    tabs.value[index] = tab;
  }
}

async function save(): Promise<boolean> {
  saving.value = true;

  try {
    apply(await adminApi.saveTabs(tabs.value));

    return true;
  } catch (error) {
    const fields = error instanceof ApiError ? Object.values(error.fields) : [];

    toasts.error(fields.length ? fields.join(' ') : error instanceof Error ? error.message : String(error));

    return false;
  } finally {
    saving.value = false;
  }
}

useScreenForm({ dirty, save, discard: () => (tabs.value = JSON.parse(saved.value)) });
</script>

<template>
  <div class="ag:grid ag:gap-6">
    <SectionCard plain :title="__('Navigation tabs', 'wc-account-genius')" :description="__('Drag to reorder. WooCommerce tabs can be hidden but not removed.', 'wc-account-genius')">
      <template #actions>
        <AgButton icon="plus" size="sm" @click="edit(null)">{{ __('Add tab', 'wc-account-genius') }}</AgButton>
      </template>

      <div v-if="loading" class="ag:grid ag:gap-2"><AgSkeleton v-for="n in 6" :key="n" height="3rem" /></div>
      <ul v-else class="ag:divide-y ag:divide-slate-100 ag:overflow-hidden ag:rounded-lg ag:border ag:border-slate-200">
        <li
          v-for="(tab, index) in tabs"
          :key="tab.id"
          draggable="true"
          :class="['ag:flex ag:flex-wrap ag:items-center ag:gap-3 ag:bg-white ag:px-4 ag:py-3 ag:transition-colors ag:@3xl:flex-nowrap ag:@3xl:px-5', dragIndex === index ? 'ag:bg-primary-50' : 'ag:hover:bg-shell-50', tab.enabled ? '' : 'ag:opacity-60']"
          @dragstart="dragIndex = index"
          @dragover.prevent
          @drop.prevent="onDrop(index)"
          @dragend="dragIndex = null"
        >
          <span class="ag:cursor-grab ag:text-muted" aria-hidden="true"><AgIcon icon="menu" :size="18" /></span>
          <span class="ag:flex ag:size-10 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-lg ag:bg-primary-50 ag:text-primary-700">
            <AgIcon v-if="!Array.isArray(tab.icon)" :icon="tab.icon" :size="20" />
          </span>
          <div class="ag:min-w-0 ag:flex-1">
            <p class="ag:flex ag:flex-wrap ag:items-center ag:gap-2 ag:text-[15px] ag:font-semibold ag:text-slate-800">
              {{ tab.label }}
              <AgBadge>{{ typeLabels[tab.type] }}</AgBadge>
              <AgBadge v-if="tab.native" tone="info">WooCommerce</AgBadge>
              <AgBadge v-if="tab.legacy_icon" tone="warning">{{ __('Review icon', 'wc-account-genius') }}</AgBadge>
              <AgBadge v-if="tab.roles.length" tone="neutral">{{ tab.roles.length }} {{ __('roles', 'wc-account-genius') }}</AgBadge>
            </p>
            <p class="ag:truncate ag:text-xs ag:text-muted">{{ tab.type === 'link' ? tab.url : tab.endpoint === 'dashboard' ? '/' : `/${tab.type === 'endpoint' ? tab.endpoint : tab.id}` }}</p>
          </div>
          <div class="ag:flex ag:items-center ag:gap-1">
            <AgIconButton icon="chevron-left" class="ag:rotate-90" :label="__('Move up', 'wc-account-genius')" size="sm" :disabled="index === 0" @click="move(index, index - 1)" />
            <AgIconButton icon="chevron-right" class="ag:rotate-90" :label="__('Move down', 'wc-account-genius')" size="sm" :disabled="index === tabs.length - 1" @click="move(index, index + 1)" />
            <AgSwitch v-model="tab.enabled" :label="__('Visible', 'wc-account-genius')" class="ag:mx-2" />
            <AgIconButton icon="edit" :label="__('Edit', 'wc-account-genius')" size="sm" @click="edit(tab)" />
            <AgIconButton v-if="!tab.native" icon="trash" :label="__('Remove', 'wc-account-genius')" size="sm" @click="removing = tab" />
          </div>
        </li>
      </ul>

    </SectionCard>

    <TabEditor v-model:open="editorOpen" :tab="editing" :endpoints="endpoints" :used-ids="tabs.map((tab) => tab.id)" @save="onSave" />

    <AgConfirmDialog
      :open="removing !== null"
      :title="__('Remove this tab?', 'wc-account-genius')"
      :message="removing?.label"
      danger
      :confirm-label="__('Remove', 'wc-account-genius')"
      @update:open="!$event && (removing = null)"
      @confirm="tabs = tabs.filter((tab) => tab.id !== removing?.id); removing = null"
    />
  </div>
</template>
