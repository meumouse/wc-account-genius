<script setup lang="ts">
import { useId } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import { useFieldContext } from './form';

const model = defineModel<boolean>({ default: false });

withDefaults(defineProps<{ label?: string; description?: string; disabled?: boolean }>(), { label: '', description: '', disabled: false });

const id = `ag-checkbox-${useId()}`;
/** Inside an AgFormField (a consent the form requires): its error describes the box and marks it invalid. */
const field = useFieldContext();
</script>

<template>
  <label :for="id" class="ag:flex ag:cursor-pointer ag:items-start ag:gap-3 ag:has-disabled:cursor-not-allowed ag:has-disabled:opacity-60" data-ag-component="checkbox">
    <span class="ag:relative ag:mt-0.5 ag:inline-flex ag:size-5 ag:shrink-0">
      <input
        :id="id"
        v-model="model"
        type="checkbox"
        :disabled="disabled"
        :required="field?.required.value || undefined"
        :aria-invalid="field?.invalid.value || undefined"
        :aria-describedby="field?.describedBy.value"
        class="ag:peer ag:m-0 ag:size-5 ag:cursor-pointer ag:appearance-none ag:shadow-none ag:before:hidden ag:rounded-[calc(var(--ag-input-radius)/2)] ag:border ag:border-(--ag-input-border) ag:bg-(--ag-input-bg) ag:transition-colors ag:aria-invalid:border-danger ag:checked:border-primary ag:checked:bg-primary ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-primary"
      />
      <AgIcon icon="check" :size="16" class="ag:pointer-events-none ag:absolute ag:left-0.5 ag:top-0.5 ag:hidden ag:text-primary-contrast ag:peer-checked:block" />
    </span>
    <span v-if="label || description || $slots.default" class="ag:flex ag:flex-col">
      <span class="ag:text-sm ag:text-text"><slot>{{ label }}</slot></span>
      <span v-if="description" class="ag:text-xs ag:text-muted">{{ description }}</span>
    </span>
  </label>
</template>
