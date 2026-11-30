<script setup lang="ts">
import { computed, provide, useId } from 'vue';
import { fieldKey } from './form';

const props = withDefaults(
  defineProps<{
    label?: string;
    hint?: string;
    error?: string;
    required?: boolean;
    /** Use a <fieldset>/<legend> (radio groups, checkbox lists). */
    group?: boolean;
    /** Label beside the control instead of above it (switches, admin rows). */
    inline?: boolean;
  }>(),
  { label: '', hint: '', error: '', required: false, group: false, inline: false },
);

const id = `ag-field-${useId()}`;
const hintId = `${id}-hint`;
const errorId = `${id}-error`;

provide(fieldKey, {
  id,
  describedBy: computed(() => [props.hint ? hintId : '', props.error ? errorId : ''].filter(Boolean).join(' ') || undefined),
  invalid: computed(() => !!props.error),
  required: computed(() => props.required),
});
</script>

<template>
  <component
    :is="group ? 'fieldset' : 'div'"
    :class="inline ? 'ag:flex ag:items-start ag:justify-between ag:gap-4' : 'ag:flex ag:flex-col ag:gap-1.5'"
    data-ag-component="form-field"
  >
    <component
      :is="group ? 'legend' : 'label'"
      v-if="label"
      :for="group ? undefined : id"
      class="ag:text-sm ag:font-medium ag:text-(--ag-input-label)"
    >
      {{ label }}<span v-if="required" class="ag:text-danger" aria-hidden="true"> *</span>
    </component>
    <div :class="inline ? 'ag:shrink-0' : ''">
      <slot :id="id" />
    </div>
    <p v-if="hint && !inline" :id="hintId" class="ag:text-xs ag:text-muted">{{ hint }}</p>
    <!-- Not a live region: forms move the focus to the first invalid field (focusFirstInvalid), which reads it. -->
    <p v-if="error" :id="errorId" class="ag:text-xs ag:text-danger">{{ error }}</p>
  </component>
</template>
