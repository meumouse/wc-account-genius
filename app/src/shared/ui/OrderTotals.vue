<script setup lang="ts">
import type { Order } from '@/shared/commerce';

defineProps<{ totals: Order['totals'] }>();
</script>

<template>
  <dl class="ag:flex ag:flex-col ag:gap-2 ag:text-sm" data-ag-component="order-totals">
    <div
      v-for="(total, index) in totals"
      :key="total.key"
      :class="['ag:flex ag:items-baseline ag:justify-between ag:gap-4', index === totals.length - 1 ? 'ag:border-t ag:border-border ag:pt-3 ag:text-base ag:font-semibold ag:text-text' : 'ag:text-muted']"
    >
      <dt>{{ total.label.replace(/:$/, '') }}</dt>
      <dd class="ag:text-right">{{ total.value }}</dd>
    </div>
  </dl>
</template>
