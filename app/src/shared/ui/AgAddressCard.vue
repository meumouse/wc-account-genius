<script setup lang="ts">
import AgIcon from '@/shared/icons/AgIcon.vue';
import { __ } from '@/shared/i18n';

withDefaults(defineProps<{ title: string; lines: string[]; emptyText?: string }>(), { emptyText: '' });
</script>

<template>
  <section
    class="ag:flex ag:flex-col ag:gap-3 ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-card-bg) ag:p-(--ag-card-padding) ag:shadow-(--ag-card-shadow)"
    data-ag-component="address-card"
  >
    <header class="ag:flex ag:items-center ag:justify-between ag:gap-3">
      <h3 class="ag:flex ag:items-center ag:gap-2 ag:text-base ag:text-(--ag-card-title) ag:[font-weight:var(--ag-heading-weight)]">
        <AgIcon icon="map" :size="20" class="ag:text-primary" />
        {{ title }}
      </h3>
      <slot name="actions" />
    </header>
    <address v-if="lines.length" class="ag:text-sm ag:not-italic ag:leading-relaxed ag:text-muted">
      <span v-for="line in lines" :key="line" class="ag:block">{{ line }}</span>
    </address>
    <p v-else class="ag:text-sm ag:text-muted">{{ emptyText || __('You have not set up this address yet.', 'wc-account-genius') }}</p>
  </section>
</template>
