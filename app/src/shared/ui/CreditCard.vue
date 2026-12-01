<script setup lang="ts">
import { computed, type Component } from 'vue';
import { Amex, Discover, Mastercard, UnionPay, Visa } from '@boxicons/vue';
import { brandLabel, detectBrand, displayNumber, normalizeBrand, type CardBrand } from '@/shared/cards/brands';
import { __ } from '@/shared/i18n';

/**
 * A credit card drawn in 3D that turns between its front (chip, brand, number, holder, expiry) and
 * its back (magnetic stripe, signature panel, the `back` slot). Text is sized in container units,
 * so the card reads the same at any width, inside a dialog too (it is its own container). Display
 * only: hidden from assistive technology, since the fields or the list beside it say the same.
 * Colors come from the `credit-card` component tokens (`--ag-credit-card-*`).
 */
const props = withDefaults(
  defineProps<{
    /** Typed or revealed number; empty shows dots (and `last4`, when given). */
    number?: string;
    holder?: string;
    /** "MM/AA". */
    expiry?: string;
    /** Brand id or gateway name; detected from the number when empty. */
    brand?: string;
    /** Last digits of a saved card, shown when the number isn't known. */
    last4?: string;
    /** Only the last four digits. */
    masked?: boolean;
    /** Shows the back. */
    flipped?: boolean;
    /** Caption over the holder line (lists put the card's nickname there). */
    holderCaption?: string;
  }>(),
  { number: '', holder: '', expiry: '', brand: '', last4: '', masked: false, flipped: false, holderCaption: '' },
);

/** Brand marks of Boxicons (brands pack); the other brands show their name. */
const marks: Partial<Record<CardBrand, Component>> = { visa: Visa, mastercard: Mastercard, amex: Amex, discover: Discover, unionpay: UnionPay };

const brand = computed(() => normalizeBrand(props.brand) ?? detectBrand(props.number));
const mark = computed(() => (brand.value ? marks[brand.value] : undefined));
const digits = computed(() => displayNumber(props.number, { brand: brand.value, masked: props.masked, last4: props.last4 || undefined }));

const face =
  'ag:absolute ag:inset-0 ag:overflow-hidden ag:rounded-[4.5cqw] ag:bg-linear-to-br ag:from-(--ag-credit-card-from) ag:to-(--ag-credit-card-to) ' +
  'ag:text-(--ag-credit-card-text) ag:shadow-(--ag-credit-card-shadow) ag:backface-hidden';
const caption = 'ag:block ag:text-[2.6cqw] ag:uppercase ag:tracking-widest ag:text-(--ag-credit-card-label)';
</script>

<template>
  <div
    class="ag:@container ag:relative ag:aspect-[1.586] ag:w-full ag:select-none ag:perspective-[1200px]"
    aria-hidden="true"
    data-ag-component="credit-card"
    :data-ag-variant="brand ?? undefined"
  >
    <div
      :class="[
        'ag:relative ag:size-full ag:transition-transform ag:duration-700 ag:ease-out ag:transform-3d ag:motion-reduce:transition-none',
        flipped ? 'ag:rotate-y-180' : '',
      ]"
      :data-flipped="flipped || undefined"
    >
      <div :class="face" class="ag:p-[6cqw]" data-ag-face="front">
        <!-- A soft sheen, so the card reads as a surface and not a flat box. -->
        <span class="ag:pointer-events-none ag:absolute ag:-right-1/4 ag:-top-1/2 ag:size-full ag:rounded-full ag:bg-white/10 ag:blur-2xl" />
        <div class="ag:relative ag:flex ag:h-full ag:flex-col">
          <div class="ag:flex ag:items-start ag:justify-between ag:gap-[3cqw]">
            <span
              class="ag:relative ag:block ag:h-[9cqw] ag:w-[12cqw] ag:rounded-[1.6cqw] ag:bg-(--ag-credit-card-chip) ag:shadow-inner ag:before:absolute ag:before:inset-x-[2cqw] ag:before:top-1/2 ag:before:h-px ag:before:bg-black/25 ag:after:absolute ag:after:inset-y-[1.6cqw] ag:after:left-1/2 ag:after:w-px ag:after:bg-black/25"
            />
            <component :is="mark" v-if="mark" pack="brands" class="ag:-my-[2cqw] ag:h-[13cqw] ag:w-[13cqw] ag:shrink-0" />
            <span v-else-if="brand" class="ag:text-[4cqw] ag:font-semibold ag:italic ag:tracking-wide">{{ brandLabel(brand) }}</span>
          </div>
          <span class="ag:mt-auto ag:block ag:whitespace-nowrap ag:font-mono ag:text-[6.4cqw] ag:tracking-[0.08em] ag:tabular-nums ag:[text-shadow:0_1px_1px_rgb(0_0_0/0.25)]" data-ag-part="number">
            {{ digits }}
          </span>
          <div class="ag:mt-[4cqw] ag:flex ag:items-end ag:justify-between ag:gap-[4cqw]">
            <div class="ag:min-w-0">
              <span :class="caption">{{ holderCaption || __('Card holder') }}</span>
              <span class="ag:block ag:truncate ag:text-[4cqw] ag:font-medium ag:uppercase ag:tracking-wider" data-ag-part="holder">{{ holder.trim() || __('Name on card') }}</span>
            </div>
            <div class="ag:shrink-0 ag:text-right">
              <span :class="caption">{{ __('Expires') }}</span>
              <span class="ag:block ag:font-mono ag:text-[4cqw] ag:tabular-nums ag:tracking-wider" data-ag-part="expiry">{{ expiry || __('MM/YY') }}</span>
            </div>
          </div>
        </div>
      </div>
      <div :class="face" class="ag:flex ag:rotate-y-180 ag:flex-col ag:py-[6cqw]" data-ag-face="back">
        <span class="ag:mt-[2cqw] ag:block ag:h-[17cqw] ag:w-full ag:bg-(--ag-credit-card-stripe)" />
        <div class="ag:mt-[6cqw] ag:flex ag:items-center ag:gap-[3cqw] ag:px-[6cqw]">
          <span class="ag:h-[8cqw] ag:flex-1 ag:rounded-[1cqw] ag:bg-(--ag-credit-card-panel) ag:opacity-80 ag:[background-image:repeating-linear-gradient(135deg,transparent_0_2cqw,rgb(0_0_0/0.06)_2cqw_4cqw)]" />
          <span class="ag:block ag:min-w-[14cqw] ag:rounded-[1cqw] ag:bg-(--ag-credit-card-panel) ag:px-[3cqw] ag:py-[1.5cqw] ag:text-right ag:font-mono ag:text-[4.4cqw] ag:italic ag:text-(--ag-credit-card-panel-text)">
            {{ brand === 'amex' ? '••••' : '•••' }}
          </span>
        </div>
        <span class="ag:mt-auto ag:px-[6cqw] ag:text-[2.8cqw] ag:leading-snug ag:text-(--ag-credit-card-label)">
          <slot name="back">{{ __('Security code') }}</slot>
        </span>
      </div>
    </div>
  </div>
</template>
