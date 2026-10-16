<script setup lang="ts">
import { computed } from 'vue';
import FieldRenderer from '../FieldRenderer.vue';
import { isVisible } from '../conditions';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
defineProps<{ field: FieldDefinition }>();

const value = computed<Record<string, unknown>>(() => (model.value && typeof model.value === 'object' && !Array.isArray(model.value) ? (model.value as Record<string, unknown>) : {}));

function update(key: string, next: unknown): void {
  model.value = { ...value.value, [key]: next };
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-4">
    <template v-for="child in field.fields" :key="child.key">
      <FieldRenderer v-if="isVisible(child, value)" :model-value="value[child.key]" :field="child" layout="stacked" @update:model-value="update(child.key, $event)" />
    </template>
  </div>
</template>
