<script setup lang="ts">
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgAddressCard from '@/shared/ui/AgAddressCard.vue';
import AgCopyField from '@/shared/ui/AgCopyField.vue';
import AgDownloadItem from '@/shared/ui/AgDownloadItem.vue';
import AgInvoiceItem from '@/shared/ui/AgInvoiceItem.vue';
import AgOrderItems from '@/shared/ui/AgOrderItems.vue';
import AgOrderTotals from '@/shared/ui/AgOrderTotals.vue';
import AgOrderTracker from '@/shared/ui/AgOrderTracker.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgTimeline from '@/shared/ui/AgTimeline.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';
import { __, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';

/**
 * One order: its progress, the actions WooCommerce offers (pay, cancel, order again, documents from
 * plugins), items and totals, invoices, addresses, shipment tracking, downloads and the updates the
 * store sent.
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
    <AgPageHeader
      :title="order ? sprintf(__('Order #%s'), order.number) : __('Order')"
      :description="order ? sprintf(__('Placed on %s'), order.date?.formatted ?? '') : ''"
      back
      @back="router.push(session.endpointPath('orders'))"
    >
      <template v-if="order" #actions>
        <AgBadge :tone="order.status.tone">{{ order.status.label }}</AgBadge>
      </template>
    </AgPageHeader>

    <ViewState :loading="loading" :error="error" :lines="3" @retry="reload">
      <template v-if="order">
        <AgCard v-if="order.tracker?.steps?.length" data-ag-widget="order-progress">
          <AgOrderTracker :tracker="order.tracker" :state-label="stopped" />
        </AgCard>

        <div v-if="order.actions.length || order.documents.length" class="ag:flex ag:flex-wrap ag:gap-2">
          <AgButton
            v-for="action in order.actions"
            :key="action.id"
            :href="action.url"
            :variant="action.id === 'pay' ? 'primary' : action.id === 'cancel' ? 'danger' : 'outline'"
            size="sm"
          >
            {{ action.label }}
          </AgButton>
          <AgButton v-for="document in order.documents" :key="document.url" :href="document.url" variant="outline" size="sm" icon="file-detail">{{ document.label }}</AgButton>
        </div>

        <div class="ag:grid ag:grid-cols-1 ag:gap-6 ag:@4xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
          <AgCard :title="__('Items')">
            <AgOrderItems :items="order.items" />
            <div class="ag:mt-6 ag:border-t ag:border-border ag:pt-4">
              <AgOrderTotals :totals="order.totals" />
            </div>
          </AgCard>

          <div class="ag:flex ag:flex-col ag:gap-6">
            <AgCard v-if="order.invoices?.length" :title="order.invoices.length > 1 ? __('Invoices') : __('Invoice')" data-ag-widget="order-invoices">
              <div class="ag:flex ag:flex-col ag:gap-5 ag:divide-y ag:divide-border">
                <AgInvoiceItem
                  v-for="(invoice, index) in order.invoices"
                  :key="invoice.id"
                  :invoice="invoice"
                  :class="index < order.invoices.length - 1 ? 'ag:pb-5' : ''"
                />
              </div>
            </AgCard>
            <AgCard v-if="order.tracking.length" :title="__('Shipment tracking')">
              <ul class="ag:flex ag:flex-col ag:gap-3">
                <li v-for="item in order.tracking" :key="item.number" class="ag:flex ag:flex-col ag:gap-2">
                  <p class="ag:flex ag:items-center ag:justify-between ag:gap-2 ag:text-sm">
                    <span class="ag:font-medium ag:text-text">{{ item.carrier || __('Carrier') }}</span>
                    <span v-if="item.date" class="ag:text-xs ag:text-muted">{{ sprintf(__('Shipped on %s'), item.date.formatted) }}</span>
                  </p>
                  <AgCopyField :value="item.number" />
                  <AgButton v-if="item.url" :href="item.url" target="_blank" variant="outline" size="sm" icon-end="arrow-up-right">{{ __('Track shipment') }}</AgButton>
                </li>
              </ul>
            </AgCard>
            <AgAddressCard :title="__('Billing address')" :lines="[...order.billing_address, order.billing_phone, order.billing_email].filter(Boolean)" />
            <AgAddressCard v-if="order.shipping_address.length" :title="__('Shipping address')" :lines="order.shipping_address" />
            <AgCard v-if="order.customer_note" :title="__('Note')">
              <p class="ag:whitespace-pre-line ag:text-sm ag:text-muted">{{ order.customer_note }}</p>
            </AgCard>
          </div>
        </div>

        <AgCard v-if="order.downloads.length" :title="__('Downloads')">
          <div class="ag:divide-y ag:divide-border">
            <AgDownloadItem v-for="download in order.downloads" :key="download.id + download.order_id" :download="download" />
          </div>
        </AgCard>

        <AgCard v-if="order.notes.length" :title="__('Order updates')">
          <AgTimeline :items="order.notes.map((note, index) => ({ id: note.id, title: note.date.formatted, text: note.content, highlight: index === 0 }))" />
        </AgCard>

        <AgCard v-if="order.subscriptions?.length" :title="__('Related subscriptions')" data-ag-widget="order-subscriptions">
          <ul class="ag:divide-y ag:divide-border">
            <li v-for="subscription in order.subscriptions" :key="subscription.id" class="ag:flex ag:flex-wrap ag:items-center ag:gap-3 ag:py-3 ag:first:pt-0 ag:last:pb-0">
              <div class="ag:flex ag:min-w-0 ag:flex-1 ag:flex-col ag:gap-0.5">
                <p class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
                  <span class="ag:font-medium ag:text-text">{{ sprintf(__('Subscription #%s'), subscription.number) }}</span>
                  <AgBadge :tone="subscription.status.tone">{{ subscription.status.label }}</AgBadge>
                </p>
                <p class="ag:text-sm ag:text-muted">
                  {{ subscription.recurring }}<template v-if="subscription.next_payment"> · {{ sprintf(__('Next payment: %s'), subscription.next_payment.formatted) }}</template>
                </p>
              </div>
              <AgButton :to="session.endpointPath('view-subscription', subscription.id)" variant="outline" size="sm" icon-end="chevron-right">{{ __('View') }}</AgButton>
            </li>
          </ul>
        </AgCard>
      </template>
    </ViewState>
  </div>
</template>
