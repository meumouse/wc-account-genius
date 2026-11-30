<script setup lang="ts">
import { computed } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { IconRef } from '@/shared/icons/types';
import { controlBase, controlSizes, useFieldContext, type ControlSize } from './form';

const model = defineModel<string | number>({ default: '' });

const props = withDefaults(
  defineProps<{
    type?: 'text' | 'email' | 'tel' | 'url' | 'number' | 'password' | 'search' | 'date';
    placeholder?: string;
    autocomplete?: string;
    size?: ControlSize;
    icon?: IconRef | string;
    disabled?: boolean;
    readonly?: boolean;
    min?: number | string;
    max?: number | string;
    step?: number | string;
    maxlength?: number;
    minlength?: number;
    /** Virtual keyboard on phones (`numeric` for card numbers and codes). */
    inputmode?: 'text' | 'numeric' | 'decimal' | 'tel' | 'email' | 'url' | 'search' | 'none';
    /** Label of the Enter key on phone keyboards. */
    enterkeyhint?: 'enter' | 'done' | 'go' | 'next' | 'previous' | 'search' | 'send';
    /** Stable field name: browsers and password managers need it (or a stable id) to autofill. */
    name?: string;
    /** `false` for user names and codes, which must not be corrected or capitalized. */
    spellcheck?: boolean;
    autocapitalize?: 'off' | 'none' | 'on' | 'sentences' | 'words' | 'characters';
    /** Id override when used outside AgFormField. */
    id?: string;
    /** Accessible name when there is no visible label (AgFormField). */
    ariaLabel?: string;
  }>(),
  {
    type: 'text',
    placeholder: undefined,
    autocomplete: undefined,
    size: 'md',
    icon: undefined,
    disabled: false,
    readonly: false,
    min: undefined,
    max: undefined,
    step: undefined,
    maxlength: undefined,
    minlength: undefined,
    inputmode: undefined,
    enterkeyhint: undefined,
    name: undefined,
    spellcheck: undefined,
    autocapitalize: undefined,
    id: undefined,
    ariaLabel: undefined,
  },
);

const field = useFieldContext();
const inputId = computed(() => props.id ?? field?.id);
</script>

<template>
  <div class="ag:relative" data-ag-component="input">
    <AgIcon v-if="icon" :icon="icon" :size="18" class="ag:pointer-events-none ag:absolute ag:left-3 ag:top-1/2 ag:-translate-y-1/2 ag:text-muted" />
    <input
      :id="inputId"
      v-model="model"
      :type="type"
      :placeholder="placeholder"
      :autocomplete="autocomplete"
      :disabled="disabled"
      :readonly="readonly"
      :min="min"
      :max="max"
      :step="step"
      :maxlength="maxlength"
      :minlength="minlength"
      :inputmode="inputmode"
      :enterkeyhint="enterkeyhint"
      :name="name"
      :spellcheck="spellcheck"
      :autocapitalize="autocapitalize"
      :required="field?.required.value || undefined"
      :aria-invalid="field?.invalid.value || undefined"
      :aria-describedby="field?.describedBy.value"
      :aria-label="ariaLabel"
      :class="[controlBase, controlSizes[size], icon ? 'ag:pl-10' : '', $slots.end ? 'ag:pr-11' : '']"
    />
    <div v-if="$slots.end" class="ag:absolute ag:right-1 ag:top-1/2 ag:-translate-y-1/2">
      <slot name="end" />
    </div>
  </div>
</template>
