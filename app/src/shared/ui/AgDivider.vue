<script setup lang="ts">
defineProps<{ label?: string }>();
</script>

<template>
  <div v-if="label" class="ag:flex ag:items-center ag:gap-3 ag:text-xs ag:text-muted" role="separator" data-ag-component="divider">
    <span class="ag:h-px ag:flex-1 ag:bg-border" />
    {{ label }}
    <span class="ag:h-px ag:flex-1 ag:bg-border" />
  </div>
  <hr v-else class="ag:h-px ag:border-0 ag:bg-border" data-ag-component="divider" />
</template>
