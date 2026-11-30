<script setup lang="ts">
import { computed, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgTabs from '@/shared/ui/AgTabs.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';
import { __, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';
import type { SubscriptionSummary } from '../types';

/**
 * WooCommerce Subscriptions: the customer's subscriptions (gifts they received included), split into
 * the ones that still run and the ones that ended when there are both.
 */
const session = useSession();
const { data: subscriptions, loading, error, reload } = useResource(() => customerApi.subscriptions());
const tab = ref<'current' | 'ended' | 'all'>('current');

const current = computed(() => (subscriptions.value ?? []).filter((item) => item.current));
const ended = computed(() => (subscriptions.value ?? []).filter((item) => !item.current));
const split = computed(() => current.value.length > 0 && ended.value.length > 0);

const tabs = computed(() => [
  { value: 'current', label: __('Active'), badge: current.value.length },
  { value: 'ended', label: __('Ended'), badge: ended.value.length },
  { value: 'all', label: __('All'), badge: (subscriptions.value ?? []).length },
]);

const visible = computed<SubscriptionSummary[]>(() => {
  if (!split.value || tab.value === 'all') {
    return subscriptions.value ?? [];
  }

  return tab.value === 'current' ? current.value : ended.value;
});

/** Second line of a card: the next payment, the end of a trial or the end date. */
function schedule(subscription: SubscriptionSummary): string {
  if (subscription.status.key === 'pending-cancel' && subscription.end) {
    return sprintf(__('Ends on %s'), subscription.end.formatted);
  }

  if (subscription.trial_end) {
    return sprintf(__('Free trial until %s'), subscription.trial_end.formatted);
  }

  if (subscription.next_payment) {
    return sprintf(subscription.manual ? __('Next renewal: %s') : __('Next payment: %s'), subscription.next_payment.formatted);
  }

  return subscription.end ? sprintf(__('Ended on %s'), subscription.end.formatted) : '';
}

function giftLabel(subscription: SubscriptionSummary): string {
  if (!subscription.gift) {
    return '';
  }

  return subscription.gift.role === 'recipient' ? sprintf(__('Gift from %s'), subscription.gift.name) : sprintf(__('Gift for %s'), subscription.gift.name);
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="subscriptions">
    <AgPageHeader :title="__('Subscriptions')" />

    <ViewState :loading="loading" :error="error" :lines="2" @retry="reload">
      <AgEmptyState
        v-if="subscriptions && subscriptions.length === 0"
        icon="refresh-cw"
        :title="__('No subscriptions yet')"
        :description="__('Subscriptions you buy appear here.')"
      >
        <AgButton :href="session.boot.urls.shop" size="sm">{{ __('Browse products') }}</AgButton>
      </AgEmptyState>

      <div v-else class="ag:flex ag:flex-col ag:gap-4">
        <AgTabs v-if="split" v-model="tab" :tabs="tabs" :label="__('Subscriptions')" />

        <div class="ag:grid ag:gap-4">
          <AgCard v-for="subscription in visible" :key="subscription.id" data-ag-component="subscription-card">
            <div class="ag:flex ag:flex-wrap ag:items-start ag:justify-between ag:gap-4">
              <span class="ag:flex ag:size-11 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-(--ag-metric-icon-radius) ag:bg-(--ag-metric-icon-bg) ag:text-(--ag-metric-icon-color)">
                <AgIcon :icon="subscription.gift ? 'gift' : 'repeat'" :size="22" />
              </span>
              <div class="ag:flex ag:min-w-0 ag:flex-1 ag:flex-col ag:gap-1">
                <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
                  <span class="ag:font-semibold ag:text-text">{{ sprintf(__('Subscription #%s'), subscription.number) }}</span>
                  <AgBadge :tone="subscription.status.tone">{{ subscription.status.label }}</AgBadge>
                  <AgBadge v-if="subscription.gift" tone="info" icon="gift">{{ giftLabel(subscription) }}</AgBadge>
                </div>
                <span v-if="subscription.name" class="ag:truncate ag:text-sm ag:text-muted">{{ subscription.name }}</span>
                <span class="ag:text-sm ag:font-medium ag:text-text">{{ subscription.recurring }}</span>
                <span v-if="schedule(subscription)" class="ag:flex ag:items-center ag:gap-1 ag:text-xs ag:text-muted">
                  <AgIcon icon="calendar" :size="14" />
                  {{ schedule(subscription) }}
                </span>
              </div>
              <AgButton :to="session.endpointPath('view-subscription', subscription.id)" variant="outline" size="sm" icon-end="chevron-right" data-ag-action="subscription-view">{{ __('View') }}</AgButton>
            </div>
          </AgCard>
        </div>
      </div>
    </ViewState>
  </div>
</template>
