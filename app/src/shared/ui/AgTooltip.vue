<script setup lang="ts">
import { useId } from 'vue';

withDefaults(defineProps<{ text: string; placement?: 'top' | 'bottom' }>(), { placement: 'top' });

const id = `ag-tooltip-${useId()}`;
</script>

<template>
  <span class="ag:group ag:relative ag:inline-flex" :aria-describedby="id" data-ag-component="tooltip">
    <slot />
    <span
      :id="id"
      role="tooltip"
      :class="[
        'ag:pointer-events-none ag:absolute ag:left-1/2 ag:z-50 ag:-translate-x-1/2 ag:whitespace-nowrap ag:rounded-md ag:bg-secondary ag:px-2 ag:py-1 ag:text-xs ag:text-secondary-contrast',
        'ag:opacity-0 ag:transition-opacity ag:duration-(--ag-duration) ag:group-hover:opacity-100 ag:group-focus-within:opacity-100',
        placement === 'top' ? 'ag:bottom-full ag:mb-2' : 'ag:top-full ag:mt-2',
      ]"
    >
      {{ text }}
    </span>
  </span>
</template>
