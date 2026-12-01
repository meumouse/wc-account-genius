<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgOtpInput from '@/shared/ui/AgOtpInput.vue';
import type { ButtonSize } from '@/shared/ui/button';
import { __, sprintf } from '@/shared/i18n';

/**
 * The code step of every WhatsApp flow (sign in, registration, confirming a number in the profile):
 * where the code went, the code boxes (submitted once full), the main button, "Resend code" with its
 * countdown and "Change number". The parent sends and checks the code; `restart(seconds)` starts the
 * countdown after each code it sends (or after a 429 with `retry_after`).
 */
const code = defineModel<string>({ default: '' });

const props = withDefaults(
  defineProps<{
    /** Masked number the code went to. */
    phone: string;
    codeLength?: number;
    submitLabel: string;
    busy?: boolean;
    error?: string;
    size?: ButtonSize;
  }>(),
  { codeLength: 6, busy: false, error: '', size: 'md' },
);

const emit = defineEmits<{ submit: [code: string]; resend: []; change: [] }>();

const otp = ref<InstanceType<typeof AgOtpInput> | null>(null);
const wait = ref(0);
let timer: ReturnType<typeof setInterval> | undefined;

function restart(seconds: number): void {
  clearInterval(timer);
  wait.value = Math.max(0, Math.round(seconds));
  timer = setInterval(() => {
    wait.value = Math.max(0, wait.value - 1);

    if (wait.value === 0) {
      clearInterval(timer);
    }
  }, 1000);
}

onBeforeUnmount(() => clearInterval(timer));

/** `value` comes from the boxes' `complete` event: the model passed down here is a tick behind it. */
function submit(value: string = code.value): void {
  if (!props.busy && value.length >= props.codeLength) {
    emit('submit', value);
  }
}

const sentTo = computed(() =>
  /* translators: 1: number of digits, 2: masked phone number */
  sprintf(__('Enter the %1$d-digit code we sent to the WhatsApp %2$s.'), props.codeLength, props.phone),
);

const resendLabel = computed(() => {
  if (wait.value === 0) {
    return __('Resend code');
  }

  /* translators: %s: time left, e.g. 0:45 */
  return sprintf(__('Resend code in %s'), `${Math.floor(wait.value / 60)}:${String(wait.value % 60).padStart(2, '0')}`);
});

defineExpose({ restart, focus: () => otp.value?.focus() });
</script>

<template>
  <form class="ag:flex ag:flex-col ag:gap-5" data-ag-component="whatsapp-code" @submit.prevent="submit()">
    <p class="ag:text-sm ag:text-muted" aria-live="polite">{{ sentTo }}</p>
    <AgFormField :label="__('Verification code')" :error="error" required>
      <AgOtpInput ref="otp" v-model="code" :length="codeLength" :size="size" :disabled="busy" @complete="submit" />
    </AgFormField>
    <slot />
    <AgButton type="submit" block :size="size" :loading="busy" :disabled="code.length < codeLength" data-ag-action="whatsapp-verify">
      {{ submitLabel }}
    </AgButton>
    <div class="ag:flex ag:flex-wrap ag:items-center ag:justify-center ag:gap-2">
      <AgButton variant="ghost" size="sm" :disabled="wait > 0 || busy" data-ag-action="whatsapp-resend" @click="emit('resend')">
        {{ resendLabel }}
      </AgButton>
      <AgButton variant="ghost" size="sm" :disabled="busy" data-ag-action="whatsapp-change-number" @click="emit('change')">
        {{ __('Change number') }}
      </AgButton>
    </div>
  </form>
</template>
