<script setup lang="ts">
/**
 * Label/value pairs of the MeuMouse admin design system (as in Headpress). `grid`: labels in a narrow
 * column (license details); `split`: values aligned right (status summaries). A value can be replaced
 * by the slot `value-<key>` (badges, links).
 */
export interface DescriptionItem {
  key?: string;
  label: string;
  value?: string | null;
  mono?: boolean;
}

withDefaults(defineProps<{ items: DescriptionItem[]; variant?: 'grid' | 'split' }>(), { variant: 'grid' });
</script>

<template>
  <dl
    :class="[
      'ag:grid ag:gap-x-6 ag:gap-y-3',
      variant === 'grid' ? 'ag:text-[13px] ag:@2xl:grid-cols-[minmax(0,11.25rem)_minmax(0,1fr)]' : 'ag:grid-cols-[minmax(0,1fr)_auto] ag:text-sm',
    ]"
    data-ag-component="admin-description-list"
  >
    <template v-for="item in items" :key="item.key ?? item.label">
      <dt class="ag:text-slate-500">{{ item.label }}</dt>
      <dd
        :class="[
          variant === 'grid' ? 'ag:break-all ag:text-slate-800' : 'ag:text-right ag:font-medium ag:text-slate-800',
          item.mono ? 'ag:font-mono ag:text-xs' : '',
        ]"
      >
        <slot :name="`value-${item.key ?? ''}`">{{ item.value || '—' }}</slot>
      </dd>
    </template>
  </dl>
</template>
