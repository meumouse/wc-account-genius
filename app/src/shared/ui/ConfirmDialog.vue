<script setup lang="ts">
import Button from './Button.vue';
import Modal from './Modal.vue';
import { __ } from '@/shared/i18n';

const open = defineModel<boolean>('open', { default: false });

withDefaults(
  defineProps<{ title: string; message?: string; confirmLabel?: string; danger?: boolean; loading?: boolean }>(),
  { message: '', confirmLabel: '', danger: false, loading: false },
);

defineEmits<{ confirm: [] }>();
</script>

<template>
  <Modal v-model:open="open" :title="title" size="sm" :persistent="loading">
    <p v-if="message" class="ag:text-sm ag:text-muted">{{ message }}</p>
    <slot />
    <template #footer>
      <Button variant="ghost" :disabled="loading" @click="open = false">{{ __('Cancel') }}</Button>
      <Button :variant="danger ? 'danger' : 'primary'" :loading="loading" @click="$emit('confirm')">
        {{ confirmLabel || __('Confirm') }}
      </Button>
    </template>
  </Modal>
</template>
