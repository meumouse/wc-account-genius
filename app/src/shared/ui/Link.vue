<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink } from 'vue-router';

const props = defineProps<{
  /** Router path (inside the app). */
  to?: string;
  /** Plain URL (outside the app, or a full page load). */
  href?: string;
  target?: string;
  muted?: boolean;
}>();

const tag = computed(() => (props.to ? RouterLink : 'a'));
const attrs = computed(() =>
  props.to ? { to: props.to } : { href: props.href, target: props.target, rel: props.target === '_blank' ? 'noopener' : undefined },
);
</script>

<template>
  <component
    :is="tag"
    v-bind="attrs"
    :class="[
      'ag:inline-flex ag:items-center ag:gap-1 ag:underline-offset-2 ag:transition-colors ag:duration-(--ag-duration) ag:hover:underline',
      'ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-primary ag:rounded-sm',
      muted ? 'ag:text-muted ag:hover:text-text' : 'ag:text-(--ag-link-color) ag:hover:text-(--ag-link-hover-color)',
    ]"
    data-ag-component="link"
  >
    <slot />
  </component>
</template>
