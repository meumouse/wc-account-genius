<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { IconRef } from '@/shared/icons/types';
import { useFieldContext } from './form';
import { __, _n, sprintf } from '@/shared/i18n';

/**
 * Star rating control (1 to 5): native radio buttons, so arrow keys, forms and screen readers work
 * as usual; the stars light up to the one pointed at, and a word names the chosen rating. Inside an
 * `AgFormField group`, the legend names the group.
 */
const model = defineModel<number>({ default: 0 });

withDefaults(defineProps<{ size?: number; disabled?: boolean }>(), { size: 30, disabled: false });

const field = useFieldContext();
const name = `ag-rating-${useId()}`;
const hovered = ref(0);
const shown = computed(() => hovered.value || model.value);

const star: IconRef = { source: 'boxicons', name: 'star', pack: 'filled' };
const words = computed(() => [__('Terrible'), __('Poor'), __('Fair'), __('Very good'), __('Excellent')]);
</script>

<template>
  <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-x-3 ag:gap-y-1" data-ag-component="rating-input">
    <div
      role="radiogroup"
      class="ag:flex ag:items-center"
      :aria-describedby="field?.describedBy.value"
      :aria-invalid="field?.invalid.value || undefined"
      :aria-required="field?.required.value || undefined"
      @mouseleave="hovered = 0"
    >
      <label
        v-for="index in 5"
        :key="index"
        class="ag:flex ag:size-11 ag:cursor-pointer ag:items-center ag:justify-center ag:rounded-control ag:transition-transform ag:duration-(--ag-duration) ag:active:scale-90 ag:has-focus-visible:outline-2 ag:has-focus-visible:outline-primary ag:has-disabled:cursor-not-allowed ag:has-disabled:opacity-60"
        @mouseenter="hovered = disabled ? 0 : index"
      >
        <input v-model="model" type="radio" :name="name" :value="index" :disabled="disabled" class="ag:sr-only" />
        <AgIcon :icon="star" :size="size" :class="index <= shown ? 'ag:text-(--ag-rating-color)' : 'ag:text-(--ag-rating-empty)'" />
        <span class="ag:sr-only">{{ sprintf(_n('%d star', '%d stars', index), index) }}</span>
      </label>
    </div>
    <span v-if="shown" class="ag:text-sm ag:font-medium ag:text-text" aria-hidden="true">{{ words[shown - 1] }}</span>
  </div>
</template>
