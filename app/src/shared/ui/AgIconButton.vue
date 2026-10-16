<script setup lang="ts">
import { computed } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgSpinner from './AgSpinner.vue';
import type { IconRef } from '@/shared/icons/types';
import { iconButtonClasses, type ButtonSize, type ButtonVariant } from './button';

const props = withDefaults(
  defineProps<{
    icon: IconRef | string;
    /** Accessible name: icon buttons have no visible text. */
    label: string;
    variant?: ButtonVariant;
    size?: ButtonSize;
    type?: 'button' | 'submit';
    disabled?: boolean;
    loading?: boolean;
  }>(),
  { variant: 'ghost', size: 'md', type: 'button', disabled: false, loading: false },
);

const iconSize = computed(() => (props.size === 'lg' ? 24 : props.size === 'sm' ? 18 : 20));
</script>

<template>
  <button
    :type="type"
    :class="iconButtonClasses(variant, size)"
    :disabled="disabled || loading"
    :aria-label="label"
    :title="label"
    data-ag-component="icon-button"
  >
    <AgSpinner v-if="loading" :size="iconSize" />
    <AgIcon v-else :icon="icon" :size="iconSize" />
  </button>
</template>
