<script setup lang="ts">
import { useRouter } from 'vue-router';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgAddressCard from '@/shared/ui/AgAddressCard.vue';
import AgDownloadItem from '@/shared/ui/AgDownloadItem.vue';
import AgOrderItems from '@/shared/ui/AgOrderItems.vue';
import AgOrderTotals from '@/shared/ui/AgOrderTotals.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgTimeline from '@/shared/ui/AgTimeline.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';
import { __, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';

const props = defineProps<{ id: number }>();

const session = useSession();
const router = useRouter();
const { data: order, loading, error, reload } = useResource(() => customerApi.order(props.id), [() => props.id]);
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="order">
    <AgPageHeader
      :title="order ? sprintf(__('Order #%s', 'wc-account-genius'), order.number) : __('Order', 'wc-account-genius')"
      :description="order ? sprintf(__('Placed on %s', 'wc-account-genius'), order.date?.formatted ?? '') : ''"
      back
      @back="router.push(session.endpointPath('orders'))"
    >
      <template v-if="order" #actions>
        <AgBadge :tone="order.status.tone">{{ order.status.label }}</AgBadge>
      </template>
    </AgPageHeader>

    <ViewState :loading="loading" :error="error" :lines="3" @retry="reload">
      <template v-if="order">
        <div v-if="order.actions.length" class="ag:flex ag:flex-wrap ag:gap-2">
          <AgButton
            v-for="action in order.actions"
            :key="action.id"
            :href="action.url"
            :variant="action.id === 'pay' ? 'primary' : action.id === 'cancel' ? 'danger' : 'outline'"
            size="sm"
          >
            {{ action.label }}
          </AgButton>
        </div>

        <div class="ag:grid ag:gap-6 ag:@5xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
          <AgCard :title="__('Items', 'wc-account-genius')">
            <AgOrderItems :items="order.items" />
            <div class="ag:mt-6 ag:border-t ag:border-border ag:pt-4">
              <AgOrderTotals :totals="order.totals" />
            </div>
          </AgCard>

          <div class="ag:flex ag:flex-col ag:gap-6">
            <AgAddressCard :title="__('Billing address', 'wc-account-genius')" :lines="[...order.billing_address, order.billing_phone, order.billing_email].filter(Boolean)" />
            <AgAddressCard v-if="order.shipping_address.length" :title="__('Shipping address', 'wc-account-genius')" :lines="order.shipping_address" />
            <AgCard v-if="order.customer_note" :title="__('Note', 'wc-account-genius')">
              <p class="ag:whitespace-pre-line ag:text-sm ag:text-muted">{{ order.customer_note }}</p>
            </AgCard>
          </div>
        </div>

        <AgCard v-if="order.downloads.length" :title="__('Downloads', 'wc-account-genius')">
          <div class="ag:divide-y ag:divide-border">
            <AgDownloadItem v-for="download in order.downloads" :key="download.id + download.order_id" :download="download" />
          </div>
        </AgCard>

        <AgCard v-if="order.notes.length" :title="__('Order updates', 'wc-account-genius')">
          <AgTimeline :items="order.notes.map((note, index) => ({ id: note.id, title: note.date.formatted, text: note.content, highlight: index === 0 }))" />
        </AgCard>
      </template>
    </ViewState>
  </div>
</template>
