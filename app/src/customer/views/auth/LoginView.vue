<script setup lang="ts">
import { computed, ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgLink from '@/shared/ui/AgLink.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgPasswordInput from '@/shared/ui/AgPasswordInput.vue';
import AgTabs from '@/shared/ui/AgTabs.vue';
import { customerApi } from '../../api';
import { ApiError } from '@/shared/api/client';
import { __ } from '@/shared/i18n';
import { useSession } from '../../stores/session';

const session = useSession();
const auth = computed(() => session.boot.auth);
const mode = ref<'login' | 'register'>('login');
const busy = ref(false);
const message = ref('');
const errors = ref<Record<string, string>>({});
const login = ref({ login: '', password: '', remember: false });
const register = ref({ email: '', username: '', password: '' });

/** A new auth cookie needs a new REST nonce: reload the account page. */
function done(): void {
  window.location.reload();
}

async function submit(task: () => Promise<unknown>): Promise<void> {
  busy.value = true;
  message.value = '';
  errors.value = {};

  try {
    await task();
    done();
  } catch (reason) {
    busy.value = false;
    message.value = reason instanceof Error ? reason.message : String(reason);

    if (reason instanceof ApiError) {
      errors.value = reason.fields;
    }
  }
}

const signIn = () => submit(() => customerApi.login(login.value.login, login.value.password, login.value.remember));
const signUp = () =>
  submit(() =>
    customerApi.register({
      email: register.value.email,
      ...(auth.value?.generate_username ? {} : { username: register.value.username }),
      ...(auth.value?.generate_password ? {} : { password: register.value.password }),
    }),
  );
</script>

<template>
  <AgCard data-ag-view="login">
    <div class="ag:flex ag:flex-col ag:gap-5">
      <AgTabs
        v-if="auth?.registration_enabled"
        v-model="mode"
        variant="pills"
        :tabs="[
          { value: 'login', label: __('Log in', 'wc-account-genius') },
          { value: 'register', label: __('Register', 'wc-account-genius') },
        ]"
      />
      <h1 v-else class="ag:text-xl ag:text-(--ag-heading-color) ag:[font-weight:var(--ag-heading-weight)]">{{ __('Log in', 'wc-account-genius') }}</h1>

      <AgNotice v-if="message" tone="error">{{ message }}</AgNotice>

      <form v-if="mode === 'login'" class="ag:flex ag:flex-col ag:gap-4" @submit.prevent="signIn">
        <AgFormField :label="__('Username or email address', 'wc-account-genius')" :error="errors.login" required>
          <AgInput v-model="login.login" autocomplete="username" icon="user" />
        </AgFormField>
        <AgFormField :label="__('Password', 'wc-account-genius')" required>
          <AgPasswordInput v-model="login.password" autocomplete="current-password" />
        </AgFormField>
        <div class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-3">
          <AgCheckbox v-model="login.remember" :label="__('Remember me', 'wc-account-genius')" />
          <AgLink :to="session.endpointPath('lost-password')">{{ __('Lost your password?', 'wc-account-genius') }}</AgLink>
        </div>
        <AgButton type="submit" block :loading="busy">{{ __('Log in', 'wc-account-genius') }}</AgButton>
      </form>

      <form v-else class="ag:flex ag:flex-col ag:gap-4" @submit.prevent="signUp">
        <AgFormField v-if="!auth?.generate_username" :label="__('Username', 'wc-account-genius')" :error="errors.username" required>
          <AgInput v-model="register.username" autocomplete="username" />
        </AgFormField>
        <AgFormField :label="__('Email address', 'wc-account-genius')" :error="errors.email" required>
          <AgInput v-model="register.email" type="email" autocomplete="email" icon="envelope" />
        </AgFormField>
        <AgFormField v-if="!auth?.generate_password" :label="__('Password', 'wc-account-genius')" :error="errors.password" required>
          <AgPasswordInput v-model="register.password" autocomplete="new-password" show-strength />
        </AgFormField>
        <p v-else class="ag:text-sm ag:text-muted">{{ __('A link to set a new password will be sent to your email address.', 'wc-account-genius') }}</p>
        <p v-if="auth?.privacy_text" class="ag:text-xs ag:text-muted">
          {{ auth.privacy_text }}
          <AgLink v-if="auth.privacy_url" :href="auth.privacy_url" target="_blank">{{ __('Privacy policy', 'wc-account-genius') }}</AgLink>
        </p>
        <AgButton type="submit" block :loading="busy">{{ __('Register', 'wc-account-genius') }}</AgButton>
      </form>
    </div>
  </AgCard>
</template>
