<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import Badge from '@/shared/ui/Badge.vue';
import Button from '@/shared/ui/Button.vue';
import ConfirmDialog from '@/shared/ui/ConfirmDialog.vue';
import Icon from '@/shared/icons/Icon.vue';
import IconButton from '@/shared/ui/IconButton.vue';
import Skeleton from '@/shared/ui/Skeleton.vue';
import Switch from '@/shared/ui/Switch.vue';
import AccountMenuCard from '../components/AccountMenuCard.vue';
import SiteMenuCard from '../components/SiteMenuCard.vue';
import TabBarCard from '../components/TabBarCard.vue';
import TabEditor from '../components/TabEditor.vue';
import SectionCard from '../ui/SectionCard.vue';
import { useScreenForm } from '../composables/useSettingsScreen';
import { useQueryParam } from '../composables/useQueryState';
import { adminApi } from '../api';
import { ApiError } from '@/shared/api/client';
import { registerIconData } from '@/shared/icons/registry';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useAppStore } from '../stores/app';
import type { Endpoint, Tab, TabsPayload } from '../types';

const toasts = useToasts();
const store = useAppStore();
const tabs = ref<Tab[]>([]);
const saved = ref('');
const endpoints = ref<Endpoint[]>([]);
const countSources = ref<{ value: string; label: string }[]>([]);
const conditions = ref<{ value: string; label: string }[]>([]);
const loading = ref(true);
const saving = ref(false);
// The open editor is in the URL: `&edit=<tab id>` for a tab, `&add=content|heading` for a new one.
const editId = useQueryParam('edit');
const addType = useQueryParam<'content' | 'heading'>('add', { values: ['content', 'heading'] });
const editing = computed(() => (editId.value ? (tabs.value.find((tab) => tab.id === editId.value) ?? null) : null));
const newType = computed<Tab['type']>(() => addType.value || 'content');
const editorOpen = computed({
  get: () => !loading.value && (editing.value !== null || addType.value !== ''),
  set: (value: boolean) => {
    if (!value) {
      editId.value = '';
      addType.value = '';
    }
  },
});
const removing = ref<Tab | null>(null);
const dragIndex = ref<number | null>(null);

const dirty = computed(() => JSON.stringify(tabs.value) !== saved.value);
const typeLabels = computed(() => ({
  endpoint: __('Endpoint'),
  content: __('Content'),
  link: __('Link'),
  heading: __('Group title'),
  sections: __('Blocks'),
}));

const labelOf = (id: string) => tabs.value.find((tab) => tab.id === id)?.label ?? id;
const sourceLabel = (key: string) => countSources.value.find((source) => source.value === key)?.label ?? key;

/** An endpoint tab whose plugin is no longer active: customers don't see it. */
const unavailable = (tab: Tab) => tab.type === 'endpoint' && !endpoints.value.some((endpoint) => endpoint.key === tab.endpoint);

/** Address of a tab inside My Account: WooCommerce and third-party endpoints use their current slug. */
function pathOf(tab: Tab): string {
  if (tab.type === 'link') {
    return tab.url;
  }

  if (tab.endpoint === 'dashboard') {
    return '/';
  }

  if (tab.type !== 'endpoint') {
    return `/${tab.id}`;
  }

  return `/${tab.slug ?? endpoints.value.find((endpoint) => endpoint.key === tab.endpoint)?.slug ?? tab.endpoint}`;
}

