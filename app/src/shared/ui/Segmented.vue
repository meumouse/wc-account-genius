<script setup lang="ts">
import { ref } from 'vue';

export interface SegmentedOption {
  value: string;
  label: string;
}

/**
 * Segmented control: a few mutually exclusive choices side by side (chart period, list layout). A
 * radio group: arrow keys move the choice, only the chosen segment is in the tab order.
 */
const model = defineModel<string>({ required: true });

const props = withDefaults(defineProps<{ options: SegmentedOption[]; label: string; size?: 'sm' | 'md' }>(), { size: 'sm' });

const buttons = ref<HTMLElement[]>([]);

function onKeydown(event: KeyboardEvent, index: number): void {
  const moves: Record<string, number> = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };

  if (!(event.key in moves)) {
    return;
  }

  event.preventDefault();

  const next = (index + moves[event.key] + props.options.length) % props.options.length;

  model.value = props.options[next].value;
  buttons.value[next]?.focus();
}
</script>

<template>
  <div role="radiogroup" :aria-label="label" class="ag:inline-flex ag:max-w-full ag:gap-0.5 ag:overflow-x-auto ag:rounded-control ag:bg-(--ag-segmented-bg) ag:p-0.5" data-ag-component="segmented">
    <button
      v-for="(option, index) in options"
      :key="option.value"
      ref="buttons"
      type="button"
      role="radio"
      :aria-checked="model === option.value"
      :tabindex="model === option.value ? 0 : -1"
      :class="[
        'ag:shrink-0 ag:whitespace-nowrap ag:rounded-[calc(var(--ag-radius-control)-2px)] ag:font-medium ag:transition-colors ag:focus-visible:outline-2 ag:focus-visible:outline-primary',
        size === 'sm' ? 'ag:px-3 ag:py-1.5 ag:text-xs' : 'ag:px-4 ag:py-2 ag:text-sm',
        model === option.value ? 'ag:bg-(--ag-segmented-active-bg) ag:text-(--ag-segmented-active-text) ag:shadow-sm' : 'ag:text-muted ag:hover:text-text',
      ]"
      @click="model = option.value"
      @keydown="onKeydown($event, index)"
    >
      {{ option.label }}
    </button>
  </div>
</template>
