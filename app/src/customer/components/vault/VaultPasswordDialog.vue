<script setup lang="ts">
import { ref, useId, watch } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgPasswordInput from '@/shared/ui/AgPasswordInput.vue';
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
  <AgModal v-model:open="open" :title="__('Change the vault password')" size="sm">
    <form :id="formId" class="ag:flex ag:flex-col ag:gap-4" data-ag-component="vault-password" @submit.prevent="submit">
      <AgFormField :label="__('Current vault password')" :error="errors.current" required>
        <AgPasswordInput v-model="current" autocomplete="off" :disabled="busy" />
      </AgFormField>
      <AgFormField :label="__('New vault password')" :error="errors.next" required>
        <AgPasswordInput v-model="next" autocomplete="new-password" show-strength :disabled="busy" />
      </AgFormField>
      <AgFormField :label="__('Repeat the new vault password')" :error="errors.confirm" required>
        <AgPasswordInput v-model="confirm" autocomplete="new-password" :disabled="busy" />
      </AgFormField>
    </form>
    <template #footer>
      <AgButton variant="ghost" :disabled="busy" @click="open = false">{{ __('Cancel') }}</AgButton>
      <AgButton type="submit" :form="formId" :loading="busy" data-ag-action="vault-password">{{ __('Change password') }}</AgButton>
    </template>
  </AgModal>
</template>
