<script setup lang="ts">
import { computed } from 'vue';
import { fallbackIcon, resolveIcon, toIconRef } from './registry';
import type { IconRef } from './types';

const props = withDefaults(
  defineProps<{
    /** Boxicons name ("cart") or a full reference (Boxicons pack, or an uploaded icon). */
    icon: IconRef | string;
    size?: number | string;
    /** Accessible label; without it the icon is decorative. */
    label?: string;
  }>(),
  { size: 20, label: undefined },
);

const resolved = computed(() => resolveIcon(toIconRef(props.icon)));
const a11y = computed(() => (props.label ? { role: 'img', 'aria-label': props.label } : { 'aria-hidden': true as const }));
</script>

<template>
  <!-- Raw SVG data comes from the bundled Boxicons catalog or from uploads sanitized by the server. -->
  <svg
    v-if="resolved && 'svg' in resolved"
    xmlns="http://www.w3.org/2000/svg"
    :viewBox="resolved.svg[0]"
    :width="size"
    :height="size"
    fill="currentColor"
    class="ag:shrink-0"
    data-ag-component="icon"
    v-bind="a11y"
    v-html="resolved.svg[1]"
  />
  <img
    v-else-if="resolved && 'url' in resolved"
    :src="resolved.url"
    :width="size"
    :height="size"
    :alt="label ?? ''"
    class="ag:shrink-0 ag:object-contain"
    data-ag-component="icon"
  />
  <component
    :is="resolved && 'component' in resolved ? resolved.component : fallbackIcon"
    v-else
    :pack="resolved && 'pack' in resolved ? resolved.pack : 'basic'"
    :width="size"
    :height="size"
    class="ag:shrink-0"
    data-ag-component="icon"
    v-bind="a11y"
  />
</template>