function apply(payload: TabsPayload): void {
  registerIconData(payload.icons);
  tabs.value = payload.tabs;
  saved.value = JSON.stringify(payload.tabs);
  endpoints.value = payload.endpoints;
  countSources.value = payload.count_sources ?? [];
  conditions.value = payload.conditions ?? [];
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

function edit(tab: Tab | null, type: 'content' | 'heading' = 'content'): void {
  editId.value = tab?.id ?? '';
  addType.value = tab ? '' : type;
}

/** Removing a tab moves its submenu items up to the top level. */
function remove(id: string): void {
  tabs.value = tabs.value.filter((tab) => tab.id !== id).map((tab) => (tab.parent === id ? { ...tab, parent: '' } : tab));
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
    const payload = await adminApi.saveTabs(tabs.value);

    apply(payload);
    store.syncUnmappedIcons(payload.tabs);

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
    <SectionCard plain :title="__('Navigation tabs')" :description="__('Drag to reorder. WooCommerce tabs can be hidden but not removed.')">
      <template #actions>
        <div class="ag:flex ag:flex-wrap ag:gap-2">
          <Button icon="plus" size="sm" variant="outline" @click="edit(null, 'heading')">{{ __('Add group title') }}</Button>
          <Button icon="plus" size="sm" @click="edit(null)">{{ __('Add tab') }}</Button>
        </div>
      </template>

      <div v-if="loading" class="ag:grid ag:gap-2"><Skeleton v-for="n in 6" :key="n" height="3rem" /></div>
      <ul v-else class="ag:divide-y ag:divide-slate-100 ag:overflow-hidden ag:rounded-lg ag:border ag:border-slate-200">
        <li
          v-for="(tab, index) in tabs"
          :key="tab.id"
          draggable="true"
          :class="[
            'ag:flex ag:flex-wrap ag:items-center ag:gap-3 ag:px-4 ag:py-3 ag:transition-colors ag:@3xl:flex-nowrap ag:@3xl:px-5',
            tab.type === 'heading' ? 'ag:bg-shell-50' : 'ag:bg-white',
            tab.parent ? 'ag:pl-10 ag:@3xl:pl-14' : '',
            dragIndex === index ? 'ag:bg-primary-50' : 'ag:hover:bg-shell-50',
            tab.enabled ? '' : 'ag:opacity-60',
          ]"
          @dragstart="dragIndex = index"
          @dragover.prevent
          @drop.prevent="onDrop(index)"
          @dragend="dragIndex = null"
        >
          <span class="ag:cursor-grab ag:text-muted" aria-hidden="true"><Icon icon="menu" :size="18" /></span>
          <span v-if="tab.type !== 'heading'" class="ag:flex ag:size-10 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-lg ag:bg-primary-50 ag:text-primary-700">
            <Icon v-if="!Array.isArray(tab.icon)" :icon="tab.icon" :size="20" />
          </span>
          <div class="ag:min-w-0 ag:flex-1">
            <p :class="['ag:flex ag:flex-wrap ag:items-center ag:gap-2 ag:font-semibold', tab.type === 'heading' ? 'ag:text-xs ag:uppercase ag:tracking-wider ag:text-slate-500' : 'ag:text-[15px] ag:text-slate-800']">
              {{ tab.label }}
              <Badge>{{ typeLabels[tab.type] }}</Badge>
              <Badge v-if="tab.parent" tone="neutral">{{ __('Inside') }}: {{ labelOf(tab.parent) }}</Badge>
              <Badge v-if="tab.badge" tone="info">{{ tab.badge }}</Badge>
              <Badge v-if="tab.count" tone="neutral">{{ __('Counter') }}: {{ sourceLabel(tab.count) }}</Badge>
              <Badge v-if="tab.condition" tone="warning">{{ __('Conditional') }}</Badge>
              <Badge v-if="tab.native" tone="info">WooCommerce</Badge>
              <Badge v-if="unavailable(tab)" tone="warning">{{ __('Unavailable') }}</Badge>
              <Badge v-if="tab.legacy_icon" tone="warning">{{ __('Review icon') }}</Badge>
              <Badge v-if="tab.roles.length" tone="neutral">{{ tab.roles.length }} {{ __('roles') }}</Badge>
            </p>
            <p v-if="tab.type === 'heading'" class="ag:truncate ag:text-xs ag:text-muted">{{ __('The tabs below, up to the next group title, form this group.') }}</p>
            <p v-else class="ag:truncate ag:text-xs ag:text-muted">{{ pathOf(tab) }}</p>
          </div>
          <div class="ag:flex ag:items-center ag:gap-1">
            <IconButton icon="chevron-left" class="ag:rotate-90" :label="__('Move up')" size="sm" :disabled="index === 0" @click="move(index, index - 1)" />
            <IconButton icon="chevron-right" class="ag:rotate-90" :label="__('Move down')" size="sm" :disabled="index === tabs.length - 1" @click="move(index, index + 1)" />
            <Switch v-model="tab.enabled" :label="__('Visible')" class="ag:mx-2" />
            <IconButton icon="edit" :label="__('Edit')" size="sm" @click="edit(tab)" />
            <IconButton v-if="!tab.native && !tab.module" icon="trash" :label="__('Remove')" size="sm" @click="removing = tab" />
          </div>
        </li>
      </ul>

    </SectionCard>

    <AccountMenuCard :tabs="tabs" :loading="loading" class="ag:mt-6" />
    <TabBarCard :tabs="tabs" :loading="loading" class="ag:mt-6" />
    <SiteMenuCard class="ag:mt-6" />

    <TabEditor
      v-model:open="editorOpen"
      :tab="editing"
      :type="newType"
      :tabs="tabs"
      :endpoints="endpoints"
      :count-sources="countSources"
      :conditions="conditions"
      @save="onSave"
    />

    <ConfirmDialog
      :open="removing !== null"
      :title="__('Remove this tab?')"
      :message="removing?.label"
      danger
      :confirm-label="__('Remove')"
      @update:open="!$event && (removing = null)"
      @confirm="remove(removing?.id ?? ''); removing = null"
    />
  </div>
</template>
