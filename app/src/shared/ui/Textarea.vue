<script setup lang="ts">
import { computed } from 'vue';
import { controlBase, useFieldContext } from './form';

const model = defineModel<string>({ default: '' });

const props = withDefaults(
  defineProps<{ rows?: number; placeholder?: string; disabled?: boolean; maxlength?: number; monospace?: boolean; id?: string; name?: string }>(),
  { rows: 4, placeholder: undefined, disabled: false, maxlength: undefined, monospace: false, id: undefined, name: undefined },
);

const field = useFieldContext();
const inputId = computed(() => props.id ?? field?.id);
</script>

<template>
  <textarea
    :id="inputId"
    v-model="model"
    :rows="rows"
    :placeholder="placeholder"
    :disabled="disabled"
    :maxlength="maxlength"
    :name="name"
    :required="field?.required.value || undefined"
    :aria-invalid="field?.invalid.value || undefined"
    :aria-describedby="field?.describedBy.value"
    :class="[controlBase, 'ag:py-2 ag:min-h-20 ag:resize-y', monospace ? 'ag:font-mono ag:text-xs' : '']"
    data-ag-component="textarea"
  />
</template>
