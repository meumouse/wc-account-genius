<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/shared/i18n';

/**
 * Account Genius logo, inline (no request, no plugin URL to resolve). Source: brand/logo-account-genius.svg.
 * `color` is the full-color mark; `white` swaps the dark sparkle for white (dark backgrounds); `mono`
 * paints everything with currentColor.
 */
const props = withDefaults(
  defineProps<{
    size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl' | number;
    variant?: 'color' | 'white' | 'mono';
    /** Accessible name; an empty string makes the mark decorative. */
    label?: string;
  }>(),
  { size: 'md', variant: 'color', label: undefined },
);

const sizes = { xs: 24, sm: 32, md: 40, lg: 48, xl: 56 } as const;

const pixels = computed(() => (typeof props.size === 'number' ? props.size : sizes[props.size]));
const name = computed(() => props.label ?? __('Account Genius', 'wc-account-genius'));
const fills = computed(() => {
  if (props.variant === 'mono') {
    return { blue: 'currentColor', magenta: 'currentColor', navy: 'currentColor', sparkle: 'currentColor' };
  }

  return { blue: '#008aff', magenta: '#f12bf2', navy: '#021b8d', sparkle: props.variant === 'white' ? '#ffffff' : '#1c2a39' };
});
</script>

<template>
  <svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 826.56 823.37"
    :width="pixels"
    :height="pixels"
    class="ag:block ag:shrink-0"
    :role="name ? 'img' : undefined"
    :aria-label="name || undefined"
    :aria-hidden="name ? undefined : true"
    data-ag-component="brand-mark"
  >
    <path :fill="fills.blue" fill-rule="evenodd" d="M411.5.5C184.27.5.07,184.71.07,411.94s184.21,411.44,411.44,411.44V.5Z" />
    <path
      :fill="fills.magenta"
      fill-rule="evenodd"
      d="M826.56,823.37h-415.06C184.21,822.38.07,639.75.07,411.94h-.07s411.51-.01,411.51-.01h0s.69,0,.69,0h20.81c102.63,2.63,200.74,44.29,274.04,116.95,74.86,74.2,117.6,174.57,119.51,279.56v14.95Z"
    />
    <path
      :fill="fills.navy"
      :opacity="variant === 'mono' ? 0.35 : 0.51"
      fill-rule="evenodd"
      d="M411.51,411.92H.07c0,88.64,27.87,170.43,75.31,237.35.36.5.72,1.01,1.07,1.51,74.6,104.23,196.85,171.99,335.05,172.59v-411.45Z"
    />
    <path :fill="fills.sparkle" d="M676.76,0s13.11,140.48,147.92,147.92c0,0-121.98,10.69-148.8,148.8,0,0-11.6-126.33-148.91-148.91,0,0,124.78-2.78,149.79-147.81Z" />
  </svg>
</template>
