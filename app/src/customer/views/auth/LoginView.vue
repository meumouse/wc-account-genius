<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgDivider from '@/shared/ui/AgDivider.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgLink from '@/shared/ui/AgLink.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgPasswordInput from '@/shared/ui/AgPasswordInput.vue';
import AgPhoneInput from '@/shared/ui/AgPhoneInput.vue';
import { focusFirstInvalid } from '@/shared/ui/form';
import AuthFrame from '../../components/AuthFrame.vue';
import ViewSections from '../../components/ViewSections.vue';
import GoogleButton from '../../components/auth/GoogleButton.vue';
import WhatsappCodeForm from '../../components/auth/WhatsappCodeForm.vue';
import WhatsappLogin from '../../components/auth/WhatsappLogin.vue';
import { whatsappIcon } from '../../components/auth/whatsappIcon';
import { useAuthPlain } from '../../components/authFrame';
import { customerApi } from '../../api';
import { useWhatsappCode } from '../../composables/useWhatsappCode';
import { ApiError } from '@/shared/api/client';
import { __, sprintf } from '@/shared/i18n';
import { useSession } from '../../stores/session';
import ProviderButton from '../../components/auth/ProviderButton.vue';
import AgNodeRenderer from '@/shared/nodes/AgNodeRenderer.vue';
import type { UiPayload } from '@/shared/nodes/types';
import type { WhatsappLoginConfig } from '../../types';

const session = useSession();
const route = useRoute();
const plain = useAuthPlain();
const auth = computed(() => session.boot.auth);

/**
 * WooCommerce's registration privacy text in pieces: [privacy_policy] and [terms] become links to their
 * pages (plain words when the page is not set, as WooCommerce prints them).
 */
const privacyParts = computed(() => {
  const placeholders: Record<string, { text: string; url: string }> = {
    '[privacy_policy]': { text: __('privacy policy'), url: auth.value?.privacy_url ?? '' },
    '[terms]': { text: __('terms and conditions'), url: auth.value?.terms_url ?? '' },
  };

  return (auth.value?.privacy_text ?? '')
    .split(/(\[privacy_policy\]|\[terms\])/)
    .filter(Boolean)
    .map((part) => placeholders[part] ?? { text: part, url: '' });
});

/** A text without the placeholder still links to the privacy policy page after it. */
const privacyTrailingLink = computed(() => Boolean(auth.value?.privacy_url) && !(auth.value?.privacy_text ?? '').includes('[privacy_policy]'));
/** Registration has its own address (`?action=register`), so it can be linked to. */
const mode = computed<'login' | 'register'>(() => (auth.value?.registration_enabled && route.query.action === 'register' ? 'register' : 'login'));
const buttonSize = computed(() => (plain.value ? 'lg' : 'md'));

/** Module whatsapp_login (Joinotify), when on. */
const whatsappModule = computed(() => session.boot.modules.whatsapp_login as unknown as WhatsappLoginConfig | undefined);
/** Sign in with WhatsApp, while Joinotify can deliver the codes. */
const whatsapp = computed(() => (whatsappModule.value?.ready ? whatsappModule.value : null));
/** The phone on registration (General setting): required, optional, or not asked (null). */
const askPhone = computed(() => {
  const mode = auth.value?.register_phone ?? 'hidden';

  return mode === 'hidden' ? null : mode;
});
/** With Sign in with WhatsApp the phone is the WhatsApp number (mobile only); otherwise any phone. */
const phoneField = computed(() =>
  whatsappModule.value
    ? {
        label: __('WhatsApp'),
        hint: __('To sign in with a code and receive updates about your orders.'),
        missing: __('Enter your WhatsApp number.'),
        invalid: __('Enter a valid WhatsApp number.'),
      }
    : {
        label: __('Phone'),
        hint: __('Choose your country and type your number.'),
        missing: __('Enter your phone number.'),
        invalid: __('Enter a valid phone number, with the country code.'),
      },
);
const method = ref<'whatsapp' | 'password'>(whatsapp.value && whatsapp.value.default_method !== 'password' ? 'whatsapp' : 'password');
/** Step of the WhatsApp form: once the code is sent, the form itself says where it went. */
const whatsappStep = ref<'phone' | 'code'>('phone');
const description = computed(() => {
  if (mode.value === 'register') {
    return signupStep.value === 'code' ? '' : __('Register to follow your orders and check out faster.');
  }

  if (whatsapp.value && method.value === 'whatsapp') {
    if (whatsappStep.value === 'code') {
      return '';
    }

    /* translators: %d: number of digits of the code */
    return sprintf(__('Sign in with your WhatsApp: we send you a %d-digit code.'), whatsapp.value.code_length ?? 6);
  }

  return __('Enter your username or email and your password.');
});

