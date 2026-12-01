<script setup lang="ts">
import { computed } from 'vue';
import Switch from '@/shared/ui/Switch.vue';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
defineProps<{ field: FieldDefinition; label?: string }>();

const checked = computed({
  get: () => model.value === true,
  set: (value: boolean) => (model.value = value),
});
</script>

<template>
  <Switch v-model="checked" :label="label" />
</template>
