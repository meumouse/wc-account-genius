<script setup lang="ts">
import { computed, ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgDescriptionList from '@/shared/ui/AgDescriptionList.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgPasswordInput from '@/shared/ui/AgPasswordInput.vue';
import AgPhoneInput from '@/shared/ui/AgPhoneInput.vue';
import AgProfileHeader from '@/shared/ui/AgProfileHeader.vue';
import AgProgress from '@/shared/ui/AgProgress.vue';
import AgSessionItem from '@/shared/ui/AgSessionItem.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import { focusFirstInvalid } from '@/shared/ui/form';
import ProfileSummary from '../components/shell/ProfileSummary.vue';
import ViewSections from '../components/ViewSections.vue';
import ViewState from '../components/ViewState.vue';
import { sectionTitle } from '../components/viewSections';
import ConnectedAccountsCard from '../components/ConnectedAccountsCard.vue';
import GoogleAccountCard from '../components/GoogleAccountCard.vue';
import WhatsappNumberCard from '../components/WhatsappNumberCard.vue';
import { customerApi } from '../api';
import { useAvatar } from '../composables/useAvatar';
import { ApiError } from '@/shared/api/client';
import { useResource } from '@/shared/composables/useResource';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import { useFormattedPhone } from '@/shared/phone';
import { useSession } from '../stores/session';
import type { AccountDetails, AccountSession, GoogleAccount, GoogleLoginConfig, WhatsappLoginConfig, WhatsappState } from '../types';

/**
 * Profile: who the customer is (avatar, name, completeness), personal information and password in
 * dialogs, addresses, the devices signed in, and personal data requests. The sections follow the
 * General settings (signed-in devices, data copy, data deletion). Plugins change the sections from
 * PHP (`Account_Genius/Ui/View/account`, the `account.*` regions): see `ViewSections`.
 */
const session = useSession();
const toasts = useToasts();
const avatar = useAvatar();
const general = computed(() => session.settings('general') as { show_sessions?: boolean; privacy_export?: boolean; privacy_erasure?: boolean });

const details = ref<AccountDetails | null>(null);
const { loading, error, reload } = useResource(async () => {
  details.value = await customerApi.account();

  return details.value;
});
const addresses = useResource(() => customerApi.addresses());

/** WhatsApp number (module whatsapp_login), while Joinotify can send the confirmation codes. */
const whatsapp = computed(() => {
  const config = session.boot.modules.whatsapp_login as unknown as WhatsappLoginConfig | undefined;

  return config?.ready ? config : null;
});

function whatsappConfirmed(state: WhatsappState): void {
  if (details.value) {
    details.value = { ...details.value, whatsapp: state, phone: state.number };
  }

  // The dashboard stops asking to confirm it.
  if (whatsapp.value) {
    whatsapp.value.account = state;
  }
}

/** Google account (module google_login), while its credentials are set and this account may use it. */
const google = computed(() => {
  const config = session.boot.modules.google_login as unknown as GoogleLoginConfig | undefined;

  return config?.ready && config.allowed !== false ? config : null;
});

function googleChanged(account: GoogleAccount | null): void {
  if (details.value) {
    details.value = { ...details.value, google: account };
  }
}

// The account phone (international), shown the international way.
const phoneLabel = useFormattedPhone(() => details.value?.phone ?? '');
/** While WhatsApp sign in works, the phone is the WhatsApp number: a mobile one. */
const phoneIsWhatsapp = computed(() => whatsapp.value !== null);

// Personal information dialog.
const editing = ref(false);
const form = ref({ first_name: '', last_name: '', display_name: '', email: '', phone: '' });
const phoneValid = ref<boolean | null>(null);
const errors = ref<Record<string, string>>({});
const saving = ref(false);

function openEditor(): void {
  const current = details.value;

  form.value = {
    first_name: current?.first_name ?? '',
    last_name: current?.last_name ?? '',
    display_name: current?.display_name ?? '',
    email: current?.email ?? '',
    phone: current?.phone ?? '',
  };
  errors.value = {};
  editing.value = true;
}

async function saveDetails(): Promise<void> {
  errors.value = {};

  // Only a number the customer typed is checked: a saved one (a landline billing phone) doesn't block the other fields.
  if (form.value.phone !== '' && form.value.phone !== (details.value?.phone ?? '') && phoneValid.value === false) {
    errors.value.phone = __('Enter a valid phone number, with the country code.');
    void focusFirstInvalid(document.getElementById('ag-account-details'));

    return;
  }

  saving.value = true;

  try {
    const saved = await customerApi.saveAccount(form.value);

    details.value = { ...details.value, ...saved };
    session.setUser({ first_name: saved.first_name, last_name: saved.last_name, display_name: saved.display_name, email: saved.email });

    // A new phone is a new WhatsApp number: the dashboard asks to confirm it.
    if (whatsapp.value && saved.whatsapp) {
      whatsapp.value.account = saved.whatsapp;
    }

    editing.value = false;
    toasts.success(__('Account details changed successfully.'));
  } catch (reason) {
    if (reason instanceof ApiError) {
      errors.value = reason.fields;
      void focusFirstInvalid(document.getElementById('ag-account-details'));
    }

    toasts.error(reason instanceof Error ? reason.message : String(reason));
  } finally {
    saving.value = false;
  }
}

// Password dialog.
const changingPassword = ref(false);
const password = ref({ current_password: '', new_password: '', confirm: '' });

function openPassword(): void {
  password.value = { current_password: '', new_password: '', confirm: '' };
  errors.value = {};
  changingPassword.value = true;
}

async function savePassword(): Promise<void> {
  errors.value = {};

  if (password.value.new_password !== password.value.confirm) {
    errors.value.confirm = __('New passwords do not match.');
    void focusFirstInvalid(document.getElementById('ag-account-password'));

    return;
  }

  saving.value = true;

  try {
    const current = details.value;
    const saved = await customerApi.saveAccount({
      first_name: current?.first_name ?? '',
      last_name: current?.last_name ?? '',
      display_name: current?.display_name ?? '',
      email: current?.email ?? '',
      current_password: password.value.current_password,
      new_password: password.value.new_password,
    });

    if (saved.password_changed) {
      // The session cookie was renewed with the password: reload for a fresh nonce.
      toasts.success(__('Password changed. Reloading…'));
      window.setTimeout(() => window.location.reload(), 900);
    }
  } catch (reason) {
    if (reason instanceof ApiError) {
      errors.value = reason.fields;
    }

    toasts.error(reason instanceof Error ? reason.message : String(reason));
    saving.value = false;
    void focusFirstInvalid(document.getElementById('ag-account-password'));
  }
}

// Signed-in devices.
const sessions = ref<AccountSession[] | null>(null);
const confirmSignOut = ref(false);
const signingOut = ref(false);

if (general.value.show_sessions !== false) {
  customerApi
    .sessions()
    .then((result) => (sessions.value = result.sessions))
    .catch(() => (sessions.value = []));
}

async function signOutOthers(): Promise<void> {
  signingOut.value = true;

  try {
    const result = await customerApi.signOutOthers();

    sessions.value = result.sessions;
    toasts.success(__('You were signed out of the other devices.'));
  } catch (reason) {
    toasts.error(reason instanceof Error ? reason.message : String(reason));
  } finally {
    signingOut.value = false;
    confirmSignOut.value = false;
  }
}

// Personal data requests.
const requesting = ref<'' | 'export' | 'erase'>('');
const confirmErase = ref(false);

async function request(type: 'export' | 'erase'): Promise<void> {
  requesting.value = type;

  try {
    await customerApi.privacyRequest(type);
    toasts.success(__('Request sent. Confirm it through the link we e-mailed you.'));
  } catch (reason) {
    toasts.error(reason instanceof Error ? reason.message : String(reason));
  } finally {
    requesting.value = '';
    confirmErase.value = false;
  }
}

// Completeness.
const checks = computed(() => {
  const current = details.value;
  const list = [
    { label: __('Name'), done: Boolean(current?.first_name && current?.last_name) },
    { label: __('Phone'), done: Boolean(current?.phone) },
    { label: __('Billing address'), done: Boolean(addresses.data.value?.billing?.lines?.length) },
  ];

  if (avatar.enabled.value) {
    list.push({ label: __('Profile picture'), done: Boolean(session.user?.has_avatar) });
  }

  return list;
});
const completeness = computed(() => Math.round((checks.value.filter((check) => check.done).length / checks.value.length) * 100));
const missing = computed(() => checks.value.filter((check) => !check.done).map((check) => check.label));
const addressPath = (type: string) => `${session.endpointPath('edit-address')}${type}/`;
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="account">
    <AgPageHeader :title="__('Account details')" />

    <ViewSections view="account" :manifest="details?.ui" :data="details" @reload="reload">
      <template #layout="{ area, has }">
        <ViewState :loading="loading" :error="error" :lines="3" @retry="reload">
          <template v-if="details && session.user">
            <component :is="area('top')" />
            <div v-if="has('cards')" class="ag:grid ag:gap-6 ag:@4xl:grid-cols-2">
              <component :is="area('cards', { wide: 'ag:@4xl:col-span-2' })" />
            </div>
            <component :is="area('bottom')" />
          </template>
        </ViewState>
      </template>

      <template #profile>
        <AgProfileHeader
          v-if="details && session.user"
          :name="session.user.display_name"
          :email="session.user.email"
          :meta="details.registered ? sprintf(__('Customer since %s'), details.registered.formatted) : ''"
        >
          <template #avatar><ProfileSummary avatar-only /></template>
          <template #aside>
            <div class="ag:flex ag:items-center ag:gap-3 ag:text-left">
              <AgProgress variant="ring" :value="completeness" :size="72" :label="__('Profile completeness')" :tone="completeness === 100 ? 'success' : 'primary'" />
              <div class="ag:max-w-48 ag:text-sm">
                <p class="ag:font-medium ag:text-text">{{ completeness === 100 ? __('Profile complete') : __('Complete your profile') }}</p>
                <p v-if="missing.length" class="ag:text-xs ag:text-muted">{{ sprintf(__('Missing: %s'), missing.join(', ')) }}</p>
              </div>
            </div>
          </template>
        </AgProfileHeader>
      </template>

      <template #personal="{ props: section }">
        <AgCard v-if="details" :title="sectionTitle(section, __('Personal information'))">
          <template #actions>
            <AgButton variant="outline" size="sm" icon="edit" data-ag-action="edit-details" @click="openEditor">{{ __('Edit') }}</AgButton>
          </template>
          <AgDescriptionList
            :columns="2"
            :items="[
              { label: __('First name'), value: details.first_name || '—' },
              { label: __('Last name'), value: details.last_name || '—' },
              { label: __('Display name'), value: details.display_name || '—' },
              { label: __('Email address'), value: details.email },
              { label: __('Phone'), value: phoneLabel || '—' },
            ]"
          />
        </AgCard>
      </template>

      <template #whatsapp>
        <WhatsappNumberCard v-if="whatsapp && details?.whatsapp" :state="details.whatsapp" :config="whatsapp" @update="whatsappConfirmed" />
      </template>

      <template #google>
        <GoogleAccountCard v-if="google && details && details.google !== undefined" :account="details.google" @update="googleChanged" />
      </template>

      <!-- Sign-in providers of plugins the customer can link (Auth\Providers). -->
      <template #connections>
        <ConnectedAccountsCard v-if="details?.connections?.length" :connections="details.connections" @update="details.connections = $event" />
      </template>

      <template #addresses="{ props: section }">
        <AgCard :title="sectionTitle(section, __('Addresses'))">
          <div v-if="addresses.loading.value" class="ag:grid ag:gap-3"><AgSkeleton v-for="n in 2" :key="n" height="4rem" /></div>
          <div v-else class="ag:grid ag:gap-4 ag:@md:grid-cols-2">
            <div v-for="address in Object.values(addresses.data.value ?? {})" :key="address.type" class="ag:flex ag:flex-col ag:gap-2">
              <p class="ag:text-xs ag:text-muted">{{ address.title }}</p>
              <p v-if="address.lines.length" class="ag:whitespace-pre-line ag:text-sm ag:text-text">{{ address.lines.join('\n') }}</p>
              <p v-else class="ag:text-sm ag:text-muted">{{ __('Not set yet.') }}</p>
              <div><AgButton :to="addressPath(address.type)" variant="ghost" size="sm" icon="edit">{{ address.lines.length ? __('Edit') : __('Add') }}</AgButton></div>
            </div>
          </div>
        </AgCard>
      </template>

      <template #security="{ props: section }">
        <AgCard :title="sectionTitle(section, __('Security'))" class="ag:@4xl:col-span-2">
          <div class="ag:flex ag:flex-col ag:divide-y ag:divide-border">
            <div class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-3 ag:pb-4">
              <div>
                <p class="ag:text-sm ag:font-medium ag:text-text">{{ __('Password') }}</p>
                <p class="ag:text-xs ag:text-muted">{{ __('Use a long password you do not use anywhere else.') }}</p>
              </div>
              <AgButton variant="outline" size="sm" icon="lock" @click="openPassword">{{ __('Change password') }}</AgButton>
            </div>

            <div v-if="general.show_sessions !== false" class="ag:flex ag:flex-col ag:gap-3 ag:pt-4">
              <div class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-3">
                <div>
                  <p class="ag:text-sm ag:font-medium ag:text-text">{{ __('Signed-in devices') }}</p>
                  <p class="ag:text-xs ag:text-muted">{{ __('Where your account is signed in right now.') }}</p>
                </div>
                <AgButton v-if="sessions && sessions.length > 1" variant="outline" size="sm" icon="arrow-out-right-square-half" @click="confirmSignOut = true">
                  {{ __('Sign out of other devices') }}
                </AgButton>
              </div>
              <div v-if="sessions === null" class="ag:grid ag:gap-2"><AgSkeleton v-for="n in 2" :key="n" height="2.75rem" /></div>
              <ul v-else class="ag:flex ag:flex-col ag:gap-3">
                <li v-for="item in sessions" :key="item.id">
                  <AgSessionItem :browser="item.browser" :os="item.os" :device="item.device" :ip="item.ip" :login="item.login?.formatted" :current="item.current" />
                </li>
              </ul>
            </div>
          </div>
        </AgCard>
      </template>

      <template #privacy="{ props: section }">
        <AgCard v-if="general.privacy_export !== false || general.privacy_erasure" :title="sectionTitle(section, __('Your data'))" class="ag:@4xl:col-span-2">
          <div class="ag:flex ag:flex-col ag:divide-y ag:divide-border">
            <div v-if="general.privacy_export !== false" class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-3 ag:pb-4 ag:last:pb-0">
              <div>
                <p class="ag:text-sm ag:font-medium ag:text-text">{{ __('Download a copy of your data') }}</p>
                <p class="ag:text-xs ag:text-muted">{{ __('We e-mail you a link to confirm; the file comes once the store prepares it.') }}</p>
              </div>
              <AgButton variant="outline" size="sm" icon="arrow-in-down-square-half" :loading="requesting === 'export'" @click="request('export')">{{ __('Request a copy') }}</AgButton>
            </div>
            <div v-if="general.privacy_erasure" class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-3 ag:pt-4 ag:first:pt-0">
              <div>
                <p class="ag:text-sm ag:font-medium ag:text-danger">{{ __('Delete your data') }}</p>
                <p class="ag:text-xs ag:text-muted">{{ __('Ask the store to erase your personal data. Orders the law requires the store to keep stay.') }}</p>
              </div>
              <AgButton variant="danger" size="sm" icon="trash" :loading="requesting === 'erase'" @click="confirmErase = true">{{ __('Request deletion') }}</AgButton>
            </div>
          </div>
        </AgCard>
      </template>
    </ViewSections>

    <AgModal v-model:open="editing" :title="__('Personal information')" size="lg">
      <form id="ag-account-details" class="ag:grid ag:gap-4 ag:@2xl:grid-cols-2" @submit.prevent="saveDetails">
        <AgFormField :label="__('First name')" :error="errors.first_name" required>
          <AgInput v-model="form.first_name" name="first_name" autocomplete="given-name" />
        </AgFormField>
        <AgFormField :label="__('Last name')" :error="errors.last_name" required>
          <AgInput v-model="form.last_name" name="last_name" autocomplete="family-name" />
        </AgFormField>
        <AgFormField :label="__('Display name')" :hint="__('How your name appears in reviews and in your account.')" :error="errors.display_name" required>
          <AgInput v-model="form.display_name" name="display_name" autocomplete="nickname" />
        </AgFormField>
        <AgFormField :label="__('Email address')" :error="errors.email" required>
          <AgInput v-model="form.email" type="email" name="email" autocomplete="email" />
        </AgFormField>
        <AgFormField :label="__('Phone')" :hint="phoneIsWhatsapp ? __('Also your WhatsApp number: a new one needs to be confirmed.') : ''" :error="errors.phone">
          <AgPhoneInput v-model="form.phone" v-model:valid="phoneValid" :default-country="session.boot.store.country" :mobile-only="phoneIsWhatsapp" />
        </AgFormField>
      </form>
      <template #footer>
        <AgButton variant="ghost" @click="editing = false">{{ __('Cancel') }}</AgButton>
        <AgButton type="submit" form="ag-account-details" :loading="saving">{{ __('Save changes') }}</AgButton>
      </template>
    </AgModal>

    <AgModal v-model:open="changingPassword" :title="__('Change password')">
      <form id="ag-account-password" class="ag:grid ag:gap-4" @submit.prevent="savePassword">
        <AgNotice tone="info">{{ __('You stay signed in on this device after the change.') }}</AgNotice>
        <AgFormField :label="__('Current password')" :error="errors.current_password" required>
          <AgPasswordInput v-model="password.current_password" name="current-password" autocomplete="current-password" />
        </AgFormField>
        <AgFormField :label="__('New password')" :error="errors.new_password" required>
          <AgPasswordInput v-model="password.new_password" name="new-password" autocomplete="new-password" show-strength />
        </AgFormField>
        <AgFormField :label="__('Confirm new password')" :error="errors.confirm" required>
          <AgPasswordInput v-model="password.confirm" name="confirm-password" autocomplete="new-password" />
        </AgFormField>
      </form>
      <template #footer>
        <AgButton variant="ghost" @click="changingPassword = false">{{ __('Cancel') }}</AgButton>
        <AgButton type="submit" form="ag-account-password" :loading="saving">{{ __('Change password') }}</AgButton>
      </template>
    </AgModal>

    <AgConfirmDialog
      v-model:open="confirmSignOut"
      :title="__('Sign out of other devices?')"
      :message="__('Every other device will need to sign in again. This device stays signed in.')"
      :confirm-label="__('Sign out')"
      :loading="signingOut"
      @confirm="signOutOthers"
    />

    <AgConfirmDialog
      v-model:open="confirmErase"
      :title="__('Request the deletion of your data?')"
      :message="__('We e-mail you a link to confirm. After the store completes the request, your personal data is erased and cannot be recovered.')"
      :confirm-label="__('Request deletion')"
      danger
      :loading="requesting === 'erase'"
      @confirm="request('erase')"
    />
  </div>
</template>
