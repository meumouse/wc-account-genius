<script setup lang="ts">
export interface DescriptionItem {
  label: string;
  value: string | number | null | undefined;
}

withDefaults(defineProps<{ items: DescriptionItem[]; columns?: 1 | 2 }>(), { columns: 1 });
</script>

<template>
  <dl :class="['ag:grid ag:gap-x-6 ag:gap-y-3 ag:text-sm', columns === 2 ? 'ag:@2xl:grid-cols-2' : '']" data-ag-component="description-list">
    <div v-for="item in items" :key="item.label" class="ag:flex ag:flex-col ag:gap-0.5">
      <dt class="ag:text-xs ag:text-muted">{{ item.label }}</dt>
      <dd class="ag:text-text ag:break-words">{{ item.value ?? '—' }}</dd>
    </div>
  </dl>
</template>
