<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import Button from '@/shared/ui/Button.vue';
import Card from '@/shared/ui/Card.vue';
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
  <Card :title="__('Log out')" data-ag-view="logout">
    <p class="ag:text-muted">{{ __('Are you sure you want to log out?') }}</p>
    <div class="ag:mt-6 ag:flex ag:flex-wrap ag:gap-2">
      <Button icon="arrow-out-right-square-half" :loading="busy" @click="logout">{{ __('Confirm and log out') }}</Button>
      <Button variant="ghost" :disabled="busy" @click="router.push('/')">{{ __('Cancel') }}</Button>
    </div>
  </Card>
</template>
