<script setup lang="ts">
import { RouterView } from 'vue-router';
import PanelNav from '../components/PanelNav.vue';
import { __ } from '@/shared/i18n';
</script>

<template>
  <div class="ag:min-h-screen ag:bg-background" data-ag-layout="canvas">
    <div class="ag:mx-auto ag:grid ag:max-w-6xl ag:gap-6 ag:px-4 ag:py-8 ag:md:grid-cols-[16rem_1fr]">
      <aside class="ag:rounded-card ag:bg-surface ag:p-4 ag:shadow-card">
        <p class="ag:mb-4 ag:px-3 ag:text-xs ag:font-semibold ag:uppercase ag:tracking-wide ag:text-muted">{{ __('My account', 'wc-account-genius') }}</p>
        <PanelNav />
      </aside>
      <main class="ag:min-w-0">
        <RouterView />
      </main>
    </div>
  </div>
</template>
