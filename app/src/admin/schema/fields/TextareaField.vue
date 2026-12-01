<script setup lang="ts">
import { computed } from 'vue';
import Textarea from '@/shared/ui/Textarea.vue';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
defineProps<{ field: FieldDefinition }>();

const text = computed({
  get: () => (typeof model.value === 'string' ? model.value : ''),
  set: (value: string) => (model.value = value),
});
</script>

<template>
  <Textarea v-model="text" :placeholder="field.placeholder || undefined" :rows="3" />
</template>
