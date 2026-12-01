<script setup lang="ts">
export interface TimelineItem {
  id: string | number;
  title: string;
  date?: string;
  /** Plain text; rich content goes in the item slot. */
  text?: string;
  highlight?: boolean;
}

defineProps<{ items: TimelineItem[] }>();
</script>

<template>
  <ol class="ag:relative ag:flex ag:flex-col ag:gap-5 ag:border-l ag:border-border ag:pl-5" data-ag-component="timeline">
    <li v-for="item in items" :key="item.id" class="ag:relative">
      <span :class="['ag:absolute ag:-left-[1.6rem] ag:top-1 ag:size-3 ag:rounded-full ag:ring-4 ag:ring-(--ag-card-bg)', item.highlight ? 'ag:bg-primary' : 'ag:bg-border']" />
      <p class="ag:text-sm ag:font-medium ag:text-text">{{ item.title }}</p>
      <p v-if="item.date" class="ag:text-xs ag:text-muted">{{ item.date }}</p>
      <slot name="item" :item="item">
        <p v-if="item.text" class="ag:mt-1 ag:text-sm ag:text-muted ag:whitespace-pre-line">{{ item.text }}</p>
      </slot>
    </li>
  </ol>
</template>
