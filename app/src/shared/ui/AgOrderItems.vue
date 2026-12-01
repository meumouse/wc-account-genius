<script setup lang="ts" generic="T extends OrderItem">
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { OrderItem } from '@/shared/commerce';
import { __ } from '@/shared/i18n';

/** Lines of an order or a subscription. The `actions` slot (per item) adds buttons under each line. */
defineProps<{ items: T[] }>();

defineSlots<{ actions?: (props: { item: T }) => unknown }>();
</script>

<template>
  <ul class="ag:divide-y ag:divide-border" data-ag-component="order-items">
    <li v-for="item in items" :key="item.id" class="ag:flex ag:items-start ag:gap-4 ag:py-4 ag:first:pt-0 ag:last:pb-0">
      <span class="ag:flex ag:size-16 ag:shrink-0 ag:items-center ag:justify-center ag:overflow-hidden ag:rounded-control ag:bg-surface-muted ag:text-muted">
        <img v-if="item.image" :src="item.image" :alt="item.name" class="ag:size-full ag:object-cover" loading="lazy" />
        <AgIcon v-else icon="package" :size="24" />
      </span>
      <div class="ag:min-w-0 ag:flex-1">
        <a v-if="item.permalink" :href="item.permalink" class="ag:font-medium ag:text-text ag:hover:text-(--ag-link-hover-color)">{{ item.name }}</a>
        <p v-else class="ag:font-medium ag:text-text">{{ item.name }}</p>
        <dl v-if="item.meta.length" class="ag:mt-1 ag:flex ag:flex-col ag:gap-0.5 ag:text-xs ag:text-muted">
          <div v-for="meta in item.meta" :key="meta.label" class="ag:flex ag:gap-1">
            <dt>{{ meta.label }}:</dt>
            <dd>{{ meta.value }}</dd>
          </div>
        </dl>
        <p class="ag:mt-1 ag:text-xs ag:text-muted">{{ __('Quantity') }}: {{ item.quantity }}</p>
        <div v-if="$slots.actions" class="ag:mt-2 ag:flex ag:flex-wrap ag:gap-2 ag:empty:hidden">
          <slot name="actions" :item="item" />
        </div>
      </div>
      <p class="ag:text-sm ag:font-medium ag:text-text">{{ item.total.formatted }}</p>
    </li>
  </ul>
</template>
