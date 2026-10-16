<script setup lang="ts">
import { computed, ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgLink from '@/shared/ui/AgLink.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgPasswordInput from '@/shared/ui/AgPasswordInput.vue';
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
    message.value = __('Passwords do not match.', 'wc-account-genius');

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
  <AgCard data-ag-view="lost-password">
    <div class="ag:flex ag:flex-col ag:gap-5">
      <h1 class="ag:text-xl ag:text-(--ag-heading-color) ag:[font-weight:var(--ag-heading-weight)]">
        {{ reset ? __('Set a new password', 'wc-account-genius') : __('Lost your password?', 'wc-account-genius') }}
      </h1>

      <AgNotice v-if="message" tone="error">{{ message }}</AgNotice>

      <template v-if="reset">
        <AgNotice v-if="!reset.valid" tone="error">{{ __('This password reset link is invalid or has expired. Request a new one.', 'wc-account-genius') }}</AgNotice>
        <AgNotice v-else-if="done" tone="success">{{ __('Your password has been reset successfully.', 'wc-account-genius') }}</AgNotice>
        <form v-else class="ag:flex ag:flex-col ag:gap-4" @submit.prevent="save">
          <AgFormField :label="__('New password', 'wc-account-genius')" required>
            <AgPasswordInput v-model="password" autocomplete="new-password" show-strength />
          </AgFormField>
          <AgFormField :label="__('Re-enter new password', 'wc-account-genius')" required>
            <AgPasswordInput v-model="confirm" autocomplete="new-password" />
          </AgFormField>
          <AgButton type="submit" block :loading="busy">{{ __('Save', 'wc-account-genius') }}</AgButton>
        </form>
      </template>

      <template v-else>
        <AgNotice v-if="sent" tone="success">{{ __('If an account exists for this address, a password reset email is on its way. Check your inbox.', 'wc-account-genius') }}</AgNotice>
        <form v-else class="ag:flex ag:flex-col ag:gap-4" @submit.prevent="request">
          <p class="ag:text-sm ag:text-muted">{{ __('Please enter your username or email address. You will receive a link to create a new password via email.', 'wc-account-genius') }}</p>
          <AgFormField :label="__('Username or email', 'wc-account-genius')" required>
            <AgInput v-model="login" autocomplete="username" icon="envelope" />
          </AgFormField>
          <AgButton type="submit" block :loading="busy">{{ __('Reset password', 'wc-account-genius') }}</AgButton>
        </form>
      </template>

      <AgLink to="/" muted>{{ __('Back to login', 'wc-account-genius') }}</AgLink>
    </div>
  </AgCard>
</template>
