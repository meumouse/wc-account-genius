<script setup lang="ts">
import { ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgPhoneInput from '@/shared/ui/AgPhoneInput.vue';
import { focusFirstInvalid } from '@/shared/ui/form';
import type { ButtonSize } from '@/shared/ui/button';
import WhatsappCodeForm from './WhatsappCodeForm.vue';
import { whatsappIcon } from './whatsappIcon';
import { customerApi } from '../../api';
import { useWhatsappCode } from '../../composables/useWhatsappCode';
import { __ } from '@/shared/i18n';
import type { WhatsappLoginConfig } from '../../types';

/**
 * Sign in with WhatsApp (module `whatsapp_login`): the customer types their number, Joinotify sends
 * a code to it, and the code signs them in. Two steps on one screen; `password` asks the sign in
 * screen for the e-mail and password form.
 */
const props = withDefaults(defineProps<{ config: WhatsappLoginConfig; size?: ButtonSize }>(), { size: 'md' });

const emit = defineEmits<{ password: []; step: [step: 'phone' | 'code'] }>();

const step = ref<'phone' | 'code'>('phone');
const phone = ref('');
const country = ref(props.config.default_country ?? '');
const remember = ref(true);
const { sent, code, busy, message, errors, bindForm, clear, send, confirm } = useWhatsappCode();

function show(next: 'phone' | 'code'): void {
  step.value = next;
  emit('step', next);
}

const phoneForm = ref<HTMLFormElement | null>(null);

async function requestCode(): Promise<boolean> {
  const sentCode = await send(() => customerApi.whatsappRequestCode(phone.value), () => show('code'));

  if (!sentCode) {
    void focusFirstInvalid(phoneForm.value);
  }

  return sentCode;
}

async function verify(): Promise<void> {
  const signedIn = await confirm(() => customerApi.whatsappVerifyCode(phone.value, code.value, remember.value));

  if (signedIn) {
    // A new auth cookie needs a new REST nonce: reload the account page.
    busy.value = true;
    window.location.reload();
  }
}

function changeNumber(): void {
  code.value = '';
  clear();
  show('phone');
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-5" data-ag-component="whatsapp-login" :data-ag-step="step">
    <AgNotice v-if="message" tone="error">{{ message }}</AgNotice>

    <form v-if="step === 'phone'" ref="phoneForm" class="ag:flex ag:flex-col ag:gap-5" @submit.prevent="requestCode">
      <AgFormField :label="__('WhatsApp')" :hint="__('Use the WhatsApp number linked to your account.')" :error="errors.phone" required>
        <AgPhoneInput v-model="phone" v-model:country="country" :default-country="config.default_country" :size="size === 'sm' ? 'sm' : size" />
      </AgFormField>
      <AgButton type="submit" block :icon="whatsappIcon" :size="size" :loading="busy" :disabled="phone === ''" data-ag-action="whatsapp-send-code">
        {{ __('Send code') }}
      </AgButton>
    </form>

    <WhatsappCodeForm
      v-else
      :ref="bindForm"
      v-model="code"
      :phone="sent?.phone ?? ''"
      :code-length="sent?.code_length ?? config.code_length ?? 6"
      :submit-label="__('Sign in')"
      :busy="busy"
      :error="errors.code"
      :size="size"
      @submit="verify"
      @resend="requestCode"
      @change="changeNumber"
    >
      <AgCheckbox v-model="remember" :label="__('Remember me')" />
    </WhatsappCodeForm>

    <AgButton variant="outline" block :size="size" icon="envelope" data-ag-action="show-password-login" @click="emit('password')">
      {{ __('Sign in with email and password') }}
    </AgButton>
  </div>
</template>
