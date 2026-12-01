<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import Icon from '@/shared/icons/Icon.vue';
import Spinner from './Spinner.vue';
import Tooltip, { type TooltipPlacement } from './Tooltip.vue';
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
    /** Side of the label tooltip; `false` hides it (the label stays for assistive technology). */
    tooltip?: TooltipPlacement | false;
  }>(),
  { variant: 'ghost', size: 'md', type: 'button', disabled: false, loading: false, to: undefined, href: undefined, round: false, tooltip: 'top' },
);

const classes = computed(() => iconButtonClasses(props.variant, props.size, props.round));

const iconSize = computed(() => (props.size === 'lg' ? 24 : props.size === 'sm' ? 18 : 20));
</script>

<template>
  <!-- The tooltip repeats the accessible name, so it isn't wired as a description. -->
  <Tooltip :text="label" :placement="tooltip || 'top'" :disabled="tooltip === false" :describe="false">
    <RouterLink v-if="to" :to="to" :class="classes" :aria-label="label" data-ag-component="icon-button">
      <Icon :icon="icon" :size="iconSize" />
    </RouterLink>
    <a v-else-if="href" :href="href" :class="classes" :aria-label="label" data-ag-component="icon-button">
      <Icon :icon="icon" :size="iconSize" />
    </a>
    <button
      v-else
      :type="type"
      :class="classes"
      :disabled="disabled || loading"
      :aria-label="label"
      data-ag-component="icon-button"
    >
      <Spinner v-if="loading" :size="iconSize" />
      <Icon v-else :icon="icon" :size="iconSize" />
    </button>
  </Tooltip>
</template>
