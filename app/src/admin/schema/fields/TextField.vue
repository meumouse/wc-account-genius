<script setup lang="ts">
import { computed } from 'vue';
import AgInput from '@/shared/ui/AgInput.vue';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
const props = defineProps<{ field: FieldDefinition }>();

const type = computed(() => (props.field.type === 'url' ? 'url' : props.field.type === 'email' ? 'email' : 'text'));
const text = computed({
  get: () => (typeof model.value === 'string' || typeof model.value === 'number' ? String(model.value) : ''),
  set: (value: string) => (model.value = value),
});
</script>

<template>
  <AgInput v-model="text" :type="type" :placeholder="field.placeholder || undefined" />
</template>
