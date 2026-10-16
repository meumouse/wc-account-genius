<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import { customerApi } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';

const router = useRouter();
const toasts = useToasts();
const busy = ref(false);

async function logout(): Promise<void> {
  busy.value = true;

  try {
    const { redirect } = await customerApi.logout();

    window.location.assign(redirect);
  } catch (reason) {
    busy.value = false;
    toasts.error(reason instanceof Error ? reason.message : String(reason));
  }
}
</script>

<template>
  <AgCard :title="__('Log out', 'wc-account-genius')" data-ag-view="logout">
    <p class="ag:text-muted">{{ __('Are you sure you want to log out?', 'wc-account-genius') }}</p>
    <div class="ag:mt-6 ag:flex ag:flex-wrap ag:gap-2">
      <AgButton icon="arrow-out-right-square-half" :loading="busy" @click="logout">{{ __('Confirm and log out', 'wc-account-genius') }}</AgButton>
      <AgButton variant="ghost" :disabled="busy" @click="router.push('/')">{{ __('Cancel', 'wc-account-genius') }}</AgButton>
    </div>
  </AgCard>
</template>
