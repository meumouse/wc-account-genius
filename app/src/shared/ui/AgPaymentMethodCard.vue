<script setup lang="ts">
import { computed } from 'vue';
import AgBadge from './AgBadge.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { PaymentMethod } from '@/shared/commerce';
import { __, sprintf } from '@/shared/i18n';

/**
 * A saved payment method: a small card face in the brand's colors (Visa, Mastercard, Amex, Elo…), the
 * brand, the last digits, the expiry and the default badge; actions go in the `actions` slot.
 */
const props = defineProps<{ method: PaymentMethod }>();

/** Static class names only: Tailwind scans the source and can't see classes built at runtime. */
const faces: Record<string, string> = {
  visa: 'ag:bg-linear-to-br ag:from-[#1a1f71] ag:to-[#2b4bc4]',
  mastercard: 'ag:bg-linear-to-br ag:from-[#1f1f1f] ag:to-[#4a4a4a]',
  amex: 'ag:bg-linear-to-br ag:from-[#0a6fb7] ag:to-[#2ba3d9]',
  'american express': 'ag:bg-linear-to-br ag:from-[#0a6fb7] ag:to-[#2ba3d9]',
  elo: 'ag:bg-linear-to-br ag:from-[#111111] ag:to-[#3b3b3b]',
  hipercard: 'ag:bg-linear-to-br ag:from-[#a3141a] ag:to-[#d9262e]',
  discover: 'ag:bg-linear-to-br ag:from-[#e65c00] ag:to-[#f9a03c]',
};

const brand = computed(() => (props.method.brand || '').toLowerCase());
const face = computed(() => faces[brand.value] ?? 'ag:bg-linear-to-br ag:from-primary ag:to-primary-hover');
const card = computed(() => Boolean(props.method.last4));
</script>

<template>
  <article
    class="ag:flex ag:flex-wrap ag:items-center ag:gap-4 ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-card-bg) ag:p-4 ag:shadow-(--ag-card-shadow)"
    data-ag-component="payment-method-card"
  >
    <span
      :class="['ag:relative ag:flex ag:h-12 ag:w-20 ag:shrink-0 ag:flex-col ag:justify-between ag:overflow-hidden ag:rounded-md ag:p-1.5 ag:text-white ag:shadow-sm', card ? face : 'ag:bg-surface-muted ag:text-text ag:items-center ag:justify-center']"
      aria-hidden="true"
    >
      <template v-if="card">
        <span class="ag:block ag:h-2.5 ag:w-3.5 ag:rounded-[2px] ag:bg-white/70" />
        <span class="ag:flex ag:items-end ag:justify-between ag:gap-1 ag:text-[9px] ag:leading-none">
          <span class="ag:font-mono">•• {{ method.last4 }}</span>
          <span class="ag:max-w-10 ag:truncate ag:font-semibold ag:uppercase">{{ method.brand }}</span>
        </span>
      </template>
      <AgIcon v-else icon="credit-card" :size="24" />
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
