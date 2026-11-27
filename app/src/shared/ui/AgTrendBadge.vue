<script setup lang="ts">
import { computed } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import { __, sprintf } from '@/shared/i18n';

/**
 * Change in percent with an arrow: green when up, red when down (`inverse` swaps them, for values
 * where less is better). Null shows nothing.
 */
const props = withDefaults(defineProps<{ value: number | null; inverse?: boolean }>(), { inverse: false });

const up = computed(() => (props.value ?? 0) >= 0);
const good = computed(() => (props.inverse ? !up.value : up.value));
const text = computed(() => {
  const value = Math.abs(props.value ?? 0);

  return `${up.value ? '+' : '−'}${value.toLocaleString(document.documentElement.lang || undefined, { maximumFractionDigits: 1 })}%`;
});
</script>

<template>
  <span
    v-if="value !== null"
    :class="[
      'ag:inline-flex ag:items-center ag:gap-0.5 ag:rounded-(--ag-radius-badge) ag:px-2 ag:py-0.5 ag:text-xs ag:font-medium ag:tabular-nums',
      good ? 'ag:bg-(--ag-trend-up-bg) ag:text-(--ag-trend-up-text)' : 'ag:bg-(--ag-trend-down-bg) ag:text-(--ag-trend-down-text)',
    ]"
    :aria-label="sprintf(up ? __('Up %s', 'wc-account-genius') : __('Down %s', 'wc-account-genius'), text.slice(1))"
    data-ag-component="trend-badge"
  >
    <AgIcon :icon="up ? 'arrow-up' : 'arrow-down'" :size="14" />
    <span aria-hidden="true">{{ text.slice(1) }}</span>
  </span>
</template>
