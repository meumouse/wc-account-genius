<script setup lang="ts">
import { ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgPaymentMethodCard from '@/shared/ui/AgPaymentMethodCard.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import type { PaymentMethod } from '../types';

const toasts = useToasts();
const removing = ref<PaymentMethod | null>(null);
const busy = ref(0);

const { data, loading, error, reload } = useResource(() => customerApi.paymentMethods());

async function run(id: number, task: () => Promise<NonNullable<typeof data.value>>, message: string): Promise<void> {
  busy.value = id;

  try {
    data.value = await task();
    toasts.success(message);
  } catch (reason) {
    toasts.error(reason instanceof Error ? reason.message : String(reason));
  } finally {
    busy.value = 0;
  }
}

const makeDefault = (method: PaymentMethod) => run(method.id, () => customerApi.defaultPaymentMethod(method.id), __('This payment method was successfully set as your default.', 'wc-account-genius'));

async function remove(): Promise<void> {
  const method = removing.value;

  removing.value = null;

  if (method) {
    await run(method.id, () => customerApi.deletePaymentMethod(method.id), __('Payment method deleted.', 'wc-account-genius'));
  }
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="payment-methods">
    <AgPageHeader :title="__('Payment methods', 'wc-account-genius')">
      <template v-if="data?.can_add" #actions>
        <AgButton :href="data.add_url" icon="plus" size="sm">{{ __('Add payment method', 'wc-account-genius') }}</AgButton>
      </template>
    </AgPageHeader>

    <ViewState :loading="loading" :error="error" :lines="2" @retry="reload">
      <AgEmptyState v-if="data && data.methods.length === 0" icon="credit-card" :title="__('No saved methods found.', 'wc-account-genius')" />
      <div v-else-if="data" class="ag:flex ag:flex-col ag:gap-3">
        <AgPaymentMethodCard v-for="method in data.methods" :key="method.id" :method="method">
          <template #actions>
            <AgButton v-if="!method.is_default" variant="ghost" size="sm" :loading="busy === method.id" @click="makeDefault(method)">{{ __('Make default', 'wc-account-genius') }}</AgButton>
            <AgButton variant="ghost" size="sm" icon="trash" :disabled="busy === method.id" @click="removing = method">{{ __('Delete', 'wc-account-genius') }}</AgButton>
          </template>
        </AgPaymentMethodCard>
      </div>
    </ViewState>

    <AgConfirmDialog
      :open="removing !== null"
      :title="__('Delete this payment method?', 'wc-account-genius')"
      :message="removing ? `${removing.brand || removing.label} ${removing.last4 ? '•••• ' + removing.last4 : ''}` : ''"
      danger
      :confirm-label="__('Delete', 'wc-account-genius')"
      @update:open="!$event && (removing = null)"
      @confirm="remove"
    />
  </div>
</template>
