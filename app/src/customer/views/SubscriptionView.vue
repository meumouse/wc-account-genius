<script setup lang="ts">
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import AgAddressCard from '@/shared/ui/AgAddressCard.vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgDescriptionList from '@/shared/ui/AgDescriptionList.vue';
import AgDownloadItem from '@/shared/ui/AgDownloadItem.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgOrderCard from '@/shared/ui/AgOrderCard.vue';
import AgOrderItems from '@/shared/ui/AgOrderItems.vue';
import AgOrderTotals from '@/shared/ui/AgOrderTotals.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import AgTimeline from '@/shared/ui/AgTimeline.vue';
import ViewSections from '../components/ViewSections.vue';
import ViewState from '../components/ViewState.vue';
import { sectionTitle } from '../components/viewSections';
import { customerApi } from '../api';
import { isPreview } from '../preview';
import { useResource } from '@/shared/composables/useResource';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';
import type { SubscriptionAction } from '../types';

/**
 * One subscription, with everything the WooCommerce Subscriptions page offers. Its actions (cancel,
 * suspend, reactivate, resubscribe, renew, change payment method or address), switching and removing
 * items are links Subscriptions processes and redirects back from with a notice; the ones that end
 * or pause the subscription, and item removal, are confirmed first. "Renew now" opens a dialog with
 * what it charges when the store renews early in a dialog. The auto-renew switch goes through the API.
 */
const props = defineProps<{ id: number }>();

const session = useSession();
const router = useRouter();
const toasts = useToasts();
const { data: subscription, loading, error, reload } = useResource(() => customerApi.subscription(props.id), [() => props.id]);

const confirming = ref<SubscriptionAction | null>(null);
const leaving = ref('');
const renewing = ref(false);
const savingRenewal = ref(false);

const details = computed(() => {
  const value = subscription.value;

  if (!value) {
    return [];
  }

  return [
    { label: __('Recurring total'), value: value.recurring },
    ...value.dates.map((date) => ({ label: date.label, value: date.date.formatted })),
    { label: __('Payment method'), value: value.payment_method || null },
  ].filter((item) => item.value !== null);
});

const notice = computed(() => {
  const value = subscription.value;

  if (!value) {
    return null;
  }

  if (value.status.key === 'pending-cancel' && value.end) {
    return { tone: 'warning' as const, text: sprintf(__('This subscription ends on %s and will not renew.'), value.end.formatted) };
  }

  if (value.trial_end) {
    return { tone: 'info' as const, text: sprintf(__('Free trial until %s.'), value.trial_end.formatted) };
  }

  if (value.status.key === 'on-hold') {
    return { tone: 'warning' as const, text: __('This subscription is on hold: no payments are taken and its benefits are paused until it is reactivated.') };
  }

  return null;
});

const gift = computed(() => {
  const value = subscription.value?.gift;

  if (!value) {
    return '';
  }

  return value.role === 'recipient' ? sprintf(__('A gift from %s.'), value.name) : sprintf(__('A gift for %s.'), value.name);
});

const renewalNote = computed(() => {
  const value = subscription.value;

  if (!value?.early_renewal) {
    return '';
  }

  return value.early_renewal.next_payment
    ? sprintf(__('By renewing your subscription early, your next payment will be on %s.'), value.early_renewal.next_payment.formatted)
    : sprintf(__('By renewing your subscription early, your scheduled payment on %s will be cancelled.'), value.next_payment?.formatted ?? '');
});

/** Title and button of the confirmation of an action. */
function confirmation(action: SubscriptionAction | null): { title: string; button: string } {
  switch (action?.id) {
    case 'cancel':
      return { title: __('Cancel this subscription?'), button: __('Cancel subscription') };
    case 'suspend':
      return { title: __('Suspend this subscription?'), button: __('Suspend subscription') };
    case 'remove':
      return { title: __('Remove this item?'), button: __('Remove item') };
    default:
      return { title: action?.label ?? '', button: action?.label ?? '' };
  }
}

const tone = (id: string) => (id === 'cancel' ? 'danger' : ['reactivate', 'subscription_renewal_early', 'resubscribe'].includes(id) ? 'primary' : 'outline');

/** Whether pressing the action opens a dialog here instead of following its link. */
const opensDialog = (action: SubscriptionAction) => Boolean(action.confirm) || (action.id === 'subscription_renewal_early' && Boolean(subscription.value?.early_renewal));

/** Follow an action link: Subscriptions handles it on the page load and redirects back. */
function follow(url: string): void {
  if (isPreview) {
    toasts.info(__('Changes are disabled in the preview.'));

    return;
  }

  leaving.value = url;
  window.location.assign(url);
}

