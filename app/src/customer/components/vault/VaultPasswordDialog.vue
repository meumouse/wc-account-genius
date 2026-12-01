<script setup lang="ts">
import { ref, useId, watch } from 'vue';
import Button from '@/shared/ui/Button.vue';
import FormField from '@/shared/ui/FormField.vue';
import Modal from '@/shared/ui/Modal.vue';
import PasswordInput from '@/shared/ui/PasswordInput.vue';
import { focusFirstInvalid } from '@/shared/ui/form';
import { vaultErrorMessage } from '@/shared/cards/messages';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useCardVault } from '../../composables/useCardVault';

/**
 * Changes the vault password. The saved cards stay: only the key that opens them is wrapped again.
 */
const open = defineModel<boolean>('open', { default: false });
const formId = `ag-vault-password-${useId()}`;

const vault = useCardVault();
const toasts = useToasts();
const current = ref('');
const next = ref('');
const confirm = ref('');
const errors = ref<{ current?: string; next?: string; confirm?: string }>({});
const busy = ref(false);

watch(open, () => {
  current.value = '';
  next.value = '';
  confirm.value = '';
  errors.value = {};
});

async function submit(): Promise<void> {
  errors.value = {};

  if (!current.value) {
    errors.value.current = __('Enter your vault password.');
  }

  if (next.value.length < 8) {
    errors.value.next = __('Use at least 8 characters.');
  } else if (next.value !== confirm.value) {
    errors.value.confirm = __('The passwords do not match.');
  }

  if (Object.keys(errors.value).length) {
    void focusFirstInvalid(document.getElementById(formId));

    return;
  }

  busy.value = true;

  try {
    await vault.changePassword(current.value, next.value);
    open.value = false;
    toasts.success(__('Your vault password was changed.'));
  } catch (reason) {
    errors.value.current = vaultErrorMessage(reason);
    void focusFirstInvalid(document.getElementById(formId));
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <Modal v-model:open="open" :title="__('Change the vault password')" size="sm">
    <form :id="formId" class="ag:flex ag:flex-col ag:gap-4" data-ag-component="vault-password" @submit.prevent="submit">
      <FormField :label="__('Current vault password')" :error="errors.current" required>
        <PasswordInput v-model="current" autocomplete="off" :disabled="busy" />
      </FormField>
      <FormField :label="__('New vault password')" :error="errors.next" required>
        <PasswordInput v-model="next" autocomplete="new-password" show-strength :disabled="busy" />
      </FormField>
      <FormField :label="__('Repeat the new vault password')" :error="errors.confirm" required>
        <PasswordInput v-model="confirm" autocomplete="new-password" :disabled="busy" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="ghost" :disabled="busy" @click="open = false">{{ __('Cancel') }}</Button>
      <Button type="submit" :form="formId" :loading="busy" data-ag-action="vault-password">{{ __('Change password') }}</Button>
    </template>
  </Modal>
</template>
