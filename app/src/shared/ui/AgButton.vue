<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgSpinner from './AgSpinner.vue';
import type { IconRef } from '@/shared/icons/types';
import { buttonClasses, type ButtonSize, type ButtonVariant } from './button';

const props = withDefaults(
  defineProps<{
    variant?: ButtonVariant;
    size?: ButtonSize;
    type?: 'button' | 'submit' | 'reset';
    /** Renders a router link instead of a button. */
    to?: string;
    /** Renders a plain link instead of a button. */
    href?: string;
    target?: string;
    icon?: IconRef | string;
    iconEnd?: IconRef | string;
    disabled?: boolean;
    loading?: boolean;
    block?: boolean;
  }>(),
  {
    variant: 'primary',
    size: 'md',
    type: 'button',
    to: undefined,
    href: undefined,
    target: undefined,
    icon: undefined,
    iconEnd: undefined,
    disabled: false,
    loading: false,
    block: false,
  },
);

const classes = computed(() => buttonClasses(props.variant, props.size, props.block));
const iconSize = computed(() => (props.size === 'lg' ? 20 : props.size === 'sm' ? 16 : 18));
const tag = computed(() => (props.to ? RouterLink : props.href ? 'a' : 'button'));
const attrs = computed(() => {
  if (props.to) {
    return { to: props.to };
  }

  if (props.href) {
    return { href: props.href, target: props.target, rel: props.target === '_blank' ? 'noopener' : undefined };
  }

  return { type: props.type, disabled: props.disabled || props.loading };
});
</script>

<template>
  <component
    :is="tag"
    v-bind="attrs"
    :class="classes"
    :aria-busy="loading || undefined"
    data-ag-component="button"
    :data-ag-variant="variant"
  >
    <AgSpinner v-if="loading" :size="iconSize" />
    <AgIcon v-else-if="icon" :icon="icon" :size="iconSize" />
    <slot />
    <AgIcon v-if="iconEnd" :icon="iconEnd" :size="iconSize" />
  </component>
</template>
