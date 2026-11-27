<script setup lang="ts">
import AgButton from './AgButton.vue';
import { __, sprintf } from '@/shared/i18n';

/** "Load more" under a list, with how many items show out of the total. Hidden once all are shown. */
withDefaults(defineProps<{ shown: number; total: number; loading?: boolean; label?: string }>(), { loading: false, label: '' });

defineEmits<{ more: [] }>();
</script>

<template>
  <div v-if="shown < total" class="ag:flex ag:flex-col ag:items-center ag:gap-2 ag:pt-2 ag:@md:flex-row ag:@md:justify-between" data-ag-component="load-more">
    <p class="ag:text-sm ag:text-muted" aria-live="polite">{{ sprintf(__('Showing %1$d of %2$d', 'wc-account-genius'), shown, total) }}</p>
    <AgButton variant="outline" size="sm" :loading="loading" @click="$emit('more')">{{ label || __('Load more', 'wc-account-genius') }}</AgButton>
  </div>
</template>
