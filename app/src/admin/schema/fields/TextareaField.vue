<script setup lang="ts">
import { computed } from 'vue';
import AgTextarea from '@/shared/ui/AgTextarea.vue';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
defineProps<{ field: FieldDefinition }>();

const text = computed({
  get: () => (typeof model.value === 'string' ? model.value : ''),
  set: (value: string) => (model.value = value),
});
</script>

<template>
  <AgTextarea v-model="text" :placeholder="field.placeholder || undefined" :rows="3" />
</template>
