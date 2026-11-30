<script setup lang="ts">
import { ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import GoogleMark from '@/shared/icons/GoogleMark.vue';
import { customerApi } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import type { GoogleAccount } from '../types';

/**
 * Profile card of the Google account (module google_login): link one (Google's consent screen, then
 * back here through the callback route, which shows the result as a notice) or unlink it.
 */
const props = defineProps<{ account: GoogleAccount | null }>();
const emit = defineEmits<{ update: [account: GoogleAccount | null] }>();

const toasts = useToasts();
const linking = ref(false);
const confirming = ref(false);
const unlinking = ref(false);

async function link(): Promise<void> {
  linking.value = true;

  try {
    const { url } = await customerApi.googleLink();

    window.location.assign(url);
  } catch (reason) {
    linking.value = false;
    toasts.error(reason instanceof Error ? reason.message : String(reason));
  }
}

async function unlink(): Promise<void> {
  unlinking.value = true;

  try {
    await customerApi.googleUnlink();
    emit('update', null);
    confirming.value = false;
    toasts.success(__('Your Google account is no longer linked.'));
  } catch (reason) {
    toasts.error(reason instanceof Error ? reason.message : String(reason));
  } finally {
    unlinking.value = false;
  }
}
</script>

<template>
  <AgCard :title="__('Google')" data-ag-component="google-account">
    <template #actions>
      <AgButton v-if="props.account" variant="outline" size="sm" icon="unlink" data-ag-action="google-unlink" @click="confirming = true">{{ __('Unlink') }}</AgButton>
      <AgButton v-else variant="outline" size="sm" :loading="linking" data-ag-action="google-link" @click="link">
        <GoogleMark v-if="!linking" :size="16" />
        {{ __('Link account') }}
      </AgButton>
    </template>

    <div class="ag:flex ag:flex-col ag:gap-2">
      <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
        <span class="ag:min-w-0 ag:break-all ag:text-sm ag:font-medium ag:text-text">{{ props.account ? props.account.email || __('Google account') : __('Not linked') }}</span>
        <AgBadge v-if="props.account" tone="success" icon="check-circle">{{ __('Linked') }}</AgBadge>
      </div>
      <p class="ag:text-sm ag:text-muted">
        <template v-if="props.account">
          {{ props.account.linked_at ? sprintf(__('You can sign in with this Google account. Linked on %s.'), props.account.linked_at.formatted) : __('You can sign in with this Google account.') }}
        </template>
        <template v-else>{{ __('Link your Google account to sign in with one click, without a password.') }}</template>
      </p>
    </div>

    <AgConfirmDialog
      v-model:open="confirming"
      :title="__('Unlink your Google account?')"
      :message="__('You will no longer be able to sign in with Google. If you never set a password, use “Lost your password?” on the sign in screen to create one.')"
      :confirm-label="__('Unlink')"
      danger
      :loading="unlinking"
      @confirm="unlink"
    />
  </AgCard>
</template>
