<script setup lang="ts">
import { computed, ref } from 'vue';
import { useFieldContext, type ControlSize } from './form';

/**
 * One-time code: one box per digit. A single real input sits over the boxes, so pasting the whole
 * code, the browser's code autofill (`one-time-code`) and screen readers all work as with any field.
 * Emits `complete` once every digit is in.
 */
const model = defineModel<string>({ default: '' });

const props = withDefaults(
  defineProps<{
    length?: number;
    size?: ControlSize;
    disabled?: boolean;
    id?: string;
    autofocus?: boolean;
    name?: string;
  }>(),
  { length: 6, size: 'md', disabled: false, id: undefined, autofocus: false, name: 'one-time-code' },
);

const emit = defineEmits<{ complete: [code: string] }>();

const field = useFieldContext();
const inputId = computed(() => props.id ?? field?.id);
const input = ref<HTMLInputElement | null>(null);
const focused = ref(false);
const boxSize = computed(() => ({ sm: 'ag:h-10 ag:text-base', md: 'ag:h-12 ag:text-lg', lg: 'ag:h-14 ag:text-xl' })[props.size]);
/** Box the next digit goes into (the last one once full). */
const current = computed(() => Math.min(model.value.length, props.length - 1));

function onInput(event: Event): void {
  const target = event.target as HTMLInputElement;
  const value = target.value.replace(/\D+/g, '').slice(0, props.length);

  target.value = value;
  model.value = value;

  if (value.length === props.length) {
    emit('complete', value);
  }
}

/** Keep the caret at the end: the boxes show the digits, so editing happens from the end only. */
function toEnd(): void {
  const end = input.value?.value.length ?? 0;

  input.value?.setSelectionRange(end, end);
}

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
  <div class="ag:relative ag:w-full" data-ag-component="input" data-ag-variant="otp">
    <div aria-hidden="true" class="ag:grid ag:gap-2" :style="{ gridTemplateColumns: `repeat(${length}, minmax(0, 1fr))` }">
      <div
        v-for="index in length"
        :key="index"
        :class="[
          boxSize,
          'ag:flex ag:items-center ag:justify-center ag:rounded-(--ag-input-radius) ag:border ag:bg-(--ag-input-bg) ag:font-semibold ag:tabular-nums ag:text-(--ag-input-text)',
          'ag:transition-colors ag:duration-(--ag-duration)',
          field?.invalid.value
            ? 'ag:border-danger'
            : focused && index - 1 === current
              ? 'ag:border-2 ag:border-(--ag-input-focus-border)'
              : 'ag:border-(--ag-input-border)',
          disabled ? 'ag:opacity-60' : '',
        ]"
      >
        <template v-if="model[index - 1]">{{ model[index - 1] }}</template>
        <span v-else-if="focused && index - 1 === current" class="ag:h-5 ag:w-px ag:animate-pulse ag:bg-(--ag-input-text)" />
      </div>
    </div>
    <input
      :id="inputId"
      ref="input"
      :value="model"
      type="text"
      inputmode="numeric"
      autocomplete="one-time-code"
      enterkeyhint="done"
      :name="name"
      :pattern="`\\d{${length}}`"
      :maxlength="length"
      :disabled="disabled"
      :autofocus="autofocus"
      :required="field?.required.value || undefined"
      :aria-invalid="field?.invalid.value || undefined"
      :aria-describedby="field?.describedBy.value"
      class="ag:absolute ag:inset-0 ag:size-full ag:cursor-text ag:border-0 ag:bg-transparent ag:text-transparent ag:caret-transparent ag:opacity-0 ag:outline-none ag:disabled:cursor-not-allowed"
      @input="onInput"
      @focus="(focused = true), toEnd()"
      @blur="focused = false"
      @click="toEnd"
      @keyup="toEnd"
    />
  </div>
</template>
