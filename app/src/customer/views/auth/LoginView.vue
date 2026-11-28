<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgLink from '@/shared/ui/AgLink.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgPasswordInput from '@/shared/ui/AgPasswordInput.vue';
import AuthFrame from '../../components/AuthFrame.vue';
import { useAuthPlain } from '../../components/authFrame';
import { customerApi } from '../../api';
import { ApiError } from '@/shared/api/client';
import { __ } from '@/shared/i18n';
import { useSession } from '../../stores/session';

const session = useSession();
const route = useRoute();
const plain = useAuthPlain();
const auth = computed(() => session.boot.auth);
/** Registration has its own address (`?action=register`), so it can be linked to. */
const mode = computed<'login' | 'register'>(() => (auth.value?.registration_enabled && route.query.action === 'register' ? 'register' : 'login'));
const buttonSize = computed(() => (plain.value ? 'lg' : 'md'));
const busy = ref(false);
const message = ref('');
const errors = ref<Record<string, string>>({});
const login = ref({ login: '', password: '', remember: false });
const register = ref({ email: '', username: '', password: '' });

// A message about one form doesn't belong to the other.
watch(mode, () => {
  message.value = '';
  errors.value = {};
});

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
  <AuthFrame
    :title="mode === 'login' ? __('Log in', 'wc-account-genius') : __('Create an account', 'wc-account-genius')"
    :description="mode === 'login' ? __('Enter your username or email and your password.', 'wc-account-genius') : __('Register to follow your orders and check out faster.', 'wc-account-genius')"
    data-ag-view="login"
  >
    <AgNotice v-if="message" tone="error">{{ message }}</AgNotice>

    <form v-if="mode === 'login'" class="ag:flex ag:flex-col ag:gap-5" @submit.prevent="signIn">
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
      <AgButton type="submit" block :size="buttonSize" :loading="busy">{{ __('Log in', 'wc-account-genius') }}</AgButton>
    </form>

    <form v-else class="ag:flex ag:flex-col ag:gap-5" @submit.prevent="signUp">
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
      <AgButton type="submit" block :size="buttonSize" :loading="busy">{{ __('Register', 'wc-account-genius') }}</AgButton>
    </form>

    <template v-if="auth?.registration_enabled" #footer>
      <template v-if="mode === 'login'">
        {{ __("Don't have an account?", 'wc-account-genius') }}
        <AgLink :to="`${route.path}?action=register`" class="ag:font-medium" data-ag-action="show-register">{{ __('Create an account', 'wc-account-genius') }}</AgLink>
      </template>
      <template v-else>
        {{ __('Already have an account?', 'wc-account-genius') }}
        <AgLink :to="route.path" class="ag:font-medium" data-ag-action="show-login">{{ __('Log in', 'wc-account-genius') }}</AgLink>
      </template>
    </template>
  </AuthFrame>
</template>
