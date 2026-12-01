<script setup lang="ts">
import { computed } from 'vue';
import AgInput from '@/shared/ui/AgInput.vue';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
const props = defineProps<{ field: FieldDefinition }>();

const number = computed({
  get: () => (typeof model.value === 'number' ? model.value : Number(model.value ?? 0)),
  set: (value: string | number) => {
    const parsed = Number(value);

    model.value = Number.isNaN(parsed) ? value : props.field.integer ? Math.trunc(parsed) : parsed;
  },
});
</script>

<template>
  <div class="ag:w-40">
    <AgInput v-model="number" type="number" :min="field.min ?? undefined" :max="field.max ?? undefined" :step="field.step ?? (field.integer ? 1 : 'any')" />
  </div>
</template>
