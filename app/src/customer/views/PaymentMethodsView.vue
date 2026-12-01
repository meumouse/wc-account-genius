<script setup lang="ts">
import { computed, ref } from 'vue';
import Button from '@/shared/ui/Button.vue';
import ConfirmDialog from '@/shared/ui/ConfirmDialog.vue';
import Dropdown, { type DropdownItem } from '@/shared/ui/Dropdown.vue';
import Modal from '@/shared/ui/Modal.vue';
import EmptyState from '@/shared/ui/EmptyState.vue';
import Notice from '@/shared/ui/Notice.vue';
import PageHeader from '@/shared/ui/PageHeader.vue';
import PaymentMethodCard from '@/shared/ui/PaymentMethodCard.vue';
import Tooltip from '@/shared/ui/Tooltip.vue';
import ItemNodes from '../components/ItemNodes.vue';
import ViewSections from '../components/ViewSections.vue';
import ViewState from '../components/ViewState.vue';
import CardVaultSection from '../components/vault/CardVaultSection.vue';
import { useCardVaultEnabled } from '../composables/useCardVault';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';
import { useToasts } from '@/shared/composables/useToasts';
import { __, _n, sprintf } from '@/shared/i18n';
import { paymentAddComponents } from '@/shared/nodes/custom';
import type { PaymentMethod, PaymentMethods } from '../types';

/**
 * Saved payment methods. With the Subscriptions module each card says how many subscriptions renew
 * with it; deleting one explains what happens to them (or is refused when nothing else could renew
 * them), and a card made the default offers to renew the other cards' subscriptions with it. With
 * the card vault module, the cards saved for checkout follow (CardVaultSection).
 */
const toasts = useToasts();
const removing = ref<PaymentMethod | null>(null);
const moving = ref<PaymentMethod | null>(null);
const busy = ref(0);
const vaultEnabled = useCardVaultEnabled();

const { data, loading, error, reload } = useResource(() => customerApi.paymentMethods());

type AddOption = NonNullable<PaymentMethods['add_options']>[number];

/**
 * Ways to add a method, one per gateway: the "add payment method" page (its scripts load there),
 * another page, or a component the gateway registers (registerPaymentAddComponent), in a dialog.
 */
const addOptions = computed<AddOption[]>(() => data.value?.add_options ?? (data.value?.can_add ? [{ gateway: '', label: '', mode: 'server', url: data.value.add_url }] : []));
const addItems = computed<DropdownItem[]>(() => addOptions.value.map((option) => ({ id: option.gateway, label: option.label, href: option.mode === 'component' ? undefined : option.url })));
const adding = ref<AddOption | null>(null);
const addComponent = computed(() => (adding.value ? paymentAddComponents[adding.value.gateway] : undefined));

function chooseAdd(gateway: string): void {
  const option = addOptions.value.find((entry) => entry.gateway === gateway);

  if (option?.mode === 'component') {
    adding.value = option;
  }
}

/** The gateway's component saved a method. */
function added(): void {
  adding.value = null;
  void reload();
}

/** Toasts for what else a change did (the API's notices), or the success message. */
function announce(result: PaymentMethods, message: string): void {
  const notices = result.notices ?? [];

  if (!notices.length) {
    toasts.success(message);
  }

  for (const notice of notices) {
    toasts[notice.tone === 'error' ? 'error' : notice.tone === 'success' ? 'success' : 'info'](notice.message);
  }
}

async function run(id: number, task: () => Promise<PaymentMethods>, message: string): Promise<PaymentMethods | null> {
  busy.value = id;

  try {
    const result = await task();

    data.value = result;
    announce(result, message);

    return result;
  } catch (reason) {
    toasts.error(reason instanceof Error ? reason.message : String(reason));

    return null;
  } finally {
    busy.value = 0;
  }
}

async function makeDefault(method: PaymentMethod): Promise<void> {
  const result = await run(method.id, () => customerApi.defaultPaymentMethod(method.id), __('This payment method was successfully set as your default.'));
  const updated = result?.methods.find((item) => item.id === method.id);

  if (updated?.subscriptions_elsewhere) {
    moving.value = updated;
  }
}

async function moveSubscriptions(): Promise<void> {
  const method = moving.value;

  moving.value = null;

  if (method) {
    await run(method.id, () => customerApi.paymentMethodSubscriptions(method.id), __('Your subscriptions were updated.'));
  }
}

async function remove(): Promise<void> {
  const method = removing.value;

  removing.value = null;

  if (method) {
    await run(method.id, () => customerApi.deletePaymentMethod(method.id), __('Payment method deleted.'));
  }
}

