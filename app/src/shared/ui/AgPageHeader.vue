<script setup lang="ts">
import AgIconButton from './AgIconButton.vue';
import { __ } from '@/shared/i18n';

withDefaults(defineProps<{ title: string; description?: string; back?: boolean }>(), { description: '', back: false });

defineEmits<{ back: [] }>();
</script>

<template>
  <header class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-3" data-ag-component="page-header">
    <div class="ag:flex ag:min-w-0 ag:items-center ag:gap-2">
      <AgIconButton v-if="back" icon="chevron-left" :label="__('Back', 'wc-account-genius')" size="sm" @click="$emit('back')" />
      <div class="ag:min-w-0">
        <h1 class="ag:truncate ag:text-2xl ag:leading-tight ag:text-(--ag-heading-color) ag:[font-weight:var(--ag-heading-weight)]">{{ title }}</h1>
        <p v-if="description" class="ag:mt-1 ag:text-sm ag:text-muted">{{ description }}</p>
      </div>
    </div>
    <div v-if="$slots.actions" class="ag:flex ag:flex-wrap ag:items-center ag:gap-2"><slot name="actions" /></div>
  </header>
</template>
