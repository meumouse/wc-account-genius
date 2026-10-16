<script setup lang="ts">
import { computed } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgOrderCard from '@/shared/ui/AgOrderCard.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import AgStatTile from '@/shared/ui/AgStatTile.vue';
import { customerApi } from '../api';
import { extraWidgets } from '../extensions';
import { useNavigation } from '../composables/useNavigation';
import { useResource } from '@/shared/composables/useResource';
import type { IconRef } from '@/shared/icons/types';
import { __ } from '@/shared/i18n';
import { useSession } from '../stores/session';

const session = useSession();
const { items } = useNavigation();
const { data, loading } = useResource(() => customerApi.dashboard());

const settings = computed(() => session.settings('dashboard') as { welcome_title?: string; welcome_text?: string; shortcuts?: { label: string; url: string; icon: IconRef | [] }[] });
const widgets = computed(() => session.layout.dashboard_widgets);
const name = computed(() => session.user?.first_name || session.user?.display_name || '');
const title = computed(() => (settings.value.welcome_title || __('Hello, {name}', 'wc-account-genius')).replace('{name}', name.value));

/** Configured shortcuts, or the first navigation tabs after the dashboard. */
const shortcuts = computed(() => {
  const configured = settings.value.shortcuts ?? [];

  if (configured.length) {
    return configured.map((shortcut, index) => ({ id: `shortcut-${index}`, label: shortcut.label, href: shortcut.url, to: undefined, icon: Array.isArray(shortcut.icon) ? null : shortcut.icon }));
  }

  return items.value.filter((item) => item.id !== 'dashboard' && item.id !== 'customer-logout').slice(0, 4);
});
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="dashboard">
    <template v-for="widget in widgets" :key="widget">
      <AgCard v-if="widget === 'welcome'" data-ag-widget="welcome">
        <h1 class="ag:text-2xl ag:leading-tight ag:text-(--ag-heading-color) ag:[font-weight:var(--ag-heading-weight)]">{{ title }}</h1>
        <p class="ag:mt-2 ag:whitespace-pre-line ag:text-muted">
          {{ settings.welcome_text || __('From your account dashboard you can view your recent orders, manage your addresses and edit your password and account details.', 'wc-account-genius') }}
        </p>
      </AgCard>

      <div v-else-if="widget === 'stats'" class="ag:grid ag:gap-4 ag:@2xl:grid-cols-3" data-ag-widget="stats">
        <template v-if="loading || !data"><AgSkeleton v-for="n in 3" :key="n" height="5rem" rounded="card" /></template>
        <template v-else>
          <AgStatTile :label="__('Orders', 'wc-account-genius')" :value="data.stats.orders" icon="cart" />
          <AgStatTile :label="__('Total spent', 'wc-account-genius')" :value="data.stats.total_spent.formatted" icon="receipt" />
          <AgStatTile :label="__('Downloads', 'wc-account-genius')" :value="data.stats.downloads" icon="arrow-in-down-square-half" />
        </template>
      </div>

      <AgCard v-else-if="widget === 'recent_orders'" :title="__('Recent orders', 'wc-account-genius')" data-ag-widget="recent-orders">
        <template #actions>
          <AgButton :to="session.endpointPath('orders')" variant="ghost" size="sm" icon-end="chevron-right">{{ __('View all', 'wc-account-genius') }}</AgButton>
        </template>
        <div v-if="loading || !data" class="ag:flex ag:flex-col ag:gap-3"><AgSkeleton v-for="n in 2" :key="n" height="4.5rem" rounded="card" /></div>
        <AgEmptyState v-else-if="data.recent_orders.length === 0" icon="cart" :title="__('No orders yet', 'wc-account-genius')">
          <AgButton :href="session.boot.urls.shop" size="sm">{{ __('Browse products', 'wc-account-genius') }}</AgButton>
        </AgEmptyState>
        <div v-else class="ag:flex ag:flex-col ag:gap-3">
          <AgOrderCard v-for="order in data.recent_orders" :key="order.id" :order="order" :to="session.endpointPath('view-order', order.id)" />
        </div>
      </AgCard>

      <AgCard v-else-if="widget === 'shortcuts' && shortcuts.length" :title="__('Shortcuts', 'wc-account-genius')" data-ag-widget="shortcuts">
        <div class="ag:grid ag:grid-cols-2 ag:gap-3 ag:@2xl:grid-cols-4">
          <component
            :is="shortcut.to ? 'router-link' : 'a'"
            v-for="shortcut in shortcuts"
            :key="shortcut.id"
            v-bind="shortcut.to ? { to: shortcut.to } : { href: shortcut.href }"
            class="ag:flex ag:flex-col ag:items-center ag:gap-2 ag:rounded-control ag:border ag:border-border ag:p-4 ag:text-center ag:text-sm ag:text-text ag:transition-colors ag:hover:border-primary ag:hover:text-primary"
          >
            <AgIcon :icon="shortcut.icon ?? 'extension'" :size="26" />
            {{ shortcut.label }}
          </component>
        </div>
      </AgCard>

      <component :is="extraWidgets[widget]" v-else-if="extraWidgets[widget]" :data-ag-widget="widget" />
    </template>
  </div>
</template>
