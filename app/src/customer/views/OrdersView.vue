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
import { statusIcon } from '@/shared/commerce';
import type { TableColumn } from '@/shared/ui/AgTable.vue';
import ItemNodes from '../components/ItemNodes.vue';
import ViewSections from '../components/ViewSections.vue';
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

/**
 * Tabs after "All": the groups of statuses the server sends (Features → Order statuses, filter
 * `Account_Genius/Orders/Status_Groups`), so statuses of plugins ("Shipped") land in a tab. Core tabs
 * come without a label and are translated here.
 */
const groupLabels = computed<Record<string, string>>(() => ({ open: __('In progress'), completed: __('Completed'), closed: __('Cancelled') }));
const statusGroups = computed(
  () =>
    session.boot.order_groups ?? [
      { id: 'open', label: '', statuses: ['pending', 'failed', 'on-hold', 'processing'] },
      { id: 'completed', label: '', statuses: ['completed'] },
      { id: 'closed', label: '', statuses: ['cancelled', 'refunded'] },
    ],
);
const groups = computed<Record<string, string>>(() => ({ '': '', ...Object.fromEntries(statusGroups.value.map((group) => [group.id, group.statuses.join(',')])) }));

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
  const result = await customerApi.orders(target, groups.value[query.value.tab] ?? '', PER_PAGE, { search: query.value.search, period: query.value.period, order: query.value.order });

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

    counts.value = { '': result.total, ...Object.fromEntries(statusGroups.value.map((group) => [group.id, sum(group.statuses.join(','))])) };
  })
  .catch(() => {
    // The tabs work without their counts.
  });

const tabs = computed(() => [
  { value: '', label: __('All'), badge: counts.value[''] },
  ...statusGroups.value.map((group) => ({ value: group.id, label: group.label || groupLabels.value[group.id] || group.id, badge: counts.value[group.id] })),
]);

const tab = computed({ get: () => query.value.tab, set: (value: string) => setFilter('tab', value) });
const period = computed({ get: () => query.value.period, set: (value: string) => setFilter('period', value) });
const order = computed({ get: () => query.value.order, set: (value: string) => setFilter('order', value === 'desc' ? '' : value) });

const filtered = computed(() => Boolean(query.value.tab || query.value.search || query.value.period));
const layout = computed(() => session.layout.orders_layout ?? 'rows');
const viewPath = (order: OrderSummary) => session.endpointPath('view-order', order.id);

/** Sections and table columns after the plugins' changes (`Account_Genius/Ui/View/orders`). */
const manifest = computed(() => session.boot.ui?.views.orders ?? null);

const columnLabels = computed<Record<string, string>>(() => ({ number: __('Order'), date: __('Date'), status: __('Status'), total: __('Total'), actions: __('Actions') }));

const columns = computed<TableColumn[]>(() => {
  const list = manifest.value?.columns ?? [{ key: 'number' }, { key: 'date' }, { key: 'status' }, { key: 'total', align: 'right' as const }, { key: 'actions', align: 'right' as const }];

  return list.map((column) => ({
    key: column.key,
    label: column.label || columnLabels.value[column.key] || column.key,
    align: column.align,
    srOnly: column.key === 'actions' && !column.label,
  }));
});

