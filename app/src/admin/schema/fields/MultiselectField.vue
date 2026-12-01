<script setup lang="ts">
import { computed } from 'vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
defineProps<{ field: FieldDefinition }>();

const selected = computed(() => (Array.isArray(model.value) ? (model.value as string[]) : []));

function toggle(value: string, checked: boolean): void {
  model.value = checked ? [...selected.value, value] : selected.value.filter((item) => item !== value);
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-2">
    <AgCheckbox
      v-for="option in field.options"
      :key="option.value"
      :model-value="selected.includes(option.value)"
      :label="option.label"
      @update:model-value="toggle(option.value, $event)"
    />
  </div>
</template>
