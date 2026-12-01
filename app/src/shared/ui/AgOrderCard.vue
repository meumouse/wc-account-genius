<script setup lang="ts">
import AgBadge from './AgBadge.vue';
import AgButton from './AgButton.vue';
import { statusIcon, type OrderSummary } from '@/shared/commerce';
import { __, _n, sprintf } from '@/shared/i18n';

/**
 * Order card. It follows its own width, not the viewport: the same card sits in a narrow dashboard
 * widget and in the full-width orders list. Narrow: number and total on the first row, the status
 * badges on their own row, date and View on the last. Wide (@md): number and badges on one line above
 * the date, total and View on the right. The head is `display: contents` while narrow so its two
 * parts land on separate grid rows.
 */
defineProps<{ order: OrderSummary; to: string }>();
</script>

<template>
  <article
    class="ag:@container ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-card-bg) ag:p-4 ag:shadow-(--ag-card-shadow)"
    data-ag-component="order-card"
  >
    <div class="ag:grid ag:grid-cols-[minmax(0,1fr)_auto] ag:items-center ag:gap-x-3 ag:gap-y-2 ag:@md:grid-cols-[minmax(0,1fr)_auto_auto] ag:@md:gap-x-4 ag:@md:gap-y-1">
      <div class="ag:contents ag:@md:col-start-1 ag:@md:row-start-1 ag:@md:flex ag:@md:flex-wrap ag:@md:items-center ag:@md:gap-2">
        <p class="ag:col-start-1 ag:row-start-1 ag:min-w-0 ag:font-semibold ag:text-text">{{ sprintf(__('Order #%s'), order.number) }}</p>
        <p class="ag:col-span-2 ag:row-start-2 ag:flex ag:min-w-0 ag:flex-wrap ag:items-center ag:gap-2">
          <AgBadge :tone="order.status.tone" :icon="statusIcon(order.status)">{{ order.status.label }}</AgBadge>
          <slot name="tags" />
        </p>
      </div>
      <p class="ag:col-start-1 ag:row-start-3 ag:text-sm ag:text-muted ag:@md:row-start-2">
        {{ order.date?.formatted }} · {{ sprintf(_n('%d item', '%d items', order.item_count), order.item_count) }}
      </p>
      <p class="ag:col-start-2 ag:row-start-1 ag:text-right ag:text-base ag:font-semibold ag:whitespace-nowrap ag:text-text ag:@md:row-span-2">{{ order.total.formatted }}</p>
      <div class="ag:col-start-2 ag:row-start-3 ag:justify-self-end ag:@md:col-start-3 ag:@md:row-span-2 ag:@md:row-start-1">
        <AgButton :to="to" variant="outline" size="sm" icon-end="chevron-right">{{ __('View') }}</AgButton>
      </div>
    </div>
  </article>
</template>
