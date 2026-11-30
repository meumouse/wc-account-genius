<script setup lang="ts" generic="Row extends Record<string, any>">
import { useId } from 'vue';
import AgSkeleton from './AgSkeleton.vue';

export interface TableColumn {
  key: string;
  label: string;
  align?: 'left' | 'right' | 'center';
  /** Hidden in the stacked phone layout (still in the table). */
  hideOnMobile?: boolean;
  /** Visually hidden header (action columns). */
  srOnly?: boolean;
}

withDefaults(
  defineProps<{
    columns: TableColumn[];
    rows: Row[];
    rowKey: keyof Row & string;
    loading?: boolean;
    caption?: string;
  }>(),
  { loading: false, caption: '' },
);

defineSlots<{
  [key: `cell-${string}`]: (props: { row: Row; value: unknown }) => unknown;
  empty?: () => unknown;
}>();

const align = { left: 'ag:text-left', right: 'ag:text-right', center: 'ag:text-center' } as const;
const captionId = `ag-table-${useId()}-caption`;
</script>

<template>
  <div data-ag-component="table">
    <!-- Wide screens: a real table. Its scroll box takes the keyboard focus (arrows scroll it) and, named by the caption, is a region. -->
    <div
      class="ag:hidden ag:overflow-x-auto ag:rounded-control ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-primary ag:@3xl:block"
      tabindex="0"
      :role="caption ? 'region' : undefined"
      :aria-labelledby="caption ? captionId : undefined"
    >
      <table class="ag:w-full ag:text-sm">
        <caption v-if="caption" :id="captionId" class="ag:sr-only">{{ caption }}</caption>
        <thead class="ag:bg-(--ag-table-header-bg)">
          <tr>
            <th
              v-for="column in columns"
              :key="column.key"
              scope="col"
              :class="['ag:px-4 ag:py-3 ag:text-xs ag:font-medium ag:uppercase ag:tracking-wide ag:text-(--ag-table-header-text)', align[column.align ?? 'left']]"
            >
              <span :class="column.srOnly ? 'ag:sr-only' : ''">{{ column.label }}</span>
            </th>
          </tr>
        </thead>
        <tbody>
          <template v-if="loading">
            <tr v-for="index in 3" :key="index" class="ag:border-t ag:border-(--ag-table-row-border)">
              <td v-for="column in columns" :key="column.key" class="ag:px-4 ag:py-4"><AgSkeleton /></td>
            </tr>
          </template>
          <tr
            v-for="row in rows"
            v-else
            :key="String(row[rowKey])"
            class="ag:border-t ag:border-(--ag-table-row-border) ag:transition-colors ag:hover:bg-(--ag-table-row-hover-bg)"
          >
            <td v-for="column in columns" :key="column.key" :class="['ag:px-4 ag:py-3 ag:align-middle', align[column.align ?? 'left']]">
              <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">{{ row[column.key] }}</slot>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Phones: one stacked block per row. -->
    <ul class="ag:flex ag:flex-col ag:@3xl:hidden">
      <template v-if="loading">
        <li v-for="index in 3" :key="index" class="ag:border-t ag:border-(--ag-table-row-border) ag:p-4 ag:first:border-t-0"><AgSkeleton :lines="3" /></li>
      </template>
      <li v-for="row in rows" v-else :key="String(row[rowKey])" class="ag:flex ag:flex-col ag:gap-2 ag:border-t ag:border-(--ag-table-row-border) ag:p-4 ag:first:border-t-0">
        <template v-for="column in columns" :key="column.key">
          <div v-if="!column.hideOnMobile" class="ag:flex ag:items-center ag:justify-between ag:gap-4 ag:text-sm">
            <span v-if="!column.srOnly" class="ag:text-muted">{{ column.label }}</span>
            <span :class="column.srOnly ? 'ag:w-full' : 'ag:text-right'">
              <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">{{ row[column.key] }}</slot>
            </span>
          </div>
        </template>
      </li>
    </ul>

    <div v-if="!loading && rows.length === 0"><slot name="empty" /></div>
  </div>
</template>
