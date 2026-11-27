<script setup lang="ts">
import { computed, ref, shallowRef, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgLink from '@/shared/ui/AgLink.vue';
import AgLoadMore from '@/shared/ui/AgLoadMore.vue';
import AgOrderCard from '@/shared/ui/AgOrderCard.vue';
import AgOrderRow from '@/shared/ui/AgOrderRow.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgPagination from '@/shared/ui/AgPagination.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgTable from '@/shared/ui/AgTable.vue';
import AgTabs from '@/shared/ui/AgTabs.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { __, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';
import type { OrderSummary } from '../types';

/**
 * Orders: status tabs with counts, search (number or product), period and sort, shown as rows, cards
 * or a table (layout option `orders_layout`) with page links or "Load more" (`list_pagination`). The
 * filters live in the URL query, so a filtered list can be bookmarked and the back button restores it.
 */
const session = useSession();
const route = useRoute();
const router = useRouter();

const PER_PAGE = 10;

/** Tabs group the WooCommerce statuses. */
const groups: Record<string, string> = {
  '': '',
  open: 'pending,failed,on-hold,processing',
  completed: 'completed',
  closed: 'cancelled,refunded',
};

const query = computed(() => ({
  tab: String(route.query.tab ?? ''),
  search: String(route.query.q ?? ''),
  period: String(route.query.period ?? ''),
  order: String(route.query.order ?? 'desc'),
}));

const page = computed(() => Number(route.params.page || 1));
const loadMore = computed(() => session.layout.list_pagination !== 'pages');

/** Change one filter (back to the first page). */
function setFilter(key: 'tab' | 'q' | 'period' | 'order', value: string): void {
  const next = { ...route.query, [key]: value || undefined };

  void router.push({ path: session.endpointPath('orders'), query: next });
}

const searchText = ref(query.value.search);
let searchTimer = 0;

watch(searchText, (value) => {
  window.clearTimeout(searchTimer);
  searchTimer = window.setTimeout(() => value.trim() !== query.value.search && setFilter('q', value.trim()), 350);
});

watch(() => query.value.search, (value) => value !== searchText.value.trim() && (searchText.value = value));

// Loading: the first page of the current filters, then appended pages ("Load more") or the routed page.
const items = shallowRef<OrderSummary[]>([]);
const total = ref(0);
const totalPages = ref(1);
const loading = ref(true);
const loadingMore = ref(false);
const error = ref('');
let loaded = 1;

async function fetchPage(target: number): Promise<{ items: OrderSummary[]; total: number; totalPages: number }> {
  const result = await customerApi.orders(target, groups[query.value.tab] ?? '', PER_PAGE, { search: query.value.search, period: query.value.period, order: query.value.order });

  return result;
}

async function load(): Promise<void> {
  loading.value = true;
  error.value = '';

  try {
    const result = await fetchPage(loadMore.value ? 1 : page.value);

    items.value = result.items;
    total.value = result.total;
    totalPages.value = result.totalPages;
    loaded = 1;
  } catch (reason) {
    error.value = reason instanceof Error ? reason.message : String(reason);
  } finally {
    loading.value = false;
  }
}

async function more(): Promise<void> {
  loadingMore.value = true;

  try {
    const result = await fetchPage(loaded + 1);

    items.value = [...items.value, ...result.items];
    loaded += 1;
  } catch (reason) {
    error.value = reason instanceof Error ? reason.message : String(reason);
  } finally {
    loadingMore.value = false;
  }
}

watch([query, page], load, { immediate: true });

function goToPage(value: number): void {
  void router.push({ path: value > 1 ? session.endpointPath('orders', value) : session.endpointPath('orders'), query: route.query });
}

// Tab counts.
const counts = ref<Record<string, number>>({});

customerApi
  .orderStatuses()
  .then((result) => {
    const byKey = Object.fromEntries(result.statuses.map((status) => [status.key, status.count]));
    const sum = (keys: string) => keys.split(',').reduce((carry, key) => carry + (byKey[key] ?? 0), 0);

    counts.value = { '': result.total, open: sum(groups.open), completed: sum(groups.completed), closed: sum(groups.closed) };
  })
  .catch(() => {
    // The tabs work without their counts.
  });

const tabs = computed(() => [
  { value: '', label: __('All', 'wc-account-genius'), badge: counts.value[''] },
  { value: 'open', label: __('In progress', 'wc-account-genius'), badge: counts.value.open },
  { value: 'completed', label: __('Completed', 'wc-account-genius'), badge: counts.value.completed },
  { value: 'closed', label: __('Cancelled', 'wc-account-genius'), badge: counts.value.closed },
]);

const tab = computed({ get: () => query.value.tab, set: (value: string) => setFilter('tab', value) });
const period = computed({ get: () => query.value.period, set: (value: string) => setFilter('period', value) });
const order = computed({ get: () => query.value.order, set: (value: string) => setFilter('order', value === 'desc' ? '' : value) });

const filtered = computed(() => Boolean(query.value.tab || query.value.search || query.value.period));
const layout = computed(() => session.layout.orders_layout ?? 'rows');
const viewPath = (order: OrderSummary) => session.endpointPath('view-order', order.id);
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-5" data-ag-view="orders">
    <AgPageHeader :title="__('Orders', 'wc-account-genius')" />

    <div class="ag:flex ag:flex-col ag:gap-3">
      <AgTabs v-model="tab" :tabs="tabs" />
      <div class="ag:grid ag:grid-cols-2 ag:gap-2 ag:@xl:grid-cols-[minmax(0,1fr)_11rem_11rem]" role="search">
        <AgInput
          class="ag:col-span-2 ag:@xl:col-span-1" v-model="searchText" type="search" icon="search" size="sm" :placeholder="__('Search by number or product', 'wc-account-genius')" :aria-label="__('Search orders', 'wc-account-genius')" />
        <AgSelect
          v-model="period"
          size="sm"
          :aria-label="__('Period', 'wc-account-genius')"
          :options="[
            { value: '', label: __('Any date', 'wc-account-genius') },
            { value: '30d', label: __('Last 30 days', 'wc-account-genius') },
            { value: '90d', label: __('Last 3 months', 'wc-account-genius') },
            { value: '1y', label: __('Last 12 months', 'wc-account-genius') },
          ]"
        />
        <AgSelect
          v-model="order"
          size="sm"
          :aria-label="__('Sort', 'wc-account-genius')"
          :options="[
            { value: 'desc', label: __('Newest first', 'wc-account-genius') },
            { value: 'asc', label: __('Oldest first', 'wc-account-genius') },
          ]"
        />
      </div>
    </div>

    <ViewState :loading="loading" :error="error" @retry="load">
      <AgEmptyState
        v-if="items.length === 0"
        icon="cart"
        :title="__('No orders found', 'wc-account-genius')"
        :description="filtered ? __('Try other filters.', 'wc-account-genius') : __('Orders you place appear here.', 'wc-account-genius')"
      >
        <AgButton v-if="filtered" variant="outline" size="sm" @click="router.push(session.endpointPath('orders'))">{{ __('Clear filters', 'wc-account-genius') }}</AgButton>
        <AgButton v-else :href="session.boot.urls.shop" size="sm">{{ __('Browse products', 'wc-account-genius') }}</AgButton>
      </AgEmptyState>

      <template v-else>
        <div v-if="layout === 'rows'" class="ag:flex ag:flex-col ag:gap-3">
          <AgOrderRow v-for="item in items" :key="item.id" :order="item" :to="viewPath(item)" />
        </div>

        <div v-else-if="layout === 'cards'" class="ag:flex ag:flex-col ag:gap-3">
          <AgOrderCard v-for="item in items" :key="item.id" :order="item" :to="viewPath(item)" />
        </div>

        <AgCard v-else flush>
          <AgTable
            :caption="__('Orders', 'wc-account-genius')"
            :columns="[
              { key: 'number', label: __('Order', 'wc-account-genius') },
              { key: 'date', label: __('Date', 'wc-account-genius') },
              { key: 'status', label: __('Status', 'wc-account-genius') },
              { key: 'total', label: __('Total', 'wc-account-genius'), align: 'right' },
              { key: 'actions', label: __('Actions', 'wc-account-genius'), align: 'right', srOnly: true },
            ]"
            :rows="items"
            row-key="id"
          >
            <template #cell-number="{ row }">
              <AgLink :to="viewPath(row)" class="ag:font-medium">#{{ row.number }}</AgLink>
            </template>
            <template #cell-date="{ row }">{{ row.date?.formatted }}</template>
            <template #cell-status="{ row }"><AgBadge :tone="row.status.tone">{{ row.status.label }}</AgBadge></template>
            <template #cell-total="{ row }">
              <span class="ag:font-medium">{{ row.total.formatted }}</span>
              <span class="ag:block ag:text-xs ag:text-muted">{{ sprintf(__('%d items', 'wc-account-genius'), row.item_count) }}</span>
            </template>
            <template #cell-actions="{ row }">
              <div class="ag:flex ag:flex-wrap ag:justify-end ag:gap-2">
                <AgButton v-for="action in row.actions.filter((entry: { id: string }) => entry.id === 'pay')" :key="action.id" :href="action.url" size="sm">{{ action.label }}</AgButton>
                <AgButton :to="viewPath(row)" size="sm" variant="outline">{{ __('View', 'wc-account-genius') }}</AgButton>
              </div>
            </template>
          </AgTable>
        </AgCard>

        <AgLoadMore v-if="loadMore" :shown="items.length" :total="total" :loading="loadingMore" :label="__('Load more orders', 'wc-account-genius')" @more="more" />
        <AgPagination v-else :model-value="page" :total-pages="totalPages" @update:model-value="goToPage" />
      </template>
    </ViewState>
  </div>
</template>
