<script setup lang="ts">
import { computed } from 'vue';
import AgBadge from './AgBadge.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import type { PaymentMethod } from '@/shared/commerce';
import { __, sprintf } from '@/shared/i18n';

/**
 * A saved payment method: a small card face in the brand's colors (Visa, Mastercard, Amex, Elo…), the
 * brand, the last digits, the expiry and the default badge; actions go in the `actions` slot. Methods
 * that aren't cards (a bank account, a PayPal agreement) show the icon of their type and its details.
 *
 * The face colors are appearance properties of the "Payment cards" component
 * (`--ag-payment-card-<brand>-from` / `-to`, PHP `Payments\Method_Types::brands()`); brands without
 * them use the primary colors.
 */
const props = defineProps<{ method: PaymentMethod }>();

const brand = computed(() => (props.method.brand || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''));
const card = computed(() => props.method.kind !== 'other' && Boolean(props.method.last4));
const face = computed(() => ({
  backgroundImage: `linear-gradient(to bottom right, var(--ag-payment-card-${brand.value}-from, var(--ag-color-primary)), var(--ag-payment-card-${brand.value}-to, var(--ag-color-primary-hover)))`,
}));
const icon = computed(() => (props.method.icon && !Array.isArray(props.method.icon) ? props.method.icon : 'credit-card'));
const title = computed(() => props.method.brand || props.method.type_label || props.method.label);
</script>

<template>
  <article
    class="ag:flex ag:flex-wrap ag:items-center ag:gap-4 ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-card-bg) ag:p-4 ag:shadow-(--ag-card-shadow)"
    data-ag-component="payment-method-card"
  >
    <span
      :class="['ag:relative ag:flex ag:h-12 ag:w-20 ag:shrink-0 ag:flex-col ag:justify-between ag:overflow-hidden ag:rounded-md ag:p-1.5 ag:text-white ag:shadow-sm', card ? '' : 'ag:bg-surface-muted ag:text-text ag:items-center ag:justify-center']"
      :style="card ? face : undefined"
      :data-ag-component="card ? 'payment-card-face' : undefined"
      aria-hidden="true"
    >
      <template v-if="card">
        <span class="ag:block ag:h-2.5 ag:w-3.5 ag:rounded-[2px] ag:bg-white/70" />
        <span class="ag:flex ag:items-end ag:justify-between ag:gap-1 ag:text-[9px] ag:leading-none">
          <span class="ag:font-mono">•• {{ method.last4 }}</span>
          <span class="ag:max-w-10 ag:truncate ag:font-semibold ag:uppercase">{{ method.brand }}</span>
        </span>
      </template>
      <AgIcon v-else :icon="icon" :size="24" />
    </span>
    <div class="ag:min-w-0 ag:flex-1">
      <p class="ag:flex ag:flex-wrap ag:items-center ag:gap-2 ag:font-medium ag:text-text">
        <span class="ag:capitalize">{{ title }}</span>
        <span v-if="card" class="ag:font-mono ag:text-sm ag:text-muted">•••• {{ method.last4 }}</span>
        <AgBadge v-if="method.is_default" tone="success">{{ __('Default') }}</AgBadge>
      </p>
      <p class="ag:text-xs ag:text-muted">
        {{ method.gateway }}<template v-if="method.expires"> · {{ sprintf(__('Expires %s'), method.expires) }}</template>
      </p>
      <p v-for="detail in method.details ?? []" :key="detail" class="ag:truncate ag:text-xs ag:text-muted">{{ detail }}</p>
    </div>
    <div class="ag:flex ag:items-center ag:gap-1"><slot name="actions" /></div>
  </article>
</template>