const busy = ref(false);
const message = ref('');
const errors = ref<Record<string, string>>({});
/** The sign in or registration form, whichever shows: a failed submission focuses its first invalid field. */
const form = ref<HTMLFormElement | null>(null);
const login = ref({ login: '', password: '', remember: false });
const register = ref({ email: '', username: '', password: '', phone: '', phoneValid: null as boolean | null, consent: false });

/*
 * Registration with a confirmed number: the form, then the code sent to the number; the account is
 * created with the code. A number the server already accepted (another field was wrong) skips the
 * code on the next try.
 */
const signupStep = ref<'form' | 'code'>('form');
const confirmedPhone = ref('');
const {
  sent: signupSent,
  code: signupCode,
  busy: signupBusy,
  message: signupMessage,
  errors: signupErrors,
  bindForm: bindSignupCode,
  clear: clearSignup,
  send: sendSignupCode,
  confirm: confirmSignup,
} = useWhatsappCode();
const notice = computed(() => message.value || signupMessage.value);

/**
 * Ways to sign in that open another page (Auth\Providers: Google, social login plugins), in their
 * order, above or below the form. WhatsApp is drawn by its own form. Hidden while a code is typed.
 */
const showProviders = computed(() => (mode.value === 'register' ? signupStep.value === 'form' : !(whatsapp.value && method.value === 'whatsapp' && whatsappStep.value === 'code')));
const redirectProviders = computed(() => (session.boot.auth_providers ?? []).filter((provider) => provider.type === 'redirect' && provider.contexts.includes(mode.value)));
const providersAbove = computed(() => redirectProviders.value.filter((provider) => provider.position === 'above'));
const providersBelow = computed(() => redirectProviders.value.filter((provider) => provider.position === 'below'));
const googleLabel = computed(() => (mode.value === 'register' ? __('Sign up with Google') : __('Continue with Google')));
const startGoogle = () => customerApi.googleStart(login.value.remember);

// A message about one form doesn't belong to the other.
watch([mode, method], () => {
  message.value = '';
  errors.value = {};
  clearSignup();
  signupStep.value = 'form';
});

/** A new auth cookie needs a new REST nonce: reload the account page. */
function done(): void {
  window.location.reload();
}

/** Nodes of a second sign-in step a plugin asks for. */
const challenge = ref<UiPayload | null>(null);

async function submit(task: () => Promise<unknown>): Promise<void> {
  busy.value = true;
  message.value = '';
  errors.value = {};
  challenge.value = null;

  try {
    await task();
    done();
  } catch (reason) {
    busy.value = false;
    message.value = reason instanceof Error ? reason.message : String(reason);

    if (reason instanceof ApiError) {
      errors.value = reason.fields;
      // A second step a plugin asks for (Account_Genius/Auth/Login_Challenge): its nodes show below.
      challenge.value = (reason.data.challenge as UiPayload | undefined) ?? null;
      void focusFirstInvalid(form.value);
    }
  }
}

const signIn = () => submit(() => customerApi.login(login.value.login, login.value.password, login.value.remember));
/** The number is checked here first (intl-tel-input knows each country's mobile numbers). */
function phoneError(): string {
  if (!askPhone.value) {
    return '';
  }

  if (register.value.phone === '') {
    return askPhone.value === 'required' ? phoneField.value.missing : '';
  }

  return register.value.phoneValid === false ? phoneField.value.invalid : '';
}

function signUp(): void {
  const phone = phoneError();

  if (phone !== '') {
    message.value = '';
    errors.value = { phone };
    void focusFirstInvalid(form.value);

    return;
  }

  message.value = '';
  errors.value = {};

  const withPhone = askPhone.value !== null && register.value.phone !== '';

  if (withPhone && whatsappModule.value?.verify_signup && register.value.phone !== confirmedPhone.value) {
    void sendSignupCode(() => customerApi.whatsappRegisterCode(register.value.phone), () => (signupStep.value = 'code'));

    return;
  }

  void submit(() => customerApi.register(registration()));
}

