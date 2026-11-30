<script setup lang="ts">
import AgBadge from './AgBadge.vue';
import AgButton from './AgButton.vue';
import { statusIcon, type OrderSummary } from '@/shared/commerce';
import { __, _n, sprintf } from '@/shared/i18n';

defineProps<{ order: OrderSummary; to: string }>();
</script>

<template>
  <article
    class="ag:flex ag:flex-wrap ag:items-center ag:gap-4 ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-card-bg) ag:p-4 ag:shadow-(--ag-card-shadow)"
    data-ag-component="order-card"
  >
    <div class="ag:min-w-0 ag:flex-1">
      <p class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
        <span class="ag:font-semibold ag:text-text">{{ sprintf(__('Order #%s'), order.number) }}</span>
        <AgBadge :tone="order.status.tone" :icon="statusIcon(order.status)">{{ order.status.label }}</AgBadge>
        <slot name="tags" />
      </p>
      <p class="ag:mt-1 ag:text-sm ag:text-muted">
        {{ order.date?.formatted }} · {{ sprintf(_n('%d item', '%d items', order.item_count), order.item_count) }}
      </p>
    </div>
    <p class="ag:text-base ag:font-semibold ag:text-text">{{ order.total.formatted }}</p>
    <AgButton :to="to" variant="outline" size="sm" icon-end="chevron-right">{{ __('View') }}</AgButton>
  </article>
</template>
