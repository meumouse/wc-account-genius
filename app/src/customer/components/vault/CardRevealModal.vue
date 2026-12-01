<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import CopyValue from '@/shared/ui/CopyValue.vue';
import CreditCard from '@/shared/ui/CreditCard.vue';
import Modal from '@/shared/ui/Modal.vue';
import Progress from '@/shared/ui/Progress.vue';
import { formatExpiry, maskCardNumber } from '@/shared/cards/brands';
import { vaultErrorMessage } from '@/shared/cards/messages';
import type { VaultCard } from '@/shared/cards/vault-client';
import type { CardSecret } from '@/shared/cards/vault-crypto';
import { __, sprintf } from '@/shared/i18n';
import { useCardVault } from '../../composables/useCardVault';

/**
 * Shows a saved card in full (the vault must be open) for 30 seconds, then forgets it.
 */
const SECONDS = 30;

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{ card: VaultCard | null }>();

const vault = useCardVault();
const secret = ref<CardSecret | null>(null);
const error = ref('');
const left = ref(SECONDS);
let timer = 0;

function forget(): void {
  secret.value = null;
  window.clearInterval(timer);
}

watch(open, async (value) => {
  forget();
  error.value = '';

  if (!value || !props.card) {
    return;
  }

  try {
    secret.value = await vault.reveal(props.card);
    left.value = SECONDS;
    timer = window.setInterval(() => {
      left.value -= 1;

      if (left.value <= 0) {
        open.value = false;
      }
    }, 1000);
  } catch (reason) {
    error.value = vaultErrorMessage(reason);
  }
});

onBeforeUnmount(forget);

const number = computed(() => (secret.value ? maskCardNumber(secret.value.number) : ''));
const expiry = computed(() => (secret.value ? formatExpiry(secret.value.exp_month, secret.value.exp_year) : ''));
</script>

<template>
  <Modal v-model:open="open" :title="card?.nickname || __('Card details')" :description="__('Only on this screen, for a few seconds. Never share these numbers.')" size="sm">
    <div class="ag:flex ag:flex-col ag:gap-4" data-ag-component="vault-card-reveal">
      <p v-if="error" role="alert" class="ag:text-sm ag:text-danger">{{ error }}</p>
      <template v-else-if="secret">
        <CreditCard :number="secret.number" :holder="secret.holder" :expiry="expiry" :brand="card?.brand" />
        <CopyValue :label="__('Card number')" :value="number" />
        <div class="ag:grid ag:grid-cols-2 ag:gap-3">
          <CopyValue :label="__('Name on card')" :value="secret.holder" />
          <CopyValue :label="__('Expiry')" :value="expiry" />
        </div>
        <Progress :value="(left / SECONDS) * 100" :label="sprintf(__('Hides in %d seconds'), left)" />
      </template>
    </div>
  </Modal>
</template>
