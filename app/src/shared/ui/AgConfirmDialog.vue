<script setup lang="ts">
import AgButton from './AgButton.vue';
import AgModal from './AgModal.vue';
import { __ } from '@/shared/i18n';

const open = defineModel<boolean>('open', { default: false });

withDefaults(
  defineProps<{ title: string; message?: string; confirmLabel?: string; danger?: boolean; loading?: boolean }>(),
  { message: '', confirmLabel: '', danger: false, loading: false },
);

defineEmits<{ confirm: [] }>();
</script>

<template>
  <AgModal v-model:open="open" :title="title" size="sm" :persistent="loading">
    <p v-if="message" class="ag:text-sm ag:text-muted">{{ message }}</p>
    <slot />
    <template #footer>
      <AgButton variant="ghost" :disabled="loading" @click="open = false">{{ __('Cancel', 'wc-account-genius') }}</AgButton>
      <AgButton :variant="danger ? 'danger' : 'primary'" :loading="loading" @click="$emit('confirm')">
        {{ confirmLabel || __('Confirm', 'wc-account-genius') }}
      </AgButton>
    </template>
  </AgModal>
</template>
