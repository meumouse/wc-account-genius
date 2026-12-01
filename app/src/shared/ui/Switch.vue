<script setup lang="ts">
import { computed } from 'vue';
import { useFieldContext } from './form';

const model = defineModel<boolean>({ default: false });

const props = withDefaults(defineProps<{ label?: string; disabled?: boolean; id?: string }>(), { label: undefined, disabled: false, id: undefined });

const field = useFieldContext();
const inputId = computed(() => props.id ?? field?.id);
</script>

<template>
  <button
    :id="inputId"
    type="button"
    role="switch"
    :aria-checked="model"
    :aria-label="label"
    :aria-describedby="field?.describedBy.value"
    :disabled="disabled"
    :class="[
      'ag:relative ag:inline-flex ag:h-6 ag:w-11 ag:shrink-0 ag:items-center ag:rounded-full ag:transition-colors ag:duration-(--ag-duration)',
      'ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-primary ag:disabled:cursor-not-allowed ag:disabled:opacity-60',
      model ? 'ag:bg-primary' : 'ag:bg-(--ag-switch-off-bg,var(--ag-color-border))',
    ]"
    data-ag-component="switch"
    @click="model = !model"
  >
    <span
      :class="[
        'ag:inline-block ag:size-5 ag:rounded-full ag:bg-white ag:shadow ag:transition-transform ag:duration-(--ag-duration)',
        model ? 'ag:translate-x-5.5' : 'ag:translate-x-0.5',
      ]"
    />
  </button>
</template>
