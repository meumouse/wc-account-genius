<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import Badge from '@/shared/ui/Badge.vue';
import Button from '@/shared/ui/Button.vue';
import Skeleton from '@/shared/ui/Skeleton.vue';
import MenuItemsEditor from './MenuItemsEditor.vue';
import SectionCard from '../ui/SectionCard.vue';
import { useScreenForm } from '../composables/useSettingsScreen';
import { adminApi } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import type { Tab } from '../types';

/**
 * Buttons of the phone tab bar (shell/AppTabBar): up to four screens, then "More", which always
 * comes last. Stored in the layout option `tab_bar` (ids of navigation tabs, in order); empty means
 * automatic: the first screens of the navigation, following its order. The layout save merges, so
 * only that key is sent.
 */
const props = defineProps<{ tabs: Tab[]; loading: boolean }>();

const MAX = 4;
const LOGOUT = 'customer-logout';

const toasts = useToasts();
const fetching = ref(true);
const custom = ref(false);
const selected = ref<string[]>([]);
const saved = ref('');

/** Tabs that can be a button: screens of the panel, not group titles, external links or "Log out". */
const barTabs = computed(() => props.tabs.filter((tab) => tab.type !== 'heading' && tab.type !== 'link' && tab.id !== LOGOUT));

/** What the bar shows when automatic (as AppTabBar picks them): top-level screens without a submenu. */
const automatic = computed(() => {
  const parents = new Set(props.tabs.map((tab) => tab.parent).filter(Boolean));

  return barTabs.value.filter((tab) => tab.enabled && !tab.parent && !parents.has(tab.id)).slice(0, MAX).map((tab) => tab.id);
});

const buttons = computed({
  get: () => (custom.value ? selected.value : automatic.value),
  set: (value: string[]) => {
    custom.value = true;
    selected.value = value;
  },
});

const stored = () => (custom.value ? selected.value : []);
const dirty = computed(() => !fetching.value && JSON.stringify(stored()) !== saved.value);

onMounted(async () => {
  try {
    const appearance = await adminApi.appearance();
    const value = (appearance.values.layout as Record<string, unknown>).tab_bar;

    selected.value = Array.isArray(value) ? value.map(String) : [];
    custom.value = selected.value.length > 0;
    saved.value = JSON.stringify(stored());
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    fetching.value = false;
  }
});

function useNavigationOrder(): void {
  custom.value = false;
  selected.value = [];
}

async function save(): Promise<boolean> {
  try {
    await adminApi.saveAppearance({ layout: { tab_bar: stored() } });
    saved.value = JSON.stringify(stored());

    return true;
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));

    return false;
  }
}

function discard(): void {
  selected.value = JSON.parse(saved.value);
  custom.value = selected.value.length > 0;
}

useScreenForm({ dirty, save, discard });
</script>

<template>
  <SectionCard
    plain
    :title="__('Bottom bar on phones')"
    :description="__('Choose up to four screens for the bar at the bottom of the panel on phones, in the order they show. \'More\' always comes last and opens the whole navigation. Customers only see the screens they can open.')"
  >
    <template #title-extra>
      <Badge v-if="!fetching" :tone="custom ? 'info' : 'neutral'">{{ custom ? __('Custom') : __('Navigation order') }}</Badge>
    </template>
    <template v-if="custom && !fetching" #actions>
      <Button variant="ghost" size="sm" icon="undo" data-ag-action="tab-bar-automatic" @click="useNavigationOrder">{{ __('Follow the navigation order') }}</Button>
    </template>
    <div v-if="fetching || loading" class="ag:grid ag:gap-2"><Skeleton v-for="n in 4" :key="n" height="3rem" /></div>
    <MenuItemsEditor v-else v-model="buttons" :tabs="barTabs" :max="MAX" :min="1" action="tab-bar-item" component="tab-bar-editor" />
  </SectionCard>
</template>
