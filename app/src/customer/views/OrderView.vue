<script setup lang="ts">
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import Badge from '@/shared/ui/Badge.vue';
import Button from '@/shared/ui/Button.vue';
import Card from '@/shared/ui/Card.vue';
import AddressCard from '@/shared/ui/AddressCard.vue';
import CopyValue from '@/shared/ui/CopyValue.vue';
import DownloadItem from '@/shared/ui/DownloadItem.vue';
import InvoiceItem from '@/shared/ui/InvoiceItem.vue';
import OrderItems from '@/shared/ui/OrderItems.vue';
import OrderTotals from '@/shared/ui/OrderTotals.vue';
import OrderTracker from '@/shared/ui/OrderTracker.vue';
import PageHeader from '@/shared/ui/PageHeader.vue';
import Timeline from '@/shared/ui/Timeline.vue';
import ViewSections from '../components/ViewSections.vue';
import ViewState from '../components/ViewState.vue';
import { sectionTitle } from '../components/viewSections';
import ItemNodes from '../components/ItemNodes.vue';
import { statusIcon } from '@/shared/commerce';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';
import { __, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';

/**
 * One order: its progress, the actions WooCommerce offers (pay, cancel, order again, documents from
 * plugins), items and totals, invoices, addresses, shipment tracking, downloads and the updates the
 * store sent. Plugins hide, move, rename or wrap these sections and add their own from PHP
 * (`Account_Genius/Ui/View/order`, the `order.*` regions): see `ViewSections`.
 */
const props = defineProps<{ id: number }>();

const session = useSession();
const router = useRouter();
const { data: order, loading, error, reload } = useResource(() => customerApi.order(props.id), [() => props.id]);

const stopped = computed(() => {
  const state = order.value?.tracker?.state ?? '';

  return ['cancelled', 'refunded', 'failed'].includes(state) ? sprintf(__('This order is %s.'), order.value?.status.label.toLowerCase() ?? '') : '';
});
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="order">
    <ViewSections view="order" :manifest="order?.ui" :data="order" @reload="reload">
      <template #layout="{ area, has }">
        <PageHeader
          :title="order ? sprintf(__('Order #%s'), order.number) : __('Order')"
          :description="order ? sprintf(__('Placed on %s'), order.date?.formatted ?? '') : ''"
          back
          @back="router.push(session.endpointPath('orders'))"
        >
          <template v-if="order && has('header')" #actions>
            <component :is="area('header')" />
          </template>
        </PageHeader>

        <ViewState :loading="loading" :error="error" :lines="3" @retry="reload">
          <template v-if="order">
            <component :is="area('top')" />

            <div class="ag:grid ag:grid-cols-1 ag:gap-6 ag:@4xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
              <div v-if="has('main')" class="ag:flex ag:min-w-0 ag:flex-col ag:gap-6"><component :is="area('main')" /></div>
              <div v-if="has('sidebar')" class="ag:flex ag:min-w-0 ag:flex-col ag:gap-6"><component :is="area('sidebar')" /></div>
            </div>

            <component :is="area('bottom')" />
          </template>
        </ViewState>
      </template>

      <template #status>
        <Badge v-if="order" :tone="order.status.tone" :icon="statusIcon(order.status)">{{ order.status.label }}</Badge>
      </template>

      <template #tracker>
        <Card v-if="order?.tracker?.steps?.length" data-ag-widget="order-progress">
          <OrderTracker :tracker="order.tracker" :state-label="stopped" />
        </Card>
      </template>

      <template #actions>
        <div v-if="order && (order.actions.length || order.documents.length)" class="ag:flex ag:flex-wrap ag:gap-2">
          <template v-for="action in order.actions" :key="action.id">
            <!-- Actions through the API (Account_Genius/Orders/Action_Meta): a button node that reloads the order. -->
            <ItemNodes v-if="action.node" :payload="action.node" @reload="reload" />
            <Button
              v-else
              :href="action.url"
              :variant="action.variant ?? (action.id === 'pay' ? 'primary' : action.id === 'cancel' ? 'danger' : 'outline')"
              :icon="action.icon"
              size="sm"
            >
              {{ action.label }}
            </Button>
          </template>
          <Button v-for="document in order.documents" :key="document.url" :href="document.url" variant="outline" size="sm" icon="file-detail">{{ document.label }}</Button>
        </div>
      </template>

      <template #items="{ props: section }">
        <Card v-if="order" :title="sectionTitle(section, __('Items'))">
          <OrderItems :items="order.items" />
          <div class="ag:mt-6 ag:border-t ag:border-border ag:pt-4">
            <OrderTotals :totals="order.totals" />
          </div>
        </Card>
      </template>

      <template #invoices="{ props: section }">
        <Card v-if="order?.invoices?.length" :title="sectionTitle(section, order.invoices.length > 1 ? __('Invoices') : __('Invoice'))" data-ag-widget="order-invoices">
          <div class="ag:flex ag:flex-col ag:gap-5 ag:divide-y ag:divide-border">
            <InvoiceItem
              v-for="(invoice, index) in order.invoices"
              :key="invoice.id"
              :invoice="invoice"
              :class="index < order.invoices.length - 1 ? 'ag:pb-5' : ''"
            />
          </div>
        </Card>
      </template>

      <template #tracking="{ props: section }">
        <Card v-if="order?.tracking.length" :title="sectionTitle(section, __('Shipment tracking'))">
          <ul class="ag:flex ag:flex-col ag:gap-3">
            <li v-for="item in order.tracking" :key="item.number" class="ag:flex ag:flex-col ag:gap-2">
              <p class="ag:flex ag:items-center ag:justify-between ag:gap-2 ag:text-sm">
                <span class="ag:font-medium ag:text-text">{{ item.carrier || __('Carrier') }}</span>
                <span v-if="item.date" class="ag:text-xs ag:text-muted">{{ sprintf(__('Shipped on %s'), item.date.formatted) }}</span>
              </p>
              <CopyValue :value="item.number" />
              <Button v-if="item.url" :href="item.url" target="_blank" variant="outline" size="sm" icon-end="arrow-up-right">{{ __('Track shipment') }}</Button>
            </li>
          </ul>
        </Card>
      </template>

      <template #billing_address="{ props: section }">
        <AddressCard v-if="order" :title="sectionTitle(section, __('Billing address'))" :lines="[...order.billing_address, order.billing_phone, order.billing_email].filter(Boolean)" />
      </template>

      <template #shipping_address="{ props: section }">
        <AddressCard v-if="order?.shipping_address.length" :title="sectionTitle(section, __('Shipping address'))" :lines="order.shipping_address" />
      </template>

      <template #note="{ props: section }">
        <Card v-if="order?.customer_note" :title="sectionTitle(section, __('Note'))">
          <p class="ag:whitespace-pre-line ag:text-sm ag:text-muted">{{ order.customer_note }}</p>
        </Card>
      </template>

      <template #downloads="{ props: section }">
        <Card v-if="order?.downloads.length" :title="sectionTitle(section, __('Downloads'))">
          <div class="ag:divide-y ag:divide-border">
            <DownloadItem v-for="download in order.downloads" :key="download.id + download.order_id" :download="download" />
          </div>
        </Card>
      </template>

      <template #updates="{ props: section }">
        <Card v-if="order?.notes.length" :title="sectionTitle(section, __('Order updates'))">
          <Timeline :items="order.notes.map((note, index) => ({ id: note.id, title: note.date.formatted, text: note.content, highlight: index === 0 }))" />
        </Card>
      </template>

      <template #subscriptions="{ props: section }">
        <Card v-if="order?.subscriptions?.length" :title="sectionTitle(section, __('Related subscriptions'))" data-ag-widget="order-subscriptions">
          <ul class="ag:divide-y ag:divide-border">
            <li v-for="subscription in order.subscriptions" :key="subscription.id" class="ag:flex ag:flex-wrap ag:items-center ag:gap-3 ag:py-3 ag:first:pt-0 ag:last:pb-0">
              <div class="ag:flex ag:min-w-0 ag:flex-1 ag:flex-col ag:gap-0.5">
                <p class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
                  <span class="ag:font-medium ag:text-text">{{ sprintf(__('Subscription #%s'), subscription.number) }}</span>
                  <Badge :tone="subscription.status.tone">{{ subscription.status.label }}</Badge>
                </p>
                <p class="ag:text-sm ag:text-muted">
                  {{ subscription.recurring }}<template v-if="subscription.next_payment"> · {{ sprintf(__('Next payment: %s'), subscription.next_payment.formatted) }}</template>
                </p>
              </div>
              <Button :to="session.endpointPath('view-subscription', subscription.id)" variant="outline" size="sm" icon-end="chevron-right">{{ __('View') }}</Button>
            </li>
          </ul>
        </Card>
      </template>
    </ViewSections>
  </div>
</template>