function press(action: SubscriptionAction): void {
  if (action.id === 'subscription_renewal_early' && subscription.value?.early_renewal) {
    renewing.value = true;
  } else if (action.confirm) {
    confirming.value = action;
  } else {
    follow(action.url);
  }
}

async function toggleAutoRenew(enabled: boolean): Promise<void> {
  const current = subscription.value;

  if (!current) {
    return;
  }

  savingRenewal.value = true;

  try {
    subscription.value = await customerApi.subscriptionAutoRenew(current.id, enabled);
    toasts.success(enabled ? __('Automatic renewal turned on.') : __('Automatic renewal turned off. You will pay each renewal yourself.'));
  } catch (reason) {
    toasts.error(reason instanceof Error ? reason.message : String(reason));
  } finally {
    savingRenewal.value = false;
  }
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="subscription">
    <ViewSections view="subscription" :manifest="subscription?.ui" :data="subscription" @reload="reload">
      <template #layout="{ area, has }">
        <AgPageHeader
          :title="subscription ? sprintf(__('Subscription #%s'), subscription.number) : __('Subscription')"
          :description="subscription?.name ?? ''"
          back
          @back="router.push(session.endpointPath('subscriptions'))"
        >
          <template v-if="subscription && has('header')" #actions>
            <component :is="area('header')" />
          </template>
        </AgPageHeader>

        <ViewState :loading="loading" :error="error" :lines="3" @retry="reload">
          <template v-if="subscription">
            <component :is="area('top')" />

            <div class="ag:grid ag:gap-6 ag:@5xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
              <div v-if="has('main')" class="ag:flex ag:min-w-0 ag:flex-col ag:gap-6"><component :is="area('main')" /></div>
              <div v-if="has('sidebar')" class="ag:flex ag:min-w-0 ag:flex-col ag:gap-6"><component :is="area('sidebar')" /></div>
            </div>

            <component :is="area('bottom')" />
          </template>
        </ViewState>
      </template>

      <template #status>
        <AgBadge v-if="subscription" :tone="subscription.status.tone">{{ subscription.status.label }}</AgBadge>
      </template>

      <template #notices>
        <AgNotice v-if="notice" :tone="notice.tone">{{ notice.text }}</AgNotice>
        <AgNotice v-if="gift" tone="info">{{ gift }}</AgNotice>
      </template>

      <template #actions>
        <div v-if="subscription?.actions.length" class="ag:flex ag:flex-wrap ag:gap-2" data-ag-widget="subscription-actions">
          <AgButton
            v-for="action in subscription.actions"
            :key="action.id"
            :href="opensDialog(action) ? undefined : action.url"
            :variant="tone(action.id)"
            :loading="leaving === action.url"
            :data-ag-action="`subscription-${action.id}`"
            size="sm"
            @click="opensDialog(action) && press(action)"
          >
            {{ action.label }}
          </AgButton>
        </div>
      </template>

      <template #details="{ props: section }">
        <AgCard v-if="subscription" :title="sectionTitle(section, __('Details'))">
          <AgDescriptionList :items="details" :columns="2" />
          <div v-if="subscription.auto_renew" class="ag:mt-5 ag:flex ag:items-start ag:justify-between ag:gap-4 ag:border-t ag:border-border ag:pt-4" data-ag-widget="subscription-auto-renew">
            <div class="ag:flex ag:flex-col ag:gap-0.5">
              <p class="ag:text-sm ag:font-medium ag:text-text">{{ __('Automatic renewal') }}</p>
              <p class="ag:text-xs ag:text-muted">
                {{
                  subscription.auto_renew.staging
                    ? __('Automatic renewal can\'t be turned on while the store is in staging mode.')
                    : subscription.auto_renew.enabled
                      ? __('Each renewal is charged to your payment method.')
                      : __('You pay each renewal yourself.')
                }}
              </p>
            </div>
            <AgSwitch
              :model-value="subscription.auto_renew.enabled"
              :label="__('Automatic renewal')"
              :disabled="!subscription.auto_renew.can_toggle || savingRenewal"
              data-ag-action="subscription-auto-renew"
              @update:model-value="toggleAutoRenew"
            />
          </div>
        </AgCard>
      </template>

      <template #items="{ props: section }">
        <AgCard v-if="subscription" :title="sectionTitle(section, __('Items'))">
          <AgOrderItems :items="subscription.items">
            <template #actions="{ item }">
              <AgButton
                v-for="action in item.actions"
                :key="action.id"
                :href="action.confirm ? undefined : action.url"
                :variant="action.id === 'remove' ? 'ghost' : 'outline'"
                :icon="action.id === 'remove' ? 'trash' : 'repeat'"
                :data-ag-action="`subscription-item-${action.id}`"
                size="sm"
                @click="action.confirm && (confirming = action)"
              >
                {{ action.label }}
              </AgButton>
            </template>
          </AgOrderItems>
          <div class="ag:mt-6 ag:border-t ag:border-border ag:pt-4">
            <AgOrderTotals :totals="subscription.totals" />
          </div>
        </AgCard>
      </template>

      <template #billing_address="{ props: section }">
        <AgAddressCard
          v-if="subscription?.billing_address.length"
          :title="sectionTitle(section, __('Billing address'))"
          :lines="[...subscription.billing_address, subscription.billing_phone, subscription.billing_email].filter(Boolean)"
        />
      </template>

      <template #shipping_address="{ props: section }">
        <AgAddressCard v-if="subscription?.shipping_address.length" :title="sectionTitle(section, __('Shipping address'))" :lines="subscription.shipping_address" />
      </template>

      <template #downloads="{ props: section }">
        <AgCard v-if="subscription?.downloads.length" :title="sectionTitle(section, __('Downloads'))">
          <div class="ag:divide-y ag:divide-border">
            <AgDownloadItem v-for="download in subscription.downloads" :key="download.id + download.order_id" :download="download" />
          </div>
          <div v-if="subscription.downloads_more" class="ag:mt-4">
            <AgButton :to="session.endpointPath('downloads')" variant="outline" size="sm" icon-end="chevron-right">{{ __('View all downloads') }}</AgButton>
          </div>
        </AgCard>
      </template>

      <template #updates="{ props: section }">
        <AgCard v-if="subscription?.notes.length" :title="sectionTitle(section, __('Subscription updates'))">
          <AgTimeline :items="subscription.notes.map((note, index) => ({ id: note.id, title: note.date.formatted, text: note.content, highlight: index === 0 }))" />
        </AgCard>
      </template>

      <template #related_orders="{ props: section }">
        <section v-if="subscription?.related_orders.length" class="ag:flex ag:flex-col ag:gap-3" data-ag-widget="subscription-orders">
          <h2 class="ag:text-base ag:font-semibold ag:text-(--ag-heading-color)">{{ sectionTitle(section, __('Related orders')) }}</h2>
          <AgOrderCard v-for="order in subscription.related_orders" :key="order.id" :order="order" :to="session.endpointPath('view-order', order.id)">
            <template #tags>
              <AgBadge tone="neutral">{{ order.relation.label }}</AgBadge>
            </template>
          </AgOrderCard>
          <p v-if="subscription.related_orders_total > subscription.related_orders.length" class="ag:text-sm ag:text-muted">
            {{ sprintf(__('Showing the latest %1$d of %2$d orders.'), subscription.related_orders.length, subscription.related_orders_total) }}
            <AgButton :to="session.endpointPath('orders')" variant="ghost" size="sm">{{ __('View all orders') }}</AgButton>
          </p>
        </section>
      </template>
    </ViewSections>

    <AgConfirmDialog
      :open="confirming !== null"
      :title="confirmation(confirming).title"
      :message="confirming?.confirm ?? ''"
      :danger="confirming?.id === 'cancel' || confirming?.id === 'remove'"
      :confirm-label="confirmation(confirming).button"
      :loading="leaving !== ''"
      @update:open="!$event && (confirming = null)"
      @confirm="confirming && follow(confirming.url)"
    />

    <AgModal v-if="subscription?.early_renewal" v-model:open="renewing" :title="__('Renew early')" :persistent="leaving !== ''">
      <div class="ag:flex ag:flex-col ag:gap-4" data-ag-widget="subscription-early-renewal">
        <AgOrderTotals :totals="subscription.early_renewal.totals" />
        <p class="ag:text-sm ag:text-muted">{{ renewalNote }}</p>
      </div>
      <template #footer>
        <AgButton variant="ghost" :href="subscription.early_renewal.checkout_url" :disabled="leaving !== ''">{{ __('Renew via the checkout') }}</AgButton>
        <AgButton :loading="leaving === subscription.early_renewal.pay_url" data-ag-action="subscription-pay-now" @click="follow(subscription.early_renewal.pay_url)">{{ __('Pay now') }}</AgButton>
      </template>
    </AgModal>
  </div>
</template>