/** Fields of POST /auth/register. */
function registration(phoneCode = '') {
  return {
    email: register.value.email,
    ...(auth.value?.generate_username ? {} : { username: register.value.username }),
    ...(auth.value?.generate_password ? {} : { password: register.value.password }),
    ...(askPhone.value && register.value.phone !== '' ? { phone: register.value.phone } : {}),
    ...(phoneCode !== '' ? { phone_code: phoneCode } : {}),
    ...(whatsappModule.value?.consent ? { marketing_consent: register.value.consent } : {}),
  };
}

/** The code came in: create the account with it. */
async function finishSignUp(): Promise<void> {
  const created = await confirmSignup(() => customerApi.register(registration(signupCode.value)));

  if (created) {
    signupBusy.value = true;
    done();

    return;
  }

  const fields = { ...signupErrors.value };

  // A wrong code stays on the code step; anything else goes back to the form (the number is accepted).
  if (fields.phone_code) {
    signupErrors.value = { code: fields.phone_code };

    return;
  }

  if (!fields.phone) {
    confirmedPhone.value = register.value.phone;
  }

  errors.value = fields;
  signupErrors.value = {};
  signupStep.value = 'form';
  void focusFirstInvalid(form.value);
}
</script>

<template>
  <!-- Nodes plugins add from PHP: auth.login.before_form, auth.register.after_fields, auth.login.after_form, auth.footer. -->
  <ViewSections view="login" :manifest="session.boot.ui?.views.login">
    <template #layout="{ area, has }">
      <AuthFrame
        :title="mode === 'login' ? __('Log in') : __('Create an account')"
        :description="description"
        data-ag-view="login"
      >
        <AgNotice v-if="notice" tone="error">{{ notice }}</AgNotice>
        <AgNodeRenderer v-if="challenge" :payload="challenge" data-ag-widget="login-challenge" />

        <div v-if="showProviders && providersAbove.length" class="ag:flex ag:flex-col ag:gap-5">
          <div class="ag:flex ag:flex-col ag:gap-3">
            <template v-for="provider in providersAbove" :key="provider.id">
              <GoogleButton v-if="provider.id === 'google'" :start="startGoogle" :label="googleLabel" :size="buttonSize" @error="message = $event" />
              <ProviderButton v-else :provider="provider" :context="mode" :size="buttonSize" @error="message = $event" />
            </template>
          </div>
          <AgDivider :label="__('or')" />
        </div>

        <div v-if="mode === 'login' && has('before_form')" class="ag:flex ag:flex-col ag:gap-4"><component :is="area('before_form')" /></div>

        <WhatsappLogin v-if="mode === 'login' && whatsapp && method === 'whatsapp'" :config="whatsapp" :size="buttonSize" @password="method = 'password'" @step="whatsappStep = $event" />

        <form v-else-if="mode === 'login'" ref="form" class="ag:flex ag:flex-col ag:gap-5" @submit.prevent="signIn">
          <AgFormField :label="__('Username or email address')" :error="errors.login" required>
            <AgInput v-model="login.login" name="username" autocomplete="username" icon="user" :spellcheck="false" autocapitalize="none" />
          </AgFormField>
          <AgFormField :label="__('Password')" :error="errors.password" required>
            <AgPasswordInput v-model="login.password" name="password" autocomplete="current-password" enterkeyhint="go" />
          </AgFormField>
          <div class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-3">
            <AgCheckbox v-model="login.remember" :label="__('Remember me')" />
            <AgLink :to="session.endpointPath('lost-password')">{{ __('Lost your password?') }}</AgLink>
          </div>
          <AgButton type="submit" block :size="buttonSize" :loading="busy">{{ __('Log in') }}</AgButton>
          <AgButton v-if="whatsapp" variant="outline" block :size="buttonSize" :icon="whatsappIcon" data-ag-action="show-whatsapp-login" @click="method = 'whatsapp'">
            {{ __('Sign in with WhatsApp') }}
          </AgButton>
        </form>

        <WhatsappCodeForm
          v-else-if="signupStep === 'code'"
          :ref="bindSignupCode"
          v-model="signupCode"
          :phone="signupSent?.phone ?? ''"
          :code-length="signupSent?.code_length ?? whatsappModule?.code_length ?? 6"
          :submit-label="__('Create account')"
          :busy="signupBusy || busy"
          :error="signupErrors.code"
          :size="buttonSize"
          @submit="finishSignUp"
          @resend="signUp"
          @change="(signupStep = 'form'), clearSignup()"
        />

        <form v-else ref="form" class="ag:flex ag:flex-col ag:gap-5" @submit.prevent="signUp">
          <AgFormField v-if="!auth?.generate_username" :label="__('Username')" :error="errors.username" required>
            <AgInput v-model="register.username" name="username" autocomplete="username" :spellcheck="false" autocapitalize="none" />
          </AgFormField>
          <!-- Without a user name field the email is what signs in: password managers save it as the username. -->
          <AgFormField :label="__('Email address')" :error="errors.email" required>
            <AgInput
              v-model="register.email"
              type="email"
              name="email"
              :autocomplete="auth?.generate_username ? 'username' : 'email'"
              icon="envelope"
            />
          </AgFormField>
          <AgFormField v-if="askPhone" :label="phoneField.label" :hint="phoneField.hint" :error="errors.phone || signupErrors.phone" :required="askPhone === 'required'">
            <AgPhoneInput
              v-model="register.phone"
              v-model:valid="register.phoneValid"
              :default-country="whatsappModule?.default_country || session.boot.store.country"
              :mobile-only="Boolean(whatsappModule)"
              :size="buttonSize"
            />
          </AgFormField>
          <AgFormField v-if="!auth?.generate_password" :label="__('Password')" :error="errors.password" required>
            <AgPasswordInput v-model="register.password" name="new-password" autocomplete="new-password" show-strength />
          </AgFormField>
          <p v-else class="ag:text-sm ag:text-muted">{{ __('A link to set a new password will be sent to your email address.') }}</p>
          <AgCheckbox v-if="whatsappModule?.consent" v-model="register.consent" :label="whatsappModule.consent" data-ag-action="whatsapp-consent" />
          <component :is="area('register_fields')" />
          <p v-if="privacyParts.length" class="ag:text-xs ag:text-muted" data-ag-component="privacy-text">
            <template v-for="(part, index) in privacyParts" :key="index">
              <AgLink v-if="part.url" :href="part.url" target="_blank">{{ part.text }}</AgLink>
              <template v-else>{{ part.text }}</template>
            </template>
            <template v-if="privacyTrailingLink">
              {{ ' ' }}<AgLink :href="auth?.privacy_url" target="_blank">{{ __('Privacy policy') }}</AgLink>
            </template>
          </p>
          <AgButton type="submit" block :size="buttonSize" :loading="busy || signupBusy" data-ag-action="register">{{ __('Register') }}</AgButton>
        </form>

        <div v-if="showProviders && providersBelow.length" class="ag:flex ag:flex-col ag:gap-5">
          <AgDivider :label="__('or')" />
          <div class="ag:flex ag:flex-col ag:gap-3">
            <template v-for="provider in providersBelow" :key="provider.id">
              <GoogleButton v-if="provider.id === 'google'" :start="startGoogle" :label="googleLabel" :size="buttonSize" @error="message = $event" />
              <ProviderButton v-else :provider="provider" :context="mode" :size="buttonSize" @error="message = $event" />
            </template>
          </div>
        </div>

        <div v-if="mode === 'login' && has('after_form')" class="ag:flex ag:flex-col ag:gap-4"><component :is="area('after_form')" /></div>
        <div v-if="has('footer')" class="ag:flex ag:flex-col ag:gap-4"><component :is="area('footer')" /></div>

        <template v-if="auth?.registration_enabled" #footer>
          <template v-if="mode === 'login'">
            {{ __("Don't have an account?") }}
            <AgLink :to="`${route.path}?action=register`" class="ag:font-medium" data-ag-action="show-register">{{ __('Create an account') }}</AgLink>
          </template>
          <template v-else>
            {{ __('Already have an account?') }}
            <AgLink :to="route.path" class="ag:font-medium" data-ag-action="show-login">{{ __('Log in') }}</AgLink>
          </template>
        </template>
      </AuthFrame>
    </template>
  </ViewSections>
</template>
