<script setup lang="ts">
import AgNotice from './AgNotice.vue';
import { useToasts } from '@/shared/composables/useToasts';

const { toasts, dismiss } = useToasts();
</script>

<template>
  <!-- Fixed, but rendered inside the mount point so tokens and the reset still apply. -->
  <div class="ag:pointer-events-none ag:fixed ag:bottom-4 ag:right-4 ag:z-[100000] ag:flex ag:w-[min(24rem,calc(100vw-2rem))] ag:flex-col ag:gap-2" aria-live="polite" data-ag-component="toast-stack">
    <div v-for="toast in toasts" :key="toast.id" class="ag:pointer-events-auto ag:animate-ag-slide-up ag:shadow-lg ag:rounded-(--ag-notice-radius) ag:bg-surface">
      <AgNotice :tone="toast.tone" :title="toast.title" dismissible @dismiss="dismiss(toast.id)">{{ toast.message }}</AgNotice>
    </div>
  </div>
</template>