const customColumns = computed(() => (manifest.value?.columns ?? []).filter((column) => column.custom).map((column) => column.key));
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-5" data-ag-view="orders">
    <AgPageHeader :title="__('Orders')" />

    <ViewSections view="orders" :manifest="manifest" :data="items" @reload="load">
      <template #layout="{ area, has }">
        <div v-if="has('top')" class="ag:flex ag:flex-col ag:gap-3">
          <component :is="area('top')" />
        </div>
        <component :is="area('main')" />
      </template>

      <template #tabs>
        <AgTabs v-model="tab" :tabs="tabs" :label="__('Orders')" />
      </template>

      <template #filters>
        <div class="ag:grid ag:grid-cols-2 ag:gap-2 ag:@xl:grid-cols-[minmax(0,1fr)_11rem_11rem]" role="search">
          <AgInput
            class="ag:col-span-2 ag:@xl:col-span-1" v-model="searchText" type="search" icon="search" size="sm" :placeholder="__('Search by number or product')" :aria-label="__('Search orders')" />
          <AgSelect
            v-model="period"
            size="sm"
            :aria-label="__('Period')"
            :options="[
              { value: '', label: __('Any date') },
              { value: '30d', label: __('Last 30 days') },
              { value: '90d', label: __('Last 3 months') },
              { value: '1y', label: __('Last 12 months') },
            ]"
          />
          <AgSelect
            v-model="order"
            size="sm"
            :aria-label="__('Sort')"
            :options="[
              { value: 'desc', label: __('Newest first') },
              { value: 'asc', label: __('Oldest first') },
            ]"
          />
        </div>
      </template>

      <template #list>
        <ViewState :loading="loading" :error="error" @retry="load">
          <AgEmptyState
            v-if="items.length === 0"
            icon="cart"
            :title="__('No orders found')"
            :description="filtered ? __('Try other filters.') : __('Orders you place appear here.')"
          >
            <AgButton v-if="filtered" variant="outline" size="sm" @click="router.push(session.endpointPath('orders'))">{{ __('Clear filters') }}</AgButton>
            <AgButton v-else :href="session.boot.urls.shop" size="sm">{{ __('Browse products') }}</AgButton>
          </AgEmptyState>

          <template v-else>
            <div v-if="layout === 'rows'" class="ag:flex ag:flex-col ag:gap-3">
              <AgOrderRow v-for="item in items" :key="item.id" :order="item" :to="viewPath(item)">
                <template v-if="item.ui?.meta" #meta><ItemNodes :payload="item.ui.meta" @reload="load" /></template>
              </AgOrderRow>
            </div>

            <div v-else-if="layout === 'cards'" class="ag:flex ag:flex-col ag:gap-3">
              <AgOrderCard v-for="item in items" :key="item.id" :order="item" :to="viewPath(item)">
                <template v-if="item.ui?.meta" #tags><ItemNodes :payload="item.ui.meta" @reload="load" /></template>
              </AgOrderCard>
            </div>

            <AgCard v-else flush>
              <AgTable :caption="__('Orders')" :columns="columns" :rows="items" row-key="id">
                <template #cell-number="{ row }">
                  <AgLink :to="viewPath(row)" class="ag:font-medium">#{{ row.number }}</AgLink>
                  <span v-if="row.ui?.meta" class="ag:mt-1 ag:flex ag:flex-wrap ag:gap-1"><ItemNodes :payload="row.ui.meta" @reload="load" /></span>
                </template>
                <template #cell-date="{ row }">{{ row.date?.formatted }}</template>
                <template #cell-status="{ row }"><AgBadge :tone="row.status.tone" :icon="statusIcon(row.status)">{{ row.status.label }}</AgBadge></template>
                <template #cell-total="{ row }">
                  <span class="ag:font-medium">{{ row.total.formatted }}</span>
                  <span class="ag:block ag:text-xs ag:text-muted">{{ sprintf(__('%d items'), row.item_count) }}</span>
                </template>
                <template #cell-actions="{ row }">
                  <div class="ag:flex ag:flex-wrap ag:justify-end ag:gap-2">
                    <AgButton v-for="action in row.actions.filter((entry: { id: string }) => entry.id === 'pay')" :key="action.id" :href="action.url" size="sm">{{ action.label }}</AgButton>
                    <AgButton :to="viewPath(row)" size="sm" variant="outline">{{ __('View') }}</AgButton>
                  </div>
                </template>
                <!-- Columns plugins added (View_Manifest::add_column()): each row brings its cell. -->
                <template v-for="column in customColumns" :key="column" #[`cell-${column}`]="{ row }">
                  <ItemNodes :payload="row.ui?.cells?.[column]" @reload="load" />
                </template>
              </AgTable>
            </AgCard>

            <AgLoadMore v-if="loadMore" :shown="items.length" :total="total" :loading="loadingMore" :label="__('Load more orders')" @more="more" />
            <AgPagination v-else :model-value="page" :total-pages="totalPages" @update:model-value="goToPage" />
          </template>
        </ViewState>
      </template>
    </ViewSections>
  </div>
</template>
