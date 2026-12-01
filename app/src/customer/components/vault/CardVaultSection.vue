<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import Badge from '@/shared/ui/Badge.vue';
import Button from '@/shared/ui/Button.vue';
import Card from '@/shared/ui/Card.vue';
import ConfirmDialog from '@/shared/ui/ConfirmDialog.vue';
import CreditCard from '@/shared/ui/CreditCard.vue';
import EmptyState from '@/shared/ui/EmptyState.vue';
import FormField from '@/shared/ui/FormField.vue';
import IconButton from '@/shared/ui/IconButton.vue';
import Input from '@/shared/ui/Input.vue';
import Modal from '@/shared/ui/Modal.vue';
import Notice from '@/shared/ui/Notice.vue';
import { brandLabel } from '@/shared/cards/brands';
import { vaultErrorMessage, vaultSupported } from '@/shared/cards/messages';
import type { VaultCard } from '@/shared/cards/vault-client';
import VaultUnlockDialog from '@/shared/cards/VaultUnlockDialog.vue';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import ViewState from '../ViewState.vue';
import CardAddModal from './CardAddModal.vue';
import CardRevealModal from './CardRevealModal.vue';
import VaultPasswordDialog from './VaultPasswordDialog.vue';
import VaultResetDialog from './VaultResetDialog.vue';
import VaultSetupDialog from './VaultSetupDialog.vue';
import { useCardVault } from '../../composables/useCardVault';

/**
 * Cards saved for checkout (module card_vault): kept apart from the gateway's saved methods, since
 * these only fill in the card fields. Actions that need the cards (show, add, rename, delete) ask
 * for the vault password first when the vault is locked.
 */
const vault = useCardVault();
const toasts = useToasts();
const supported = vaultSupported();

const error = ref('');
const setupOpen = ref(false);
const unlockOpen = ref(false);
const addOpen = ref(false);
const passwordOpen = ref(false);
const resetOpen = ref(false);
const revealing = ref<VaultCard | null>(null);
const renaming = ref<VaultCard | null>(null);
const removing = ref<VaultCard | null>(null);
const nickname = ref('');
const busy = ref('');
let pending: (() => void) | null = null;

const data = computed(() => vault.state.data);
const cards = computed(() => data.value?.cards ?? []);
const full = computed(() => cards.value.length >= (data.value?.max_cards ?? 5));
const lockedUntil = computed(() => (data.value?.locked_until ? new Date(data.value.locked_until * 1000) : null));

async function load(): Promise<void> {
  error.value = '';

  try {
    await vault.load();
  } catch (reason) {
    error.value = vaultErrorMessage(reason);
  }
}

onMounted(load);

/** Run an action that needs the open vault, asking for the password first when it is locked. */
function withVault(action: () => void): void {
  if (vault.state.unlocked) {
    action();

    return;
  }

  pending = action;
  unlockOpen.value = true;
}

function unlocked(): void {
  const action = pending;

  pending = null;
  action?.();
}

function rename(card: VaultCard): void {
  withVault(() => {
    nickname.value = card.nickname;
    renaming.value = card;
  });
}

async function run(card: VaultCard, task: () => Promise<unknown>, message: string): Promise<void> {
  busy.value = card.id;

  try {
    await task();
    toasts.success(message);
  } catch (reason) {
    toasts.error(vaultErrorMessage(reason));
  } finally {
    busy.value = '';
  }
}

async function saveName(): Promise<void> {
  const card = renaming.value;

  renaming.value = null;

  if (card) {
    await run(card, () => vault.rename(card, nickname.value.trim()), __('Card renamed.'));
  }
}

async function remove(): Promise<void> {
  const card = removing.value;

  removing.value = null;

  if (card) {
    await run(card, () => vault.remove(card), __('Card deleted from your vault.'));
  }
}

const title = (card: VaultCard) => card.nickname || brandLabel(card.brand) || __('Card');
const time = (date: Date) => date.toLocaleString(undefined, { dateStyle: 'short', timeStyle: 'short' });
</script>

