<script setup lang="ts">
import AgButton from './AgButton.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from './AgIconButton.vue';
import { __ } from '@/shared/i18n';

/** A store announcement across the top of the page: icon, text, an optional link and a close button. */
withDefaults(defineProps<{ text: string; tone?: 'info' | 'success' | 'warning'; actionLabel?: string; actionUrl?: string; dismissible?: boolean }>(), {
  tone: 'info',
  actionLabel: '',
  actionUrl: '',
  dismissible: true,
});

defineEmits<{ dismiss: [] }>();

const icons = { info: 'bell-ring', success: 'sparkles', warning: 'alert-triangle' } as const;
</script>

<template>
  <div
    role="status"
    :class="[
      'ag:flex ag:items-start ag:gap-3 ag:rounded-(--ag-card-radius) ag:border ag:px-4 ag:py-3 ag:@xl:items-center',
      tone === 'success' ? 'ag:border-(--ag-notice-success-border) ag:bg-(--ag-notice-success-bg)' : tone === 'warning' ? 'ag:border-(--ag-notice-warning-border) ag:bg-(--ag-notice-warning-bg)' : 'ag:border-(--ag-notice-info-border) ag:bg-(--ag-notice-info-bg)',
    ]"
    data-ag-component="banner"
  >
    <AgIcon :icon="icons[tone]" :size="20" :class="['ag:mt-0.5 ag:shrink-0 ag:@xl:mt-0', tone === 'success' ? 'ag:text-success' : tone === 'warning' ? 'ag:text-warning' : 'ag:text-info']" />
    <div class="ag:flex ag:min-w-0 ag:flex-1 ag:flex-col ag:gap-2 ag:@xl:flex-row ag:@xl:items-center ag:@xl:justify-between">
      <p class="ag:whitespace-pre-line ag:text-sm ag:text-text">{{ text }}</p>
      <div v-if="actionLabel && actionUrl"><AgButton :href="actionUrl" size="sm" variant="outline">{{ actionLabel }}</AgButton></div>
    </div>
    <AgIconButton v-if="dismissible" icon="x" size="sm" :label="__('Dismiss', 'wc-account-genius')" class="ag:-my-1 ag:shrink-0" @click="$emit('dismiss')" />
  </div>
</template>
