<script setup lang="ts">
import { computed } from 'vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
defineProps<{ field: FieldDefinition; label?: string }>();

const checked = computed({
  get: () => model.value === true,
  set: (value: boolean) => (model.value = value),
});
</script>

<template>
  <AgSwitch v-model="checked" :label="label" />
</template>
