<script setup lang="ts">
import { ref, useId, watch } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgPasswordInput from '@/shared/ui/AgPasswordInput.vue';
import { focusFirstInvalid } from '@/shared/ui/form';
import { vaultErrorMessage } from '@/shared/cards/messages';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import { useCardVault } from '../../composables/useCardVault';

/**
 * Resets a vault whose password was forgotten: deletes the saved cards (they can't be opened
 * without it). Confirmed with the account password or, for accounts without one (Google,
 * WhatsApp), a code sent by e-mail.
 */
const open = defineModel<boolean>('open', { default: false });
const formId = `ag-vault-reset-${useId()}`;

const vault = useCardVault();
const toasts = useToasts();
const mode = ref<'password' | 'code'>('password');
const password = ref('');
const code = ref('');
const sentTo = ref('');
const error = ref('');
const busy = ref(false);

watch(open, () => {
  mode.value = 'password';
  password.value = '';
  code.value = '';
  sentTo.value = '';
  error.value = '';
});

async function sendCode(): Promise<void> {
  busy.value = true;
  error.value = '';

  try {
    sentTo.value = (await vault.sendResetCode()).email;
    mode.value = 'code';
  } catch (reason) {
    error.value = vaultErrorMessage(reason);
  } finally {
    busy.value = false;
  }
}

async function submit(): Promise<void> {
  const proof = mode.value === 'password' ? { password: password.value } : { code: code.value.trim() };

  if (!Object.values(proof)[0]) {
    error.value = mode.value === 'password' ? __('Enter your account password.') : __('Enter the code from the e-mail.');
    void focusFirstInvalid(document.getElementById(formId));

    return;
  }

  busy.value = true;
  error.value = '';

  try {
    await vault.reset(proof);
    open.value = false;
    toasts.success(__('Your card vault was reset. Create a new one to save cards again.'));
  } catch (reason) {
    error.value = vaultErrorMessage(reason);
    void focusFirstInvalid(document.getElementById(formId));
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <AgModal v-model:open="open" :title="__('Reset the card vault')" size="sm">
    <form :id="formId" class="ag:flex ag:flex-col ag:gap-4" data-ag-component="vault-reset" @submit.prevent="submit">
      <AgNotice tone="warning">{{ __('Without the vault password nobody can open your saved cards, so resetting deletes them. You can save them again afterwards.') }}</AgNotice>
      <template v-if="mode === 'password'">
        <AgFormField :label="__('Account password')" :hint="__('The password you use to sign in to the store.')" :error="error">
          <AgPasswordInput v-model="password" autocomplete="current-password" :disabled="busy" />
        </AgFormField>
        <AgButton variant="ghost" size="sm" icon="envelope" :disabled="busy" data-ag-action="vault-reset-code" @click="sendCode">
          {{ __('I don\'t have a password: send a code by e-mail') }}
        </AgButton>
      </template>
      <AgFormField v-else :label="__('Code')" :hint="sprintf(__('We sent a code to %s.'), sentTo)" :error="error">
        <AgInput v-model="code" name="one-time-code" inputmode="numeric" autocomplete="one-time-code" :maxlength="6" :disabled="busy" />
      </AgFormField>
    </form>
    <template #footer>
      <AgButton variant="ghost" :disabled="busy" @click="open = false">{{ __('Cancel') }}</AgButton>
      <AgButton type="submit" :form="formId" variant="danger" icon="trash" :loading="busy" data-ag-action="vault-reset">{{ __('Delete cards and reset') }}</AgButton>
    </template>
  </AgModal>
</template>
