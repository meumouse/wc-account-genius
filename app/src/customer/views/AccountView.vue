<script setup lang="ts">
import { computed, ref } from 'vue';
import AgAvatar from '@/shared/ui/AgAvatar.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgFileUpload from '@/shared/ui/AgFileUpload.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgPasswordInput from '@/shared/ui/AgPasswordInput.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi, uploadAvatar } from '../api';
import { ApiError } from '@/shared/api/client';
import { useResource } from '@/shared/composables/useResource';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useSession } from '../stores/session';

const session = useSession();
const toasts = useToasts();
const form = ref({ first_name: '', last_name: '', display_name: '', email: '' });
const password = ref({ current_password: '', new_password: '', confirm: '' });
const errors = ref<Record<string, string>>({});
const saving = ref(false);
const avatarBusy = ref(false);

const { loading, error, reload } = useResource(async () => {
  const details = await customerApi.account();

  form.value = { first_name: details.first_name, last_name: details.last_name, display_name: details.display_name, email: details.email };

  return details;
});

const avatarEnabled = computed(() => session.isModuleActive('avatar'));
const maxAvatarBytes = computed(() => Number(session.settings('avatar').max_file_size ?? 2048) * 1024);

async function save(): Promise<void> {
  errors.value = {};

  if (password.value.new_password && password.value.new_password !== password.value.confirm) {
    errors.value.confirm = __('New passwords do not match.', 'wc-account-genius');

    return;
  }

  saving.value = true;

  try {
    const saved = await customerApi.saveAccount({
      ...form.value,
      ...(password.value.new_password ? { current_password: password.value.current_password, new_password: password.value.new_password } : {}),
    });

    session.setUser({ first_name: saved.first_name, last_name: saved.last_name, display_name: saved.display_name, email: saved.email });

    if (saved.password_changed) {
      // The session cookie was renewed with the password: reload for a fresh nonce.
      toasts.success(__('Password changed. Reloading…', 'wc-account-genius'));
      window.setTimeout(() => window.location.reload(), 900);

      return;
    }

    toasts.success(__('Account details changed successfully.', 'wc-account-genius'));
  } catch (reason) {
    if (reason instanceof ApiError) {
      errors.value = reason.fields;
    }

    toasts.error(reason instanceof Error ? reason.message : String(reason));
  } finally {
    saving.value = false;
  }
}

async function changeAvatar(file: File): Promise<void> {
  avatarBusy.value = true;

  try {
    const { url } = await uploadAvatar(file);

    session.setUser({ avatar: url, has_avatar: true });
    toasts.success(__('Profile picture updated.', 'wc-account-genius'));
  } catch (reason) {
    toasts.error(reason instanceof Error ? reason.message : String(reason));
  } finally {
    avatarBusy.value = false;
  }
}

async function removeAvatar(): Promise<void> {
  avatarBusy.value = true;

  try {
    const { url } = await customerApi.deleteAvatar();

    session.setUser({ avatar: url, has_avatar: false });
  } catch (reason) {
    toasts.error(reason instanceof Error ? reason.message : String(reason));
  } finally {
    avatarBusy.value = false;
  }
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="account">
    <AgPageHeader :title="__('Account details', 'wc-account-genius')" />

    <AgCard v-if="avatarEnabled && session.user" :title="__('Profile picture', 'wc-account-genius')">
      <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-6">
        <AgAvatar :src="session.user.avatar" :name="session.user.display_name" :size="88" />
        <div class="ag:min-w-56 ag:flex-1">
          <AgFileUpload accept="image/jpeg,image/png,image/gif,image/webp" :max-bytes="maxAvatarBytes" :disabled="avatarBusy" @select="changeAvatar" @error="toasts.error($event)">
            {{ __('Choose a picture or drag it here', 'wc-account-genius') }}
          </AgFileUpload>
        </div>
        <AgButton v-if="session.user.has_avatar" variant="ghost" size="sm" icon="trash" :loading="avatarBusy" @click="removeAvatar">{{ __('Remove picture', 'wc-account-genius') }}</AgButton>
      </div>
    </AgCard>

    <ViewState :loading="loading" :error="error" :lines="3" @retry="reload">
      <form class="ag:flex ag:flex-col ag:gap-6" @submit.prevent="save">
        <AgCard :title="__('Personal information', 'wc-account-genius')">
          <div class="ag:grid ag:gap-4 ag:@2xl:grid-cols-2">
            <AgFormField :label="__('First name', 'wc-account-genius')" :error="errors.first_name" required>
              <AgInput v-model="form.first_name" autocomplete="given-name" />
            </AgFormField>
            <AgFormField :label="__('Last name', 'wc-account-genius')" :error="errors.last_name" required>
              <AgInput v-model="form.last_name" autocomplete="family-name" />
            </AgFormField>
            <div class="ag:@2xl:col-span-2">
              <AgFormField :label="__('Display name', 'wc-account-genius')" :hint="__('This will be how your name will be displayed in the account section and in reviews.', 'wc-account-genius')" :error="errors.display_name" required>
                <AgInput v-model="form.display_name" />
              </AgFormField>
            </div>
            <div class="ag:@2xl:col-span-2">
              <AgFormField :label="__('Email address', 'wc-account-genius')" :error="errors.email" required>
                <AgInput v-model="form.email" type="email" autocomplete="email" icon="envelope" />
              </AgFormField>
            </div>
          </div>
        </AgCard>

        <AgCard :title="__('Password change', 'wc-account-genius')" :description="__('Leave blank to keep your current password.', 'wc-account-genius')">
          <div class="ag:grid ag:gap-4 ag:@2xl:grid-cols-2">
            <div class="ag:@2xl:col-span-2">
              <AgFormField :label="__('Current password', 'wc-account-genius')" :error="errors.current_password">
                <AgPasswordInput v-model="password.current_password" autocomplete="current-password" />
              </AgFormField>
            </div>
            <AgFormField :label="__('New password', 'wc-account-genius')" :error="errors.new_password">
              <AgPasswordInput v-model="password.new_password" autocomplete="new-password" show-strength />
            </AgFormField>
            <AgFormField :label="__('Confirm new password', 'wc-account-genius')" :error="errors.confirm">
              <AgPasswordInput v-model="password.confirm" autocomplete="new-password" />
            </AgFormField>
          </div>
        </AgCard>

        <div class="ag:flex ag:justify-end">
          <AgButton type="submit" :loading="saving">{{ __('Save changes', 'wc-account-genius') }}</AgButton>
        </div>
      </form>
    </ViewState>
  </div>
</template>
