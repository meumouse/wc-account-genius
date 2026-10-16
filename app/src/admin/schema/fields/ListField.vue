<script setup lang="ts">
import { computed, ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import { __ } from '@/shared/i18n';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
defineProps<{ field: FieldDefinition }>();

const items = computed(() => (Array.isArray(model.value) ? (model.value as string[]) : []));
const draft = ref('');

function add(): void {
  const value = draft.value.trim();

  if (value && !items.value.includes(value)) {
    model.value = [...items.value, value];
  }

  draft.value = '';
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-2">
    <div v-for="(item, index) in items" :key="item" class="ag:flex ag:items-center ag:gap-2">
      <span class="ag:flex-1 ag:truncate ag:rounded-control ag:bg-surface-muted ag:px-3 ag:py-2 ag:text-sm">{{ item }}</span>
      <AgIconButton icon="x" :label="__('Remove', 'wc-account-genius')" size="sm" @click="model = items.filter((_, i) => i !== index)" />
    </div>
    <div class="ag:flex ag:gap-2">
      <div class="ag:flex-1"><AgInput v-model="draft" :placeholder="field.placeholder || undefined" @keydown.enter.prevent="add" /></div>
      <AgButton variant="outline" icon="plus" @click="add">{{ __('Add', 'wc-account-genius') }}</AgButton>
    </div>
  </div>
</template>
