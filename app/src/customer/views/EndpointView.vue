<script setup lang="ts">
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import { __, sprintf } from '@/shared/i18n';

defineProps<{
  endpoint: string;
  value?: string;
}>();
</script>

<template>
  <AgCard :title="endpoint">
    <p class="ag:mb-6 ag:text-muted">
      {{ sprintf(__('The "%s" screen is not built yet.', 'wc-account-genius'), endpoint) }}
      <span v-if="value">{{ sprintf(__('Value: %s', 'wc-account-genius'), value) }}</span>
    </p>
    <AgButton to="/" variant="ghost" icon="home">{{ __('Back to dashboard', 'wc-account-genius') }}</AgButton>
  </AgCard>
</template>
