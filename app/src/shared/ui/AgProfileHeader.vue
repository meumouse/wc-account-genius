<script setup lang="ts">
/**
 * Top of a profile: the avatar (slot), the name, the e-mail and a line of details, with room on the
 * right (`aside`) for a progress ring or actions. Stacks and centers on narrow containers.
 */
withDefaults(defineProps<{ name: string; email?: string; meta?: string }>(), { email: '', meta: '' });
</script>

<template>
  <section
    class="ag:@container ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-card-bg) ag:p-(--ag-card-padding) ag:shadow-(--ag-card-shadow)"
    data-ag-component="profile-header"
  >
    <div class="ag:flex ag:flex-col ag:items-center ag:gap-5 ag:text-center ag:@xl:flex-row ag:@xl:text-left">
      <div class="ag:shrink-0"><slot name="avatar" /></div>
      <div class="ag:min-w-0 ag:flex-1">
        <h2 class="ag:truncate ag:text-xl ag:text-(--ag-heading-color) ag:[font-weight:var(--ag-heading-weight)]">{{ name }}</h2>
        <p v-if="email" class="ag:truncate ag:text-sm ag:text-muted">{{ email }}</p>
        <p v-if="meta" class="ag:mt-1 ag:text-xs ag:text-muted">{{ meta }}</p>
      </div>
      <div v-if="$slots.aside" class="ag:shrink-0"><slot name="aside" /></div>
    </div>
  </section>
</template>
