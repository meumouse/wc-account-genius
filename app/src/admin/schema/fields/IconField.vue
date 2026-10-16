<script setup lang="ts">
import { computed, ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import IconPicker from '../../icons/IconPicker.vue';
import type { IconRef } from '@/shared/icons/types';
import { __ } from '@/shared/i18n';
import type { FieldDefinition } from '../../types';

const model = defineModel<unknown>();
defineProps<{ field?: FieldDefinition }>();

const picking = ref(false);
const icon = computed<IconRef | null>(() => {
  const value = model.value as IconRef | [] | null | undefined;

  return value && !Array.isArray(value) && 'source' in value ? value : null;
});
</script>

<template>
  <div class="ag:flex ag:items-center ag:gap-3" data-ag-component="icon-field">
    <span class="ag:flex ag:size-10 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-control ag:border ag:border-border ag:bg-surface ag:text-text">
      <AgIcon v-if="icon" :icon="icon" :size="22" />
      <span v-else class="ag:text-xs ag:text-muted">—</span>
    </span>
    <AgButton variant="outline" size="sm" @click="picking = true">{{ icon ? __('Change', 'wc-account-genius') : __('Choose icon', 'wc-account-genius') }}</AgButton>
    <IconPicker v-model:open="picking" @select="model = $event ?? []" />
  </div>
</template>
