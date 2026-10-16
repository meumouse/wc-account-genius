<script setup lang="ts">
import AgBadge from './AgBadge.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { PaymentMethod } from '@/shared/commerce';
import { __, sprintf } from '@/shared/i18n';

defineProps<{ method: PaymentMethod }>();
</script>

<template>
  <article
    class="ag:flex ag:flex-wrap ag:items-center ag:gap-4 ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-card-bg) ag:p-4 ag:shadow-(--ag-card-shadow)"
    data-ag-component="payment-method-card"
  >
    <span class="ag:flex ag:h-10 ag:w-14 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-control ag:bg-surface-muted ag:text-text">
      <AgIcon icon="credit-card" :size="24" />
    </span>
    <div class="ag:min-w-0 ag:flex-1">
      <p class="ag:flex ag:flex-wrap ag:items-center ag:gap-2 ag:font-medium ag:text-text">
        <span class="ag:capitalize">{{ method.brand || method.label }}</span>
        <span v-if="method.last4" class="ag:font-mono ag:text-sm ag:text-muted">•••• {{ method.last4 }}</span>
        <AgBadge v-if="method.is_default" tone="success">{{ __('Default', 'wc-account-genius') }}</AgBadge>
      </p>
      <p class="ag:text-xs ag:text-muted">
        {{ method.gateway }}<template v-if="method.expires"> · {{ sprintf(__('Expires %s', 'wc-account-genius'), method.expires) }}</template>
      </p>
    </div>
    <div class="ag:flex ag:items-center ag:gap-1"><slot name="actions" /></div>
  </article>
</template>
