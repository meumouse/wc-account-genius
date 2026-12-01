<script setup lang="ts">
import { computed, ref } from 'vue';
import Button from '@/shared/ui/Button.vue';
import Icon from '@/shared/icons/Icon.vue';
import FormField from '@/shared/ui/FormField.vue';
import Input from '@/shared/ui/Input.vue';
import Link from '@/shared/ui/Link.vue';
import Notice from '@/shared/ui/Notice.vue';
import PasswordInput from '@/shared/ui/PasswordInput.vue';
import AuthFrame from '../../components/AuthFrame.vue';
import { useAuthPlain } from '../../components/authFrame';
import { customerApi } from '../../api';
import { __ } from '@/shared/i18n';
import { useSession } from '../../stores/session';

/**
 * Lost password: request the reset e-mail, or, when the visitor followed the e-mail link (WooCommerce
 * stores the key in a cookie and redirects here), set the new password.
 */
const session = useSession();
const reset = computed(() => session.boot.reset);
const login = ref('');
const password = ref('');
const confirm = ref('');
const busy = ref(false);
const sent = ref(false);
const done = ref(false);
const message = ref('');
const plain = useAuthPlain();
const buttonSize = computed(() => (plain.value ? 'lg' : 'md'));

async function request(): Promise<void> {
  busy.value = true;
  message.value = '';

  try {
    await customerApi.lostPassword(login.value);
    sent.value = true;
  } catch (reason) {
    message.value = reason instanceof Error ? reason.message : String(reason);
  } finally {
    busy.value = false;
  }
}

async function save(): Promise<void> {
  message.value = '';

  if (password.value !== confirm.value) {
    message.value = __('Passwords do not match.');

    return;
  }

  busy.value = true;

  try {
    await customerApi.resetPassword(reset.value?.login ?? '', reset.value?.key ?? '', password.value);
    done.value = true;
  } catch (reason) {
    message.value = reason instanceof Error ? reason.message : String(reason);
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <AuthFrame
    :title="reset ? __('Set a new password') : __('Lost your password?')"
    :description="reset ? '' : __('Please enter your username or email address. You will receive a link to create a new password via email.')"
    data-ag-view="lost-password"
  >
    <Notice v-if="message" tone="error">{{ message }}</Notice>

    <template v-if="reset">
      <Notice v-if="!reset.valid" tone="error">{{ __('This password reset link is invalid or has expired. Request a new one.') }}</Notice>
      <Notice v-else-if="done" tone="success">{{ __('Your password has been reset successfully.') }}</Notice>
      <form v-else class="ag:flex ag:flex-col ag:gap-5" @submit.prevent="save">
        <FormField :label="__('New password')" required>
          <PasswordInput v-model="password" name="new-password" autocomplete="new-password" show-strength />
        </FormField>
        <FormField :label="__('Re-enter new password')" required>
          <PasswordInput v-model="confirm" name="confirm-password" autocomplete="new-password" />
        </FormField>
        <Button type="submit" block :size="buttonSize" :loading="busy">{{ __('Save') }}</Button>
      </form>
    </template>

    <template v-else>
      <Notice v-if="sent" tone="success">{{ __('If an account exists for this address, a password reset email is on its way. Check your inbox.') }}</Notice>
      <form v-else class="ag:flex ag:flex-col ag:gap-5" @submit.prevent="request">
        <FormField :label="__('Username or email')" required>
          <Input v-model="login" name="username" autocomplete="username" icon="envelope" :spellcheck="false" autocapitalize="none" />
        </FormField>
        <Button type="submit" block :size="buttonSize" :loading="busy">{{ __('Reset password') }}</Button>
      </form>
    </template>

    <template #footer>
      <Link to="/" class="ag:font-medium">
        <Icon icon="chevron-left" :size="16" />
        {{ __('Back to login') }}
      </Link>
    </template>
  </AuthFrame>
</template>
