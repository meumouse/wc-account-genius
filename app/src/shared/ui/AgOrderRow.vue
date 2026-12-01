<script setup lang="ts">
import AgBadge from './AgBadge.vue';
import AgButton from './AgButton.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import { statusIcon, type OrderSummary } from '@/shared/commerce';
import { __, _n, sprintf } from '@/shared/i18n';

/**
 * An order as one bordered row: number, date, status, total for N items, the pay action when the order
 * waits for payment and "View". On narrow containers the cells wrap into two lines.
 */
defineProps<{ order: OrderSummary; to: string }>();
</script>

<template>
  <article
    class="ag:@container ag:rounded-(--ag-order-row-radius) ag:border ag:border-(--ag-order-row-border) ag:bg-(--ag-order-row-bg) ag:transition-colors ag:hover:border-(--ag-order-row-hover-border)"
    data-ag-component="order-row"
  >
    <div class="ag:grid ag:grid-cols-[minmax(0,1fr)_auto] ag:items-center ag:gap-x-4 ag:gap-y-2 ag:p-4 ag:@xl:grid-cols-[6rem_8rem_minmax(0,1fr)_minmax(0,1fr)_auto] ag:@xl:px-6">
      <p class="ag:flex ag:items-center ag:gap-1 ag:font-semibold ag:text-text">
        <span aria-hidden="true" class="ag:text-muted">#</span>{{ order.number }}
        <span class="ag:sr-only">{{ sprintf(__('Order #%s'), order.number) }}</span>
      </p>
      <p class="ag:order-3 ag:flex ag:items-center ag:gap-1.5 ag:text-sm ag:text-muted ag:@xl:order-none">
        <AgIcon icon="clock" :size="16" />
        <time :datetime="order.date?.iso">{{ order.date?.formatted }}</time>
      </p>
      <div class="ag:order-2 ag:justify-self-end ag:@xl:order-none ag:@xl:justify-self-center">
        <AgBadge :tone="order.status.tone" :icon="statusIcon(order.status)">{{ order.status.label }}</AgBadge>
      </div>
      <p class="ag:order-4 ag:justify-self-end ag:text-sm ag:text-text ag:@xl:order-none ag:@xl:justify-self-center">
        <strong class="ag:font-semibold">{{ order.total.formatted }}</strong>
        <span class="ag:ml-1 ag:text-muted">{{ sprintf(_n('for %d item', 'for %d items', order.item_count), order.item_count) }}</span>
      </p>
      <div class="ag:order-5 ag:col-span-2 ag:flex ag:flex-wrap ag:justify-end ag:gap-2 ag:@xl:col-span-1">
        <AgButton v-for="action in order.actions.filter((item) => item.id === 'pay')" :key="action.id" :href="action.url" size="sm">{{ action.label }}</AgButton>
        <AgButton :to="to" size="sm" variant="outline">{{ __('View') }}</AgButton>
      </div>
    </div>
    <!-- Extra details plugins add to the row (orders.row.meta). -->
    <div v-if="$slots.meta" class="ag:flex ag:flex-wrap ag:items-center ag:gap-2 ag:border-t ag:border-(--ag-order-row-border) ag:px-4 ag:py-2 ag:text-sm ag:@xl:px-6">
      <slot name="meta" />
    </div>
  </article>
</template>
