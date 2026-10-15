<script setup lang="ts">
defineProps<{
  title?: string;
}>();
</script>

<template>
  <section class="ag:rounded-card ag:border ag:border-border ag:bg-surface ag:p-6 ag:shadow-card" data-ag-component="card">
    <header v-if="title || $slots.actions" class="ag:mb-4 ag:flex ag:items-center ag:justify-between ag:gap-4">
      <h2 v-if="title" class="ag:text-lg ag:font-semibold">{{ title }}</h2>
      <slot name="actions" />
    </header>
    <slot />
  </section>
</template>
