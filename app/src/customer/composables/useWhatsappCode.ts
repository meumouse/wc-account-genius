import { nextTick, ref } from 'vue';
import { ApiError } from '@/shared/api/client';
import type WhatsappCodeForm from '../components/auth/WhatsappCodeForm.vue';
import type { WhatsappCodeSent } from '../types';

/**
 * State of a WhatsApp code flow (sign in, registration, confirming a number): the code sent, the code
 * typed, the busy flag and the errors (field errors under their field, the rest in `message`).
 * Bind the WhatsappCodeForm with `:ref="bindForm"`: sending a code starts its countdown and focuses
 * it, and a 429 with `retry_after` restarts the countdown.
 */
export function useWhatsappCode() {
  const sent = ref<WhatsappCodeSent | null>(null);
  const code = ref('');
  const busy = ref(false);
  const message = ref('');
  const errors = ref<Record<string, string>>({});
  const form = ref<InstanceType<typeof WhatsappCodeForm> | null>(null);

  function bindForm(element: unknown): void {
    form.value = (element as InstanceType<typeof WhatsappCodeForm> | null) ?? null;
  }

  function clear(): void {
    message.value = '';
    errors.value = {};
  }

  function fail(reason: unknown): void {
    message.value = reason instanceof Error ? reason.message : String(reason);
    errors.value = reason instanceof ApiError ? reason.fields : {};

    // Field errors show under their field; the notice is for everything else.
    if (Object.keys(errors.value).length > 0) {
      message.value = '';
    }

    const retry = reason instanceof ApiError ? reason.data.retry_after : undefined;

    if (reason instanceof ApiError && reason.status === 429 && typeof retry === 'number' && retry > 0) {
      form.value?.restart(retry);
    }
  }

  /** Send a code; `shown` switches to the code step (it must render before the countdown starts). */
  async function send(task: () => Promise<WhatsappCodeSent>, shown: () => void = () => {}): Promise<boolean> {
    if (busy.value) {
      return false;
    }

    busy.value = true;
    clear();

    try {
      sent.value = await task();
      code.value = '';
      busy.value = false;
      shown();
      await nextTick();
      form.value?.restart(sent.value.resend_in);
      form.value?.focus();

      return true;
    } catch (reason) {
      busy.value = false;
      fail(reason);

      return false;
    }
  }

  /** Check the code (the task posts it); null when refused, with the boxes cleared and focused. */
  async function confirm<T>(task: () => Promise<T>): Promise<T | null> {
    if (busy.value) {
      return null;
    }

    busy.value = true;
    clear();

    try {
      return await task();
    } catch (reason) {
      code.value = '';
      // The boxes are disabled while busy: enable them before the focus moves there.
      busy.value = false;
      fail(reason);
      await nextTick();
      form.value?.focus();

      return null;
    } finally {
      busy.value = false;
    }
  }

  return { sent, code, busy, message, errors, bindForm, clear, fail, send, confirm };
}
