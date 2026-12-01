<script setup lang="ts">
import { ref, useId, watch } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgPasswordInput from '@/shared/ui/AgPasswordInput.vue';
import { focusFirstInvalid } from '@/shared/ui/form';
import { vaultErrorMessage } from '@/shared/cards/messages';
import { __ } from '@/shared/i18n';
import { useCardVault } from '../../composables/useCardVault';

/**
 * Creates the card vault: explains how it works, asks for a vault password (twice) and for the
 * customer to accept that a forgotten password deletes the cards.
 */
const open = defineModel<boolean>('open', { default: false });
const formId = `ag-vault-setup-${useId()}`;

const emit = defineEmits<{ created: [] }>();

const vault = useCardVault();
const password = ref('');
const confirm = ref('');
const understood = ref(false);
const errors = ref<{ password?: string; confirm?: string; understood?: string; form?: string }>({});
const busy = ref(false);

watch(open, (value) => {
  if (value) {
    password.value = '';
    confirm.value = '';
    understood.value = false;
    errors.value = {};
  }
});

const points = [
  { icon: 'lock', text: __('Your cards are encrypted on this device with your vault password. The store can\'t read them.') },
  { icon: 'shield', text: __('The security code is never saved: you type it at checkout.') },
  { icon: 'key', text: __('Use a password different from your account password. Nobody can recover it for you.') },
];

async function submit(): Promise<void> {
  errors.value = {};

  if (password.value.length < 8) {
    errors.value.password = __('Use at least 8 characters.');
  } else if (password.value !== confirm.value) {
    errors.value.confirm = __('The passwords do not match.');
  }

  if (!understood.value) {
    errors.value.understood = __('Confirm that you understand.');
  }

  if (Object.keys(errors.value).length) {
    void focusFirstInvalid(document.getElementById(formId));

    return;
  }

  busy.value = true;

  try {
    await vault.setup(password.value);
    password.value = '';
    confirm.value = '';
    open.value = false;
    emit('created');
  } catch (reason) {
    errors.value.form = vaultErrorMessage(reason);
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <AgModal v-model:open="open" :title="__('Create your card vault')" :description="__('Save cards in your account and fill them in at checkout.')">
    <form :id="formId" class="ag:flex ag:flex-col ag:gap-4" data-ag-component="vault-setup" @submit.prevent="submit">
      <ul class="ag:flex ag:flex-col ag:gap-2 ag:rounded-(--ag-card-radius) ag:bg-surface-muted ag:p-4 ag:text-sm ag:text-text">
        <li v-for="point in points" :key="point.icon" class="ag:flex ag:items-start ag:gap-2">
          <AgIcon :icon="point.icon" :size="18" class="ag:mt-0.5 ag:shrink-0 ag:text-primary" />
          <span>{{ point.text }}</span>
        </li>
      </ul>
      <AgFormField :label="__('Vault password')" :error="errors.password" required>
        <AgPasswordInput v-model="password" autocomplete="new-password" show-strength :disabled="busy" />
      </AgFormField>
      <AgFormField :label="__('Repeat the vault password')" :error="errors.confirm" required>
        <AgPasswordInput v-model="confirm" autocomplete="new-password" :disabled="busy" />
      </AgFormField>
      <AgFormField :error="errors.understood">
        <AgCheckbox v-model="understood" :label="__('I understand that if I forget this password, the vault is reset and my saved cards are deleted.')" />
      </AgFormField>
      <p v-if="errors.form" role="alert" class="ag:text-sm ag:text-danger">{{ errors.form }}</p>
    </form>
    <template #footer>
      <AgButton variant="ghost" :disabled="busy" @click="open = false">{{ __('Cancel') }}</AgButton>
      <AgButton type="submit" :form="formId" icon="lock" :loading="busy" data-ag-action="vault-setup">{{ __('Create vault') }}</AgButton>
    </template>
  </AgModal>
</template>
