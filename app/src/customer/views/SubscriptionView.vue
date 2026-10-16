<script setup lang="ts">
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import AgAddressCard from '@/shared/ui/AgAddressCard.vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgDescriptionList from '@/shared/ui/AgDescriptionList.vue';
import AgOrderCard from '@/shared/ui/AgOrderCard.vue';
import AgOrderItems from '@/shared/ui/AgOrderItems.vue';
import AgOrderTotals from '@/shared/ui/AgOrderTotals.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';
import { __, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';

/**
 * One subscription. Actions (cancel, suspend, reactivate, renew, change payment method) are links
 * WooCommerce Subscriptions processes; it redirects back here with a notice.
 */
const props = defineProps<{ id: number }>();

const session = useSession();
const router = useRouter();
const { data: subscription, loading, error, reload } = useResource(() => customerApi.subscription(props.id), [() => props.id]);

const details = computed(() =>
  subscription.value
    ? [
        { label: __('Recurring total', 'wc-account-genius'), value: subscription.value.recurring },
        { label: __('Start date', 'wc-account-genius'), value: subscription.value.start?.formatted ?? null },
        { label: __('Next payment', 'wc-account-genius'), value: subscription.value.next_payment?.formatted ?? null },
        { label: __('End date', 'wc-account-genius'), value: subscription.value.end?.formatted ?? null },
        { label: __('Payment method', 'wc-account-genius'), value: subscription.value.payment_method || null },
      ].filter((item) => item.value !== null)
    : [],
);

const tone = (id: string) => (id === 'cancel' ? 'danger' : ['reactivate', 'subscription_renewal_early', 'resubscribe'].includes(id) ? 'primary' : 'outline');
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="subscription">
    <AgPageHeader
      :title="subscription ? sprintf(__('Subscription #%s', 'wc-account-genius'), subscription.number) : __('Subscription', 'wc-account-genius')"
      back
      @back="router.push(session.endpointPath('subscriptions'))"
    >
      <template v-if="subscription" #actions>
        <AgBadge :tone="subscription.status.tone">{{ subscription.status.label }}</AgBadge>
      </template>
    </AgPageHeader>

    <ViewState :loading="loading" :error="error" :lines="3" @retry="reload">
      <template v-if="subscription">
        <div v-if="subscription.actions.length" class="ag:flex ag:flex-wrap ag:gap-2">
          <AgButton v-for="action in subscription.actions" :key="action.id" :href="action.url" :variant="tone(action.id)" size="sm">{{ action.label }}</AgButton>
        </div>

        <div class="ag:grid ag:gap-6 ag:@5xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
          <div class="ag:flex ag:flex-col ag:gap-6">
            <AgCard :title="__('Details', 'wc-account-genius')">
              <AgDescriptionList :items="details" :columns="2" />
            </AgCard>
            <AgCard :title="__('Items', 'wc-account-genius')">
              <AgOrderItems :items="subscription.items" />
              <div class="ag:mt-6 ag:border-t ag:border-border ag:pt-4">
                <AgOrderTotals :totals="subscription.totals" />
              </div>
            </AgCard>
          </div>

          <div class="ag:flex ag:flex-col ag:gap-6">
            <AgAddressCard v-if="subscription.billing_address.length" :title="__('Billing address', 'wc-account-genius')" :lines="subscription.billing_address" />
            <AgAddressCard v-if="subscription.shipping_address.length" :title="__('Shipping address', 'wc-account-genius')" :lines="subscription.shipping_address" />
          </div>
        </div>

        <section v-if="subscription.related_orders.length" class="ag:flex ag:flex-col ag:gap-3">
          <h2 class="ag:text-base ag:font-semibold ag:text-(--ag-heading-color)">{{ __('Related orders', 'wc-account-genius') }}</h2>
          <AgOrderCard v-for="order in subscription.related_orders" :key="order.id" :order="order" :to="session.endpointPath('view-order', order.id)" />
        </section>
      </template>
    </ViewState>
  </div>
</template>
