<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import Skeleton from '@/shared/ui/Skeleton.vue';
import MenuItemsEditor from './MenuItemsEditor.vue';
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

const toasts = useToasts();
const fetching = ref(true);
const selected = ref<string[]>([]);
const saved = ref('');

const dirty = computed(() => !fetching.value && JSON.stringify(selected.value) !== saved.value);
const menuTabs = computed(() => props.tabs.filter((tab) => tab.type !== 'heading'));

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
    <div v-if="fetching || loading" class="ag:grid ag:gap-2"><Skeleton v-for="n in 4" :key="n" height="3rem" /></div>
    <MenuItemsEditor v-else v-model="selected" :tabs="menuTabs" pinned-last="customer-logout" action="account-menu-item" component="account-menu-editor" />
  </SectionCard>
</template>
