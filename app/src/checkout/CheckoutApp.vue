<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import { createApiClient } from '@/shared/api/client';
import { brandLabel } from '@/shared/cards/brands';
import { vaultErrorMessage, vaultSupported } from '@/shared/cards/messages';
import { createCardVault, type VaultCard } from '@/shared/cards/vault-client';
import VaultUnlockDialog from '@/shared/cards/VaultUnlockDialog.vue';
import { __, sprintf } from '@/shared/i18n';
import { fillFields, findFields, locate, type Located } from './fill';
import type { CheckoutConfig } from './types';

/**
 * "Fill with a saved card" on the checkout. The button is teleported into the fields box of the
 * chosen payment method whenever that box has fields it can fill; the dialogs live in this app's
 * root at the end of the page. The card is opened only on this device, right before filling.
 */
const props = defineProps<{ config: CheckoutConfig }>();

const vault = createCardVault(createApiClient({ restUrl: props.config.restUrl, nonce: props.config.nonce }), {
  userId: props.config.userId,
  lockMinutes: props.config.lockMinutes,
});

const located = shallowRef<Located | null>(null);
const host = shallowRef<HTMLElement | null>(null);
const choosing = ref(false);
const unlocking = ref(false);
const status = ref('');
const error = ref('');
let pending: VaultCard | null = null;
let frame = 0;
let observer: MutationObserver | null = null;

const cards = computed(() => vault.state.data?.cards ?? []);
const title = (card: VaultCard) => card.nickname || brandLabel(card.brand) || __('Card');

function fillable(found: Located): boolean {
  return Boolean(window.accountGeniusCardFillers?.[found.gateway]) || findFields(found.container, props.config.adapters[found.gateway]) !== null;
}

/** Put the button in the box of the chosen method (or take it away). */
function scan(): void {
  frame = 0;

  const found = locate();

  if (!found || !fillable(found)) {
    located.value = null;
    host.value = null;

    return;
  }

  let element = found.container.querySelector<HTMLElement>(':scope > .ag-vault-fill');

  if (!element) {
    element = document.createElement('div');
    element.className = 'ag-vault-fill';
    element.dataset.agTheme = 'light';
    found.container.prepend(element);
  }

  if (located.value?.gateway !== found.gateway || located.value.container !== found.container) {
    status.value = '';
    error.value = '';
  }

  located.value = found;

  if (host.value !== element) {
    host.value = element;
  }
}

function schedule(): void {
  if (!frame) {
    frame = window.requestAnimationFrame(scan);
  }
}

onMounted(() => {
  if (!vaultSupported()) {
    return;
  }

  vault.load().catch(() => undefined);
  scan();

  // The classic checkout re-renders the payment methods on every update; the block re-renders
  // its own. Radio changes create no mutation, hence the change listener.
  observer = new MutationObserver(schedule);
  observer.observe(document.body, { childList: true, subtree: true });
  document.addEventListener('change', schedule);
  window.jQuery?.(document.body).on('updated_checkout payment_method_selected', schedule);
});

onBeforeUnmount(() => {
  observer?.disconnect();
  document.removeEventListener('change', schedule);
  window.jQuery?.(document.body).off('updated_checkout payment_method_selected', schedule);
});

function start(): void {
  status.value = '';
  error.value = '';

  if (cards.value.length === 1 && !cards.value[0].expired) {
    void use(cards.value[0]);
  } else {
    choosing.value = true;
  }
}

async function use(card: VaultCard): Promise<void> {
  choosing.value = false;

  if (!vault.state.unlocked) {
    pending = card;
    unlocking.value = true;

    return;
  }

  const target = located.value;

  if (!target) {
    return;
  }

  try {
    const secret = await vault.reveal(card);
    const filler = window.accountGeniusCardFillers?.[target.gateway];
    let filled = false;

    if (filler) {
      filled = await filler({ container: target.container, card: secret });
    } else {
      const fields = findFields(target.container, props.config.adapters[target.gateway]);

      if (fields) {
        fillFields(fields, secret);
        filled = true;
      }
    }

    secret.number = '';

    if (!filled) {
      error.value = __('The card fields of this payment method could not be filled.');

      return;
    }

    status.value = sprintf(__('Filled with %1$s •••• %2$s. Type the security code to finish.'), title(card), card.last4);
    vault.markUsed(card).catch(() => undefined);
  } catch (reason) {
    error.value = vaultErrorMessage(reason);
  }
}

function unlocked(): void {
  const card = pending;

  pending = null;

  if (card) {
    void use(card);
  }
}
</script>

<template>
  <div data-ag-portal />

  <Teleport v-if="host && cards.length" :to="host">
    <div class="ag:my-3 ag:flex ag:flex-col ag:items-start ag:gap-1.5" data-ag-component="vault-fill">
      <AgButton variant="outline" size="sm" icon="credit-card" data-ag-action="vault-fill" @click="start">{{ __('Fill with a saved card') }}</AgButton>
      <p v-if="status" role="status" class="ag:text-xs ag:text-(--ag-color-muted)">{{ status }}</p>
      <p v-if="error" role="alert" class="ag:text-xs ag:text-(--ag-color-danger)">{{ error }}</p>
    </div>
  </Teleport>

  <AgModal v-model:open="choosing" :title="__('Choose a saved card')" :description="__('The card fields are filled in on this device. You type the security code.')" size="sm">
    <ul class="ag:flex ag:flex-col ag:gap-2" data-ag-component="vault-card-picker">
      <li v-for="card in cards" :key="card.id">
        <AgButton variant="outline" block icon="credit-card" :disabled="card.expired" class="ag:justify-start" @click="use(card)">
          <span class="ag:flex ag:min-w-0 ag:flex-1 ag:justify-between ag:gap-3">
            <span class="ag:truncate">{{ title(card) }} •••• {{ card.last4 }}</span>
            <span class="ag:shrink-0 ag:text-muted">{{ card.expired ? __('Expired') : card.expires }}</span>
          </span>
        </AgButton>
      </li>
    </ul>
  </AgModal>

  <VaultUnlockDialog v-model:open="unlocking" :vault="vault" :forgot="false" :description="__('Type your vault password to fill in the card. It is not your account password.')" @unlocked="unlocked" />
</template>
