<script setup lang="ts">
import { computed } from 'vue';
import AgIconButton from './AgIconButton.vue';
import { __, sprintf } from '@/shared/i18n';

const page = defineModel<number>({ required: true });

const props = defineProps<{ totalPages: number }>();

/** Page numbers with gaps (0) around the current page: 1 … 4 5 6 … 12. */
const pages = computed(() => {
  const total = props.totalPages;
  const current = page.value;
  const set = new Set([1, total, current - 1, current, current + 1].filter((n) => n >= 1 && n <= total));
  const sorted = [...set].sort((a, b) => a - b);
  const result: number[] = [];

  sorted.forEach((n, index) => {
    if (index > 0 && n - sorted[index - 1] > 1) {
      result.push(0);
    }

    result.push(n);
  });

  return result;
});
</script>

<template>
  <nav v-if="totalPages > 1" :aria-label="__('Pagination', 'wc-account-genius')" class="ag:flex ag:items-center ag:justify-center ag:gap-1" data-ag-component="pagination">
    <AgIconButton icon="chevron-left" :label="__('Previous page', 'wc-account-genius')" size="sm" :disabled="page <= 1" @click="page--" />
    <template v-for="(n, index) in pages" :key="`${n}-${index}`">
      <span v-if="n === 0" class="ag:px-1 ag:text-muted" aria-hidden="true">…</span>
      <button
        v-else
        type="button"
        :aria-current="n === page ? 'page' : undefined"
        :aria-label="sprintf(__('Page %d', 'wc-account-genius'), n)"
        :class="[
          'ag:inline-flex ag:size-8 ag:items-center ag:justify-center ag:rounded-control ag:text-sm ag:transition-colors',
          n === page ? 'ag:bg-primary ag:text-primary-contrast' : 'ag:text-muted ag:hover:bg-surface-muted ag:hover:text-text',
        ]"
        @click="page = n"
      >
        {{ n }}
      </button>
    </template>
    <AgIconButton icon="chevron-right" :label="__('Next page', 'wc-account-genius')" size="sm" :disabled="page >= totalPages" @click="page++" />
  </nav>
</template>
