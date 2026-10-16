<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgLink from '@/shared/ui/AgLink.vue';
import AgOrderCard from '@/shared/ui/AgOrderCard.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgPagination from '@/shared/ui/AgPagination.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgTable from '@/shared/ui/AgTable.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';
import { __, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';

const session = useSession();
const route = useRoute();
const router = useRouter();
const status = ref('');

const page = computed({
  get: () => Number(route.params.page || 1),
  set: (value: number) => router.push(value > 1 ? session.endpointPath('orders', value) : session.endpointPath('orders')),
});

const { data, loading, error, reload } = useResource(() => customerApi.orders(page.value, status.value), [page, status]);

// A new filter starts at the first page.
watch(status, () => {
  if (page.value > 1) {
    page.value = 1;
  }
});

const statuses = [
  { value: '', label: __('All statuses', 'wc-account-genius') },
  { value: 'processing', label: __('Processing', 'wc-account-genius') },
  { value: 'on-hold', label: __('On hold', 'wc-account-genius') },
  { value: 'pending', label: __('Pending payment', 'wc-account-genius') },
  { value: 'completed', label: __('Completed', 'wc-account-genius') },
  { value: 'cancelled', label: __('Cancelled', 'wc-account-genius') },
  { value: 'refunded', label: __('Refunded', 'wc-account-genius') },
];
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="orders">
    <AgPageHeader :title="__('Orders', 'wc-account-genius')">
      <template #actions>
        <div class="ag:w-48"><AgSelect v-model="status" :options="statuses" size="sm" /></div>
      </template>
    </AgPageHeader>

    <ViewState :loading="loading" :error="error" @retry="reload">
      <AgEmptyState v-if="data && data.items.length === 0" icon="cart" :title="__('No orders found', 'wc-account-genius')" :description="status ? __('Try another status.', 'wc-account-genius') : ''">
        <AgButton :href="session.boot.urls.shop" size="sm">{{ __('Browse products', 'wc-account-genius') }}</AgButton>
      </AgEmptyState>

      <template v-else-if="data">
        <div v-if="session.layout.orders_layout === 'cards'" class="ag:flex ag:flex-col ag:gap-3">
          <AgOrderCard v-for="order in data.items" :key="order.id" :order="order" :to="session.endpointPath('view-order', order.id)" />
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
            :rows="data.items"
            row-key="id"
          >
            <template #cell-number="{ row }">
              <AgLink :to="session.endpointPath('view-order', row.id)" class="ag:font-medium">#{{ row.number }}</AgLink>
            </template>
            <template #cell-date="{ row }">{{ row.date?.formatted }}</template>
            <template #cell-status="{ row }"><AgBadge :tone="row.status.tone">{{ row.status.label }}</AgBadge></template>
            <template #cell-total="{ row }">
              <span class="ag:font-medium">{{ row.total.formatted }}</span>
              <span class="ag:block ag:text-xs ag:text-muted">{{ sprintf(__('%d items', 'wc-account-genius'), row.item_count) }}</span>
            </template>
            <template #cell-actions="{ row }">
              <div class="ag:flex ag:flex-wrap ag:justify-end ag:gap-2">
                <AgButton v-for="action in row.actions.filter((item) => item.id === 'pay')" :key="action.id" :href="action.url" size="sm">{{ action.label }}</AgButton>
                <AgButton :to="session.endpointPath('view-order', row.id)" size="sm" variant="outline">{{ __('View', 'wc-account-genius') }}</AgButton>
              </div>
            </template>
          </AgTable>
        </AgCard>

        <AgPagination v-model="page" :total-pages="data.totalPages" />
      </template>
    </ViewState>
  </div>
</template>
