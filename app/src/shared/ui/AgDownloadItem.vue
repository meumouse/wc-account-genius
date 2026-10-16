<script setup lang="ts">
import AgButton from './AgButton.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { Download } from '@/shared/commerce';
import { __, sprintf } from '@/shared/i18n';

defineProps<{ download: Download }>();
</script>

<template>
  <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-4 ag:py-4" data-ag-component="download-item">
    <span class="ag:flex ag:size-11 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-control ag:bg-primary/10 ag:text-primary">
      <AgIcon icon="arrow-in-down-square-half" :size="22" />
    </span>
    <div class="ag:min-w-0 ag:flex-1">
      <p class="ag:truncate ag:font-medium ag:text-text">{{ download.product.name }}</p>
      <p class="ag:truncate ag:text-sm ag:text-muted">{{ download.name }}</p>
      <p class="ag:mt-0.5 ag:text-xs ag:text-muted">
        {{ download.remaining === null ? __('Unlimited downloads', 'wc-account-genius') : sprintf(__('%d downloads left', 'wc-account-genius'), download.remaining) }}
        · {{ download.expires ? sprintf(__('Expires on %s', 'wc-account-genius'), download.expires.formatted) : __('Never expires', 'wc-account-genius') }}
      </p>
    </div>
    <AgButton :href="download.url" size="sm" icon="arrow-in-down-square-half">{{ __('Download', 'wc-account-genius') }}</AgButton>
  </div>
</template>
