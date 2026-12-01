<script setup lang="ts">
import { computed } from 'vue';
import { useFieldContext } from './form';

/** Hex color (#rrggbb) with a native swatch and a text field; the editor also accepts references. */
const model = defineModel<string>({ default: '#000000' });

const props = withDefaults(defineProps<{ disabled?: boolean; id?: string }>(), { disabled: false, id: undefined });

const field = useFieldContext();
const inputId = computed(() => props.id ?? field?.id);
const swatch = computed(() => (/^#[0-9a-f]{6}$/i.test(model.value) ? model.value : '#000000'));
</script>

<template>
  <div class="ag:flex ag:items-center ag:gap-2" data-ag-component="color-picker">
    <input
      type="color"
      :value="swatch"
      :disabled="disabled"
      :aria-label="model"
      class="ag:size-10 ag:shrink-0 ag:cursor-pointer ag:rounded-(--ag-input-radius) ag:border ag:border-(--ag-input-border) ag:bg-(--ag-input-bg) ag:p-1"
      @input="model = ($event.target as HTMLInputElement).value"
    />
    <input
      :id="inputId"
      v-model.lazy="model"
      type="text"
      :disabled="disabled"
      spellcheck="false"
      :aria-describedby="field?.describedBy.value"
      class="ag:h-10 ag:w-32 ag:rounded-(--ag-input-radius) ag:border ag:border-(--ag-input-border) ag:bg-(--ag-input-bg) ag:px-3 ag:font-mono ag:text-xs ag:text-(--ag-input-text) ag:focus:outline-none ag:focus:border-2 ag:focus:border-(--ag-input-focus-border) ag:focus:shadow-none"
    />
  </div>
</template>
