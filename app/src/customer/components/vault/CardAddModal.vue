<script setup lang="ts">
import { computed, ref, useId, watch } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCardForm from '@/shared/ui/AgCardForm.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import { focusFirstInvalid } from '@/shared/ui/form';
import { validateCard, type CardValues } from '@/shared/cards/brands';
import { cardErrorMessage, vaultErrorMessage } from '@/shared/cards/messages';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useCardVault } from '../../composables/useCardVault';
import { useSession } from '../../stores/session';

/**
 * Adds a card to the open vault: the 3D card follows what is typed, the values are checked (Luhn,
 * accepted brands, expiry) and encrypted on this device before they are sent.
 */
const open = defineModel<boolean>('open', { default: false });
const formId = `ag-vault-card-${useId()}`;

const vault = useCardVault();
const toasts = useToasts();
const session = useSession();
const brands = computed(() => (Array.isArray(session.settings('card_vault').brands) ? (session.settings('card_vault').brands as string[]) : []));

const empty = (): CardValues => ({ number: '', holder: '', expiry: '' });
const values = ref<CardValues>(empty());
const nickname = ref('');
const errors = ref<Partial<Record<keyof CardValues, string>>>({});
const failure = ref('');
const busy = ref(false);

watch(open, (value) => {
  values.value = empty();
  nickname.value = '';
  errors.value = {};
  failure.value = '';

  if (!value) {
    busy.value = false;
  }
});

async function submit(): Promise<void> {
  const codes = validateCard(values.value, brands.value);

  errors.value = Object.fromEntries(Object.entries(codes).map(([field, code]) => [field, cardErrorMessage(code, values.value)]));
  failure.value = '';

  if (Object.keys(errors.value).length) {
    void focusFirstInvalid(document.getElementById(formId));

    return;
  }

  busy.value = true;

  try {
    await vault.addCard(values.value, nickname.value.trim());
    values.value = empty();
    open.value = false;
    toasts.success(__('Card saved in your vault.'));
  } catch (reason) {
    failure.value = vaultErrorMessage(reason);
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <AgModal v-model:open="open" :title="__('Add a card')" :description="__('Encrypted on this device before it is saved.')">
    <form :id="formId" data-ag-component="vault-card-add" @submit.prevent="submit">
      <AgCardForm v-model="values" :errors="errors" :disabled="busy">
        <AgFormField :label="__('Nickname (optional)')">
          <AgInput v-model="nickname" :maxlength="40" :placeholder="__('Personal')" :disabled="busy" autocomplete="off" />
        </AgFormField>
      </AgCardForm>
      <p v-if="failure" role="alert" class="ag:mt-4 ag:text-sm ag:text-danger">{{ failure }}</p>
    </form>
    <template #footer>
      <AgButton variant="ghost" :disabled="busy" @click="open = false">{{ __('Cancel') }}</AgButton>
      <AgButton type="submit" :form="formId" icon="check" :loading="busy" data-ag-action="vault-card-save">{{ __('Save card') }}</AgButton>
    </template>
  </AgModal>
</template>
