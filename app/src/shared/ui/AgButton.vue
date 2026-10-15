<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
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
    icon?: IconRef | string;
    disabled?: boolean;
  }>(),
  { variant: 'primary', size: 'md', type: 'button', to: undefined, href: undefined, icon: undefined, disabled: false },
);

const classes = computed(() => buttonClasses(props.variant, props.size));
const iconSize = computed(() => (props.size === 'lg' ? 20 : 18));
</script>

<template>
  <RouterLink v-if="to" :to="to" :class="classes" data-ag-component="button" :data-ag-variant="variant">
    <AgIcon v-if="icon" :icon="icon" :size="iconSize" />
    <slot />
  </RouterLink>
  <a v-else-if="href" :href="href" :class="classes" data-ag-component="button" :data-ag-variant="variant">
    <AgIcon v-if="icon" :icon="icon" :size="iconSize" />
    <slot />
  </a>
  <button v-else :type="type" :disabled="disabled" :class="classes" data-ag-component="button" :data-ag-variant="variant">
    <AgIcon v-if="icon" :icon="icon" :size="iconSize" />
    <slot />
  </button>
</template>
