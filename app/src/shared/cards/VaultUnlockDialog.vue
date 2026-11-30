<script setup lang="ts">
import { ref, watch } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgPasswordInput from '@/shared/ui/AgPasswordInput.vue';
import { focusFirstInvalid } from '@/shared/ui/form';
import { __ } from '@/shared/i18n';
import { vaultErrorMessage } from './messages';
import type { CardVault } from './vault-client';

/**
 * Asks for the vault password and opens the vault. Shared by the customer panel and the checkout.
 */
const open = defineModel<boolean>('open', { default: false });

const props = withDefaults(defineProps<{ vault: CardVault; description?: string; forgot?: boolean }>(), { description: '', forgot: true });

const emit = defineEmits<{ unlocked: []; forgot: [] }>();

const password = ref('');
const error = ref('');
const busy = ref(false);
const form = ref<HTMLFormElement | null>(null);

watch(open, (value) => {
  if (value) {
    password.value = '';
    error.value = '';
  }
});

async function submit(): Promise<void> {
  if (!password.value) {
    error.value = __('Enter your vault password.');
    void focusFirstInvalid(form.value);

    return;
  }

  busy.value = true;
  error.value = '';

  try {
    await props.vault.unlock(password.value);
    password.value = '';
    open.value = false;
    emit('unlocked');
  } catch (reason) {
    error.value = vaultErrorMessage(reason);
    void focusFirstInvalid(form.value);
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <AgModal v-model:open="open" :title="__('Unlock your card vault')" :description="description || __('Type the password you created for your card vault. It is not your account password.')" size="sm">
    <form ref="form" class="ag:flex ag:flex-col ag:gap-4" data-ag-component="vault-unlock" @submit.prevent="submit">
      <AgFormField :label="__('Vault password')" :error="error">
        <AgPasswordInput v-model="password" autocomplete="off" :disabled="busy" />
      </AgFormField>
      <AgButton type="submit" icon="lock" :loading="busy" data-ag-action="vault-unlock">{{ __('Unlock') }}</AgButton>
      <AgButton v-if="forgot" variant="ghost" size="sm" data-ag-action="vault-forgot" @click="open = false; emit('forgot')">{{ __('Forgot the vault password?') }}</AgButton>
    </form>
  </AgModal>
</template>
