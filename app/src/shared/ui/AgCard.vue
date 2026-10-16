<script setup lang="ts">
withDefaults(
  defineProps<{
    title?: string;
    description?: string;
    /** Remove the inner padding (tables, lists that run edge to edge). */
    flush?: boolean;
    tag?: string;
  }>(),
  { title: '', description: '', flush: false, tag: 'section' },
);
</script>

<template>
  <component
    :is="tag"
    class="ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-card-bg) ag:shadow-(--ag-card-shadow) ag:min-w-0"
    data-ag-component="card"
  >
    <header
      v-if="title || description || $slots.actions"
      :class="['ag:flex ag:flex-wrap ag:items-start ag:justify-between ag:gap-3', flush ? 'ag:p-(--ag-card-padding) ag:pb-4' : 'ag:px-(--ag-card-padding) ag:pt-(--ag-card-padding) ag:pb-4']"
    >
      <div class="ag:min-w-0">
        <h2 v-if="title" class="ag:text-lg ag:leading-tight ag:text-(--ag-card-title) ag:[font-weight:var(--ag-heading-weight)]">{{ title }}</h2>
        <p v-if="description" class="ag:mt-1 ag:text-sm ag:text-muted">{{ description }}</p>
      </div>
      <div v-if="$slots.actions" class="ag:flex ag:shrink-0 ag:items-center ag:gap-2"><slot name="actions" /></div>
    </header>
    <div :class="flush ? '' : title || description || $slots.actions ? 'ag:px-(--ag-card-padding) ag:pb-(--ag-card-padding)' : 'ag:p-(--ag-card-padding)'">
      <slot />
    </div>
    <footer v-if="$slots.footer" class="ag:flex ag:flex-wrap ag:items-center ag:justify-end ag:gap-2 ag:border-t ag:border-(--ag-card-border) ag:px-(--ag-card-padding) ag:py-4">
      <slot name="footer" />
    </footer>
  </component>
</template>
