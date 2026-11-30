<script setup lang="ts">
import { computed } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { IconRef } from '@/shared/icons/types';
import { __, sprintf } from '@/shared/i18n';

/** Stars of a rating, read only (0 to 5). Colors from the `rating` component tokens. */
const props = withDefaults(defineProps<{ value: number; size?: number }>(), { size: 16 });

const star: IconRef = { source: 'boxicons', name: 'star', pack: 'filled' };
const rounded = computed(() => Math.max(0, Math.min(5, Math.round(props.value))));
const label = computed(() => sprintf(__('Rated %d out of 5'), rounded.value));
</script>

<template>
  <span role="img" :aria-label="label" class="ag:inline-flex ag:items-center ag:gap-0.5" data-ag-component="rating">
    <AgIcon
      v-for="index in 5"
      :key="index"
      :icon="star"
      :size="size"
      :class="index <= rounded ? 'ag:text-(--ag-rating-color)' : 'ag:text-(--ag-rating-empty)'"
    />
  </span>
</template>
