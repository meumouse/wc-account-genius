<script setup lang="ts">
import { computed } from 'vue';
import AgBadge from './AgBadge.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import { __, sprintf } from '@/shared/i18n';

/** A device the account is signed in on: device icon, browser and system, partial IP and sign-in date. */
const props = withDefaults(
  defineProps<{ browser: string; os: string; device: 'desktop' | 'mobile' | 'tablet' | string; ip?: string; login?: string; current?: boolean }>(),
  { ip: '', login: '', current: false },
);

const icon = computed(() => ({ mobile: 'mobile', tablet: 'tablet' })[props.device] ?? 'monitor');
</script>

<template>
  <div class="ag:flex ag:items-center ag:gap-3" data-ag-component="session-item">
    <span class="ag:flex ag:size-10 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-control ag:bg-surface-muted ag:text-muted">
      <AgIcon :icon="icon" :size="20" />
    </span>
    <div class="ag:min-w-0 ag:flex-1">
      <p class="ag:flex ag:flex-wrap ag:items-center ag:gap-2 ag:text-sm ag:font-medium ag:text-text">
        {{ sprintf(__('%1$s on %2$s', 'wc-account-genius'), browser, os) }}
        <AgBadge v-if="current" tone="success">{{ __('This device', 'wc-account-genius') }}</AgBadge>
      </p>
      <p class="ag:text-xs ag:text-muted">
        <template v-if="login">{{ sprintf(__('Signed in on %s', 'wc-account-genius'), login) }}</template>
        <template v-if="ip"> · {{ ip }}</template>
      </p>
    </div>
  </div>
</template>
