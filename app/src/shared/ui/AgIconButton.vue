<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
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
    /** Renders a router link instead of a button. */
    to?: string;
    /** Renders a plain link instead of a button. */
    href?: string;
    /** A circle instead of the button corners. */
    round?: boolean;
  }>(),
  { variant: 'ghost', size: 'md', type: 'button', disabled: false, loading: false, to: undefined, href: undefined, round: false },
);

const classes = computed(() => iconButtonClasses(props.variant, props.size, props.round));

const iconSize = computed(() => (props.size === 'lg' ? 24 : props.size === 'sm' ? 18 : 20));
</script>

<template>
  <RouterLink v-if="to" :to="to" :class="classes" :aria-label="label" :title="label" data-ag-component="icon-button">
    <AgIcon :icon="icon" :size="iconSize" />
  </RouterLink>
  <a v-else-if="href" :href="href" :class="classes" :aria-label="label" :title="label" data-ag-component="icon-button">
    <AgIcon :icon="icon" :size="iconSize" />
  </a>
  <button
    v-else
    :type="type"
    :class="classes"
    :disabled="disabled || loading"
    :aria-label="label"
    :title="label"
    data-ag-component="icon-button"
  >
    <AgSpinner v-if="loading" :size="iconSize" />
    <AgIcon v-else :icon="icon" :size="iconSize" />
  </button>
</template>
