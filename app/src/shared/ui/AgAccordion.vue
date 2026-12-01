<script setup lang="ts">
import { useId } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';

const open = defineModel<boolean>('open', { default: false });

defineProps<{ title: string; description?: string }>();

const id = `ag-accordion-${useId()}`;
</script>

<template>
  <div class="ag:border-b ag:border-border ag:last:border-b-0" data-ag-component="accordion">
    <h3>
      <button
        type="button"
        :aria-expanded="open"
        :aria-controls="id"
        class="ag:flex ag:w-full ag:items-center ag:justify-between ag:gap-3 ag:py-4 ag:text-left ag:focus-visible:outline-2 ag:focus-visible:outline-primary"
        @click="open = !open"
      >
        <span class="ag:flex ag:flex-col">
          <span class="ag:text-sm ag:font-medium ag:text-text">{{ title }}</span>
          <span v-if="description" class="ag:text-xs ag:text-muted">{{ description }}</span>
        </span>
        <AgIcon icon="chevron-down" :size="20" :class="['ag:text-muted ag:transition-transform ag:duration-(--ag-duration)', open ? 'ag:rotate-180' : '']" />
      </button>
    </h3>
    <div v-show="open" :id="id" class="ag:pb-4">
      <slot />
    </div>
  </div>
</template>
