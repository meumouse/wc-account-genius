<script setup lang="ts">
import { computed } from 'vue';
import ColorPicker from '@/shared/ui/ColorPicker.vue';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
defineProps<{ field: FieldDefinition }>();

const color = computed({
  get: () => (typeof model.value === 'string' && model.value ? model.value : '#000000'),
  set: (value: string) => (model.value = value),
});
</script>

<template>
  <ColorPicker v-model="color" />
</template>
