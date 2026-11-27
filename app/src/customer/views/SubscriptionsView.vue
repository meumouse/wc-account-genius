<script setup lang="ts">
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';
import { __, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';

/** WooCommerce Subscriptions: the customer's subscriptions (Subscriptions module). */
const session = useSession();
const { data: subscriptions, loading, error, reload } = useResource(() => customerApi.subscriptions());
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="subscriptions">
    <AgPageHeader :title="__('Subscriptions', 'wc-account-genius')" />

    <ViewState :loading="loading" :error="error" :lines="2" @retry="reload">
      <AgEmptyState
        v-if="subscriptions && subscriptions.length === 0"
        icon="refresh-cw"
        :title="__('No subscriptions yet', 'wc-account-genius')"
        :description="__('Subscriptions you buy appear here.', 'wc-account-genius')"
      >
        <AgButton :href="session.boot.urls.shop" size="sm">{{ __('Browse products', 'wc-account-genius') }}</AgButton>
      </AgEmptyState>

      <div v-else class="ag:grid ag:gap-4">
        <AgCard v-for="subscription in subscriptions" :key="subscription.id" data-ag-component="subscription-card">
          <div class="ag:flex ag:flex-wrap ag:items-start ag:justify-between ag:gap-4">
            <span class="ag:flex ag:size-11 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-(--ag-metric-icon-radius) ag:bg-(--ag-metric-icon-bg) ag:text-(--ag-metric-icon-color)">
              <AgIcon icon="repeat" :size="22" />
            </span>
            <div class="ag:flex ag:min-w-0 ag:flex-1 ag:flex-col ag:gap-1">
              <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
                <span class="ag:font-semibold ag:text-text">{{ sprintf(__('Subscription #%s', 'wc-account-genius'), subscription.number) }}</span>
                <AgBadge :tone="subscription.status.tone">{{ subscription.status.label }}</AgBadge>
              </div>
              <span class="ag:text-sm ag:text-text">{{ subscription.recurring }}</span>
              <span v-if="subscription.next_payment" class="ag:flex ag:items-center ag:gap-1 ag:text-xs ag:text-muted">
                <AgIcon icon="calendar" :size="14" />
                {{ sprintf(__('Next payment: %s', 'wc-account-genius'), subscription.next_payment.formatted) }}
              </span>
              <span v-else-if="subscription.end" class="ag:text-xs ag:text-muted">{{ sprintf(__('Ends on %s', 'wc-account-genius'), subscription.end.formatted) }}</span>
            </div>
            <AgButton :to="session.endpointPath('view-subscription', subscription.id)" variant="outline" size="sm" icon-end="chevron-right">{{ __('View', 'wc-account-genius') }}</AgButton>
          </div>
        </AgCard>
      </div>
    </ViewState>
  </div>
</template>