<template>
  <Card
    :title="__('Cards for checkout')"
    :description="__('Saved in a vault only you can open. At checkout, fill in the card fields with them and type just the security code.')"
    data-ag-widget="card-vault"
  >
    <template v-if="data?.configured" #actions>
      <Button v-if="vault.state.unlocked" variant="ghost" size="sm" icon="lock" data-ag-action="vault-lock" @click="vault.lock()">{{ __('Lock') }}</Button>
      <Button v-else variant="ghost" size="sm" icon="lock" data-ag-action="vault-open" @click="unlockOpen = true">{{ __('Unlock') }}</Button>
      <Button size="sm" icon="plus" :disabled="full" data-ag-action="vault-card-add" @click="withVault(() => (addOpen = true))">{{ __('Add card') }}</Button>
    </template>

    <Notice v-if="!supported" tone="warning">{{ __('This browser can\'t open the card vault. Use an up-to-date browser on a secure (https) page.') }}</Notice>
    <ViewState v-else :loading="vault.state.loading && !data" :error="error" :lines="2" @retry="load">
      <EmptyState
        v-if="data && !data.configured"
        icon="credit-card"
        :title="__('Pay faster with saved cards')"
        :description="__('Create a vault protected by a password only you know, and the checkout fills in your card for you.')"
      >
        <Button icon="lock" data-ag-action="vault-create" @click="setupOpen = true">{{ __('Create my card vault') }}</Button>
      </EmptyState>

      <div v-else-if="data" class="ag:flex ag:flex-col ag:gap-4">
        <Notice v-if="lockedUntil" tone="warning">
          {{ sprintf(__('Your card vault is locked after too many wrong passwords. Try again after %s.'), time(lockedUntil)) }}
        </Notice>

        <EmptyState v-if="!cards.length" icon="credit-card" :title="__('No cards in your vault yet.')">
          <Button icon="plus" @click="withVault(() => (addOpen = true))">{{ __('Add card') }}</Button>
        </EmptyState>

        <ul v-else class="ag:grid ag:grid-cols-[repeat(auto-fill,minmax(min(100%,16rem),20rem))] ag:gap-5">
          <!-- As many columns as fit, each the size of a card on screen (never wider than 20rem). -->
          <li v-for="card in cards" :key="card.id" class="ag:flex ag:min-w-0 ag:flex-col ag:gap-3" data-ag-widget="vault-card">
            <CreditCard :brand="card.brand" :last4="card.last4" masked :expiry="card.expires" :holder="title(card)" :holder-caption="__('Saved as')" />
            <div class="ag:flex ag:items-center ag:justify-between ag:gap-2">
              <div class="ag:min-w-0">
                <p class="ag:flex ag:flex-wrap ag:items-center ag:gap-2 ag:font-medium ag:text-text">
                  <span class="ag:truncate">{{ title(card) }}</span>
                  <Badge v-if="card.expired" tone="danger">{{ __('Expired') }}</Badge>
                </p>
                <p class="ag:text-xs ag:text-muted">
                  {{ brandLabel(card.brand) || __('Card') }} •••• {{ card.last4 }} · {{ sprintf(__('Expires %s'), card.expires) }}
                </p>
              </div>
              <div class="ag:flex ag:shrink-0 ag:items-center">
                <IconButton icon="eye" :label="__('Show card')" size="sm" :disabled="busy === card.id" data-ag-action="vault-card-reveal" @click="withVault(() => (revealing = card))" />
                <IconButton icon="edit" :label="__('Rename')" size="sm" :disabled="busy === card.id" @click="rename(card)" />
                <IconButton icon="trash" :label="__('Delete')" size="sm" :disabled="busy === card.id" data-ag-action="vault-card-delete" @click="withVault(() => (removing = card))" />
              </div>
            </div>
          </li>
        </ul>

        <p v-if="full" class="ag:text-xs ag:text-muted">{{ sprintf(__('Your vault is full (%d cards). Delete one to save another.'), data.max_cards) }}</p>

        <div class="ag:flex ag:flex-wrap ag:gap-2 ag:border-t ag:border-border ag:pt-4">
          <Button variant="ghost" size="sm" icon="key" data-ag-action="vault-password-open" @click="passwordOpen = true">{{ __('Change vault password') }}</Button>
          <Button variant="ghost" size="sm" icon="help-circle" @click="resetOpen = true">{{ __('Forgot the vault password?') }}</Button>
        </div>
      </div>
    </ViewState>

    <VaultSetupDialog v-model:open="setupOpen" />
    <VaultUnlockDialog v-model:open="unlockOpen" :vault="vault" @unlocked="unlocked" @forgot="resetOpen = true" />
    <CardAddModal v-model:open="addOpen" />
    <CardRevealModal :open="revealing !== null" :card="revealing" @update:open="!$event && (revealing = null)" />
    <VaultPasswordDialog v-model:open="passwordOpen" />
    <VaultResetDialog v-model:open="resetOpen" />

    <Modal :open="renaming !== null" :title="__('Rename card')" size="sm" @update:open="!$event && (renaming = null)">
      <form id="ag-vault-rename" @submit.prevent="saveName">
        <FormField :label="__('Nickname')">
          <Input v-model="nickname" :maxlength="40" autocomplete="off" />
        </FormField>
      </form>
      <template #footer>
        <Button variant="ghost" @click="renaming = null">{{ __('Cancel') }}</Button>
        <Button type="submit" form="ag-vault-rename">{{ __('Save') }}</Button>
      </template>
    </Modal>

    <ConfirmDialog
      :open="removing !== null"
      :title="__('Delete this card from your vault?')"
      :message="removing ? `${title(removing)} •••• ${removing.last4}` : ''"
      danger
      :confirm-label="__('Delete')"
      @update:open="!$event && (removing = null)"
      @confirm="remove"
    />
  </Card>
</template>
