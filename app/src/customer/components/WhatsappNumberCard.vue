<script setup lang="ts">
import { computed, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgPhoneInput from '@/shared/ui/AgPhoneInput.vue';
import { focusFirstInvalid } from '@/shared/ui/form';
import WhatsappCodeForm from './auth/WhatsappCodeForm.vue';
import { whatsappIcon } from './auth/whatsappIcon';
import { customerApi } from '../api';
import { useWhatsappCode } from '../composables/useWhatsappCode';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useFormattedPhone } from '@/shared/phone';
import type { WhatsappLoginConfig, WhatsappState } from '../types';

/**
 * Profile card of the WhatsApp number (module whatsapp_login): the number, whether the customer
 * confirmed it, and a dialog to confirm it or switch to another one. A number only becomes the
 * customer's after the code Joinotify sent to it comes back, so changing it is confirming it.
 */
const props = defineProps<{ state: WhatsappState; config: WhatsappLoginConfig }>();

const emit = defineEmits<{ update: [state: WhatsappState] }>();

const toasts = useToasts();
const open = ref(false);
const step = ref<'phone' | 'code'>('phone');
const phone = ref('');
const valid = ref<boolean | null>(null);
const phoneForm = ref<HTMLFormElement | null>(null);
const { sent, code, busy, message, errors, bindForm, clear, send, confirm } = useWhatsappCode();

const hasNumber = computed(() => props.state.number !== '');
const numberLabel = useFormattedPhone(() => props.state.number);

/** Open the dialog: straight to the code for the current number, or to the number field. */
function start(mode: 'confirm' | 'change'): void {
  clear();
  code.value = '';
  phone.value = mode === 'confirm' || hasNumber.value ? props.state.number : '';
  step.value = 'phone';
  open.value = true;

  if (mode === 'confirm') {
    void requestCode();
  }
}

async function requestCode(): Promise<boolean> {
  if (step.value === 'phone' && valid.value === false) {
    errors.value = { phone: __('Enter a valid WhatsApp number.') };
    void focusFirstInvalid(phoneForm.value);

    return false;
  }

  const sentCode = await send(() => customerApi.whatsappAccountCode(phone.value), () => (step.value = 'code'));

  if (!sentCode) {
    void focusFirstInvalid(phoneForm.value);
  }

  return sentCode;
}

async function confirmNumber(): Promise<void> {
  const state = await confirm(() => customerApi.whatsappConfirm(phone.value, code.value));

  if (state) {
    emit('update', state);
    open.value = false;
    toasts.success(__('Your WhatsApp number is confirmed.'));
  }
}
</script>

<template>
  <AgCard :title="__('WhatsApp')" data-ag-component="whatsapp-number">
    <template #actions>
      <AgButton v-if="hasNumber && !state.verified" size="sm" :icon="whatsappIcon" data-ag-action="whatsapp-confirm" @click="start('confirm')">{{ __('Confirm') }}</AgButton>
      <AgButton variant="outline" size="sm" :icon="hasNumber ? 'edit' : 'plus'" data-ag-action="whatsapp-change" @click="start('change')">
        {{ hasNumber ? __('Change') : __('Add') }}
      </AgButton>
    </template>

    <div class="ag:flex ag:flex-col ag:gap-2">
      <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
        <span class="ag:text-sm ag:font-medium ag:text-text">{{ hasNumber ? numberLabel : __('No number yet.') }}</span>
        <AgBadge v-if="hasNumber && state.verified" tone="success" icon="check-circle">{{ __('Confirmed') }}</AgBadge>
        <AgBadge v-else-if="hasNumber" tone="warning" icon="alert-triangle">{{ __('Not confirmed') }}</AgBadge>
      </div>
      <p class="ag:text-sm ag:text-muted">
        {{
          state.verified
            ? __('Updates about your orders go to this number, and you can sign in with a code sent to it.')
            : __('Confirm your number to receive updates about your orders on WhatsApp and to sign in with a code.')
        }}
      </p>
    </div>

    <AgModal v-model:open="open" :title="__('Confirm your WhatsApp')" :description="step === 'phone' ? __('We send a code to the number to confirm it is yours.') : ''">
      <div class="ag:flex ag:flex-col ag:gap-5">
        <AgNotice v-if="message" tone="error">{{ message }}</AgNotice>

        <form v-if="step === 'phone'" ref="phoneForm" class="ag:flex ag:flex-col ag:gap-5" @submit.prevent="requestCode">
          <AgFormField :label="__('WhatsApp')" :error="errors.phone" required>
            <AgPhoneInput v-model="phone" v-model:valid="valid" :default-country="config.default_country" />
          </AgFormField>
          <AgButton type="submit" block :icon="whatsappIcon" :loading="busy" :disabled="phone === ''" data-ag-action="whatsapp-send-code">{{ __('Send code') }}</AgButton>
        </form>

        <WhatsappCodeForm
          v-else
          :ref="bindForm"
          v-model="code"
          :phone="sent?.phone ?? ''"
          :code-length="sent?.code_length ?? config.code_length ?? 6"
          :submit-label="__('Confirm number')"
          :busy="busy"
          :error="errors.code"
          @submit="confirmNumber"
          @resend="requestCode"
          @change="(step = 'phone'), clear()"
        />
      </div>
    </AgModal>
  </AgCard>
</template>
