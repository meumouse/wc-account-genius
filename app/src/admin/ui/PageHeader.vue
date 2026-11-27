<script setup lang="ts">
import { __ } from '@/shared/i18n';
import BrandMark from './BrandMark.vue';

/**
 * Admin page header of the MeuMouse admin design system: product eyebrow, logo, title and an
 * optional description. Slots: `description` (rich copy, overrides the prop), `meta` (next to the
 * eyebrow, e.g. the version) and `actions` (right-aligned).
 */
withDefaults(
  defineProps<{
    title: string;
    description?: string;
    eyebrow?: string;
  }>(),
  { description: '', eyebrow: undefined },
);
</script>

<template>
  <header class="ag:flex ag:flex-col ag:gap-4 ag:@3xl:flex-row ag:@3xl:items-end ag:@3xl:justify-between" data-ag-component="admin-page-header">
    <div class="ag:flex ag:flex-col ag:gap-2">
      <p class="ag:flex ag:flex-wrap ag:items-center ag:gap-2 ag:text-xs ag:font-semibold ag:uppercase ag:tracking-[0.22em] ag:text-shell-500">
        <span>{{ eyebrow ?? __('Account Genius', 'wc-account-genius') }}</span>
        <slot name="meta" />
      </p>
      <div class="ag:flex ag:items-center ag:gap-3">
        <BrandMark size="md" label="" />
        <h1 class="ag:text-3xl ag:font-semibold ag:tracking-tight ag:text-ink">{{ title }}</h1>
      </div>
      <p v-if="$slots.description || description" class="ag:max-w-3xl ag:text-sm ag:leading-6 ag:text-shell-500">
        <slot name="description">{{ description }}</slot>
      </p>
    </div>

    <div v-if="$slots.actions" class="ag:flex ag:shrink-0 ag:flex-wrap ag:items-center ag:gap-2">
      <slot name="actions" />
    </div>
  </header>
</template>
