<script setup lang="ts">
import { computed } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import ObjectField from './ObjectField.vue';
import { emptyValue } from '../conditions';
import { __, sprintf } from '@/shared/i18n';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
const props = defineProps<{ field: FieldDefinition }>();

const rows = computed(() => (Array.isArray(model.value) ? (model.value as Record<string, unknown>[]) : []));
const full = computed(() => props.field.max_items !== null && rows.value.length >= props.field.max_items);

function add(): void {
  model.value = [...rows.value, emptyValue({ ...props.field, type: 'object' })];
}

function update(index: number, value: unknown): void {
  model.value = rows.value.map((row, i) => (i === index ? (value as Record<string, unknown>) : row));
}

function move(index: number, step: number): void {
  const next = [...rows.value];
  const [row] = next.splice(index, 1);

  next.splice(index + step, 0, row);
  model.value = next;
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-3">
    <div v-for="(row, index) in rows" :key="index" class="ag:rounded-control ag:border ag:border-border ag:p-4">
      <div class="ag:mb-3 ag:flex ag:items-center ag:justify-between ag:gap-2">
        <span class="ag:text-xs ag:font-medium ag:uppercase ag:tracking-wide ag:text-muted">{{ sprintf('%s %d', field.item_label || __('Item', 'wc-account-genius'), index + 1) }}</span>
        <div class="ag:flex ag:gap-1">
          <AgIconButton icon="chevron-left" class="ag:rotate-90" :label="__('Move up', 'wc-account-genius')" size="sm" :disabled="index === 0" @click="move(index, -1)" />
          <AgIconButton icon="chevron-right" class="ag:rotate-90" :label="__('Move down', 'wc-account-genius')" size="sm" :disabled="index === rows.length - 1" @click="move(index, 1)" />
          <AgIconButton icon="trash" :label="__('Remove', 'wc-account-genius')" size="sm" @click="model = rows.filter((_, i) => i !== index)" />
        </div>
      </div>
      <ObjectField :model-value="row" :field="field" @update:model-value="update(index, $event)" />
    </div>
    <div>
      <AgButton variant="outline" size="sm" icon="plus" :disabled="full" @click="add">
        {{ sprintf(__('Add %s', 'wc-account-genius'), (field.item_label || __('item', 'wc-account-genius')).toLowerCase()) }}
      </AgButton>
    </div>
  </div>
</template>
