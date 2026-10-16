<script setup lang="ts">
import { computed } from 'vue';
import AgColorPicker from '@/shared/ui/AgColorPicker.vue';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
defineProps<{ field: FieldDefinition }>();

const color = computed({
  get: () => (typeof model.value === 'string' && model.value ? model.value : '#000000'),
  set: (value: string) => (model.value = value),
});
</script>

<template>
  <AgColorPicker v-model="color" />
</template>
