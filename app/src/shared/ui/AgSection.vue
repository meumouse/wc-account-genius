<script setup lang="ts">
withDefaults(defineProps<{ title?: string; description?: string }>(), { title: '', description: '' });
</script>

<template>
  <section class="ag:flex ag:flex-col ag:gap-4" data-ag-component="section">
    <header v-if="title || description || $slots.actions" class="ag:flex ag:flex-wrap ag:items-end ag:justify-between ag:gap-3">
      <div>
        <h3 v-if="title" class="ag:text-base ag:text-(--ag-heading-color) ag:[font-weight:var(--ag-heading-weight)]">{{ title }}</h3>
        <p v-if="description" class="ag:mt-0.5 ag:text-sm ag:text-muted">{{ description }}</p>
      </div>
      <slot name="actions" />
    </header>
    <slot />
  </section>
</template>
