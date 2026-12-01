<script setup lang="ts">
import { useId } from 'vue';
import AgBadge from './AgBadge.vue';

export interface RadioOption {
  value: string;
  label: string;
  description?: string;
  /** Short tag next to the label, e.g. "Recommended". */
  badge?: string;
}

const model = defineModel<string>({ default: '' });

withDefaults(defineProps<{ options: RadioOption[]; inline?: boolean; disabled?: boolean }>(), { inline: false, disabled: false });

const name = `ag-radio-${useId()}`;
</script>

<template>
  <div :class="['ag:flex ag:gap-3', inline ? 'ag:flex-row ag:flex-wrap' : 'ag:flex-col']" role="radiogroup" data-ag-component="radio-group">
    <label
      v-for="option in options"
      :key="option.value"
      class="ag:flex ag:cursor-pointer ag:items-start ag:gap-3 ag:has-disabled:cursor-not-allowed ag:has-disabled:opacity-60"
    >
      <input
        v-model="model"
        type="radio"
        :name="name"
        :value="option.value"
        :disabled="disabled"
        class="ag:mt-0.5 ag:size-5 ag:shrink-0 ag:cursor-pointer ag:rounded-full ag:border ag:border-(--ag-input-border) ag:bg-(--ag-input-bg) ag:transition-colors ag:checked:border-[6px] ag:checked:border-primary ag:appearance-none ag:shadow-none ag:before:hidden ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-primary"
      />
      <span class="ag:flex ag:flex-col">
        <span class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
          <span class="ag:text-sm ag:text-text">{{ option.label }}</span>
          <AgBadge v-if="option.badge" tone="success">{{ option.badge }}</AgBadge>
        </span>
        <span v-if="option.description" class="ag:text-xs ag:text-muted">{{ option.description }}</span>
      </span>
    </label>
  </div>
</template>
