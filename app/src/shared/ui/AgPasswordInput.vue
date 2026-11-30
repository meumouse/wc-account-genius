<script setup lang="ts">
import { computed, ref } from 'vue';
import AgInput from './AgInput.vue';
import AgIconButton from './AgIconButton.vue';
import { __ } from '@/shared/i18n';

const model = defineModel<string>({ default: '' });

const props = withDefaults(
  defineProps<{
    autocomplete?: 'current-password' | 'new-password' | 'off';
    placeholder?: string;
    disabled?: boolean;
    showStrength?: boolean;
    /** Stable field name for password managers. */
    name?: string;
    minlength?: number;
    enterkeyhint?: 'enter' | 'done' | 'go' | 'next' | 'previous' | 'search' | 'send';
  }>(),
  {
    autocomplete: 'current-password',
    placeholder: undefined,
    disabled: false,
    showStrength: false,
    name: undefined,
    minlength: undefined,
    enterkeyhint: undefined,
  },
);

const visible = ref(false);

/** Rough strength 0–4 from length and character classes (the server enforces its own rules). */
const strength = computed(() => {
  const value = model.value;

  if (!value) {
    return 0;
  }

  const classes = [/[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/].filter((re) => re.test(value)).length;

  return Math.min(4, (value.length >= 12 ? 2 : value.length >= 8 ? 1 : 0) + Math.max(0, classes - 1));
});

const strengthLabel = computed(() => [__('Very weak'), __('Weak'), __('Fair'), __('Good'), __('Strong')][strength.value]);
const strengthColor = computed(() => ['ag:bg-danger', 'ag:bg-danger', 'ag:bg-warning', 'ag:bg-info', 'ag:bg-success'][strength.value]);
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-2" data-ag-component="password-input">
    <AgInput
      v-model="model"
      :type="visible ? 'text' : 'password'"
      :autocomplete="props.autocomplete"
      :placeholder="placeholder"
      :disabled="disabled"
      :name="name"
      :minlength="minlength"
      :enterkeyhint="enterkeyhint"
      :spellcheck="false"
      autocapitalize="none"
    >
      <template #end>
        <!-- A toggle: the name stays put and aria-pressed carries the state. -->
        <AgIconButton
          :icon="visible ? 'eye-slash' : 'eye'"
          :label="__('Show password')"
          :aria-pressed="visible"
          size="sm"
          @click="visible = !visible"
        />
      </template>
    </AgInput>
    <div v-if="showStrength && model" class="ag:flex ag:items-center ag:gap-2" aria-live="polite">
      <div class="ag:flex ag:flex-1 ag:gap-1">
        <span v-for="index in 4" :key="index" :class="['ag:h-1 ag:flex-1 ag:rounded-full', index <= strength ? strengthColor : 'ag:bg-border']" />
      </div>
      <span class="ag:text-xs ag:text-muted">{{ strengthLabel }}</span>
    </div>
  </div>
</template>