const describe = (method: PaymentMethod | null) => (method ? `${method.brand || method.label} ${method.last4 ? '•••• ' + method.last4 : ''}`.trim() : '');
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="payment-methods">
    <ViewSections view="payment_methods" :manifest="data?.ui" :data="data" @reload="reload">
      <template #layout="{ area, has }">
        <PageHeader :title="__('Payment methods')">
          <template v-if="data && has('header')" #actions>
            <component :is="area('header')" />
          </template>
        </PageHeader>

        <ViewState :loading="loading" :error="error" :lines="2" @retry="reload">
          <component :is="area('main')" />
        </ViewState>
      </template>

      <template #add>
        <template v-if="addOptions.length === 1">
          <Button v-if="addOptions[0].mode === 'component'" icon="plus" size="sm" @click="adding = addOptions[0]">{{ __('Add payment method') }}</Button>
          <Button v-else :href="addOptions[0].url" icon="plus" size="sm">{{ __('Add payment method') }}</Button>
        </template>
        <Dropdown v-else-if="addOptions.length > 1" :items="addItems" :label="__('Add payment method')" align="right" sheet @select="chooseAdd">
          <template #trigger="{ toggle, attrs }">
            <Button v-bind="attrs" icon="plus" size="sm" @click="toggle">{{ __('Add payment method') }}</Button>
          </template>
        </Dropdown>
      </template>

      <template #list>
        <EmptyState v-if="data && data.methods.length === 0" icon="credit-card" :title="__('No saved methods found.')" />
        <div v-else-if="data" class="ag:flex ag:flex-col ag:gap-3">
          <div v-for="method in data.methods" :key="method.id" class="ag:flex ag:flex-col ag:gap-2">
            <PaymentMethodCard :method="method">
              <template #actions>
                <ItemNodes :payload="method.ui?.actions" @reload="reload" />
                <Button v-if="!method.is_default" variant="ghost" size="sm" :loading="busy === method.id" @click="makeDefault(method)">{{ __('Make default') }}</Button>
                <!-- Why the card can't be deleted, when it can't. -->
                <Tooltip :text="method.can_delete === false ? (method.delete_warning ?? '') : ''">
                  <Button
                    variant="ghost"
                    size="sm"
                    icon="trash"
                    :disabled="busy === method.id || method.can_delete === false"
                    data-ag-action="payment-method-delete"
                    @click="removing = method"
                  >
                    {{ __('Delete') }}
                  </Button>
                </Tooltip>
              </template>
            </PaymentMethodCard>
            <p v-if="method.subscriptions" class="ag:px-1 ag:text-xs ag:text-muted" data-ag-widget="payment-method-subscriptions">
              {{ sprintf(_n('Renews %d subscription automatically.', 'Renews %d subscriptions automatically.', method.subscriptions), method.subscriptions) }}
            </p>
            <Notice v-if="method.can_delete === false && method.delete_warning" tone="warning">{{ method.delete_warning }}</Notice>
          </div>
        </div>
      </template>
    </ViewSections>

    <!-- A gateway that adds methods without leaving the panel (registerPaymentAddComponent). -->
    <Modal :open="adding !== null && Boolean(addComponent)" :title="adding?.label || __('Add payment method')" @update:open="!$event && (adding = null)">
      <component :is="addComponent" v-if="addComponent && adding" :gateway="adding.gateway" @added="added" @cancel="adding = null" />
    </Modal>

    <CardVaultSection v-if="vaultEnabled" />

    <ConfirmDialog
      :open="removing !== null"
      :title="__('Delete this payment method?')"
      :message="describe(removing)"
      danger
      :confirm-label="__('Delete')"
      @update:open="!$event && (removing = null)"
      @confirm="remove"
    >
      <p v-if="removing?.delete_warning" class="ag:mt-3 ag:text-sm ag:text-text">{{ removing.delete_warning }}</p>
    </ConfirmDialog>

    <ConfirmDialog
      :open="moving !== null"
      :title="__('Update your subscriptions?')"
      :message="moving ? sprintf(_n('%1$d subscription renews with another saved card. Renew it with your %2$s from now on?', '%1$d subscriptions renew with other saved cards. Renew them with your %2$s from now on?', moving.subscriptions_elsewhere ?? 0), moving.subscriptions_elsewhere ?? 0, describe(moving)) : ''"
      :confirm-label="__('Update subscriptions')"
      @update:open="!$event && (moving = null)"
      @confirm="moveSubscriptions"
    />
  </div>
</template>
