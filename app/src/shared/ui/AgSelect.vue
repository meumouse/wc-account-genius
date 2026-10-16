<script setup lang="ts">
import { computed } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import { controlBase, controlSizes, useFieldContext, type ControlSize } from './form';

export interface SelectOption {
  value: string;
  label: string;
  disabled?: boolean;
}

const model = defineModel<string>({ default: '' });

const props = withDefaults(
  defineProps<{
    options: SelectOption[];
    placeholder?: string;
    size?: ControlSize;
    disabled?: boolean;
    id?: string;
    autocomplete?: string;
    /** Accessible name when there is no visible label (AgFormField). */
    ariaLabel?: string;
  }>(),
  { placeholder: undefined, size: 'md', disabled: false, id: undefined, autocomplete: undefined, ariaLabel: undefined },
);

const field = useFieldContext();
const inputId = computed(() => props.id ?? field?.id);
</script>

<template>
  <div class="ag:relative" data-ag-component="select">
    <select
      :id="inputId"
      v-model="model"
      :disabled="disabled"
      :autocomplete="autocomplete"
      :required="field?.required.value || undefined"
      :aria-invalid="field?.invalid.value || undefined"
      :aria-describedby="field?.describedBy.value"
      :aria-label="ariaLabel"
      :class="[controlBase, controlSizes[size], 'ag:pr-9 ag:cursor-pointer']"
    >
      <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
      <option v-for="option in options" :key="option.value" :value="option.value" :disabled="option.disabled">{{ option.label }}</option>
    </select>
    <AgIcon icon="chevron-down" :size="18" class="ag:pointer-events-none ag:absolute ag:right-3 ag:top-1/2 ag:-translate-y-1/2 ag:text-muted" />
  </div>
</template>
