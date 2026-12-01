<script setup lang="ts">
import { computed, ref } from 'vue';
import AgBanner from '@/shared/ui/AgBanner.vue';
import { __ } from '@/shared/i18n';
import { useSession } from '../stores/session';
import type { WhatsappLoginConfig } from '../types';

/**
 * Dashboard notice while the customer hasn't confirmed a WhatsApp number (module whatsapp_login,
 * Joinotify able to send the code): it links to the profile, where the number is confirmed.
 * Dismissing hides it in this browser until the number changes.
 */
const session = useSession();
const config = computed(() => session.boot.modules.whatsapp_login as unknown as WhatsappLoginConfig | undefined);
const account = computed(() => (config.value?.ready ? config.value.account : undefined));
const key = computed(() => `ag-whatsapp-notice-${account.value?.number ?? ''}`);

function readDismissed(): boolean {
  try {
    return window.localStorage.getItem(key.value) === '1';
  } catch {
    return false;
  }
}

const dismissed = ref(readDismissed());

function dismiss(): void {
  dismissed.value = true;

  try {
    window.localStorage.setItem(key.value, '1');
  } catch {
    // Storage blocked: hidden for this page only.
  }
}
</script>

<template>
  <AgBanner
    v-if="account && !account.verified && !dismissed"
    tone="warning"
    :text="account.number ? __('Confirm your WhatsApp number to receive updates about your orders.') : __('Add your WhatsApp number to receive updates about your orders.')"
    :action-label="account.number ? __('Confirm now') : __('Add number')"
    :action-url="session.url(session.endpointPath('edit-account'))"
    data-ag-component="whatsapp-notice"
    @dismiss="dismiss"
  />
</template>
