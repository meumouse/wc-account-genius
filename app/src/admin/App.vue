<script setup lang="ts">
import { RouterView } from 'vue-router';
import AgToastStack from '@/shared/ui/AgToastStack.vue';
import { __ } from '@/shared/i18n';

const version = window.accountGeniusAdmin?.version ?? '';
</script>

<template>
  <div class="ag:mx-auto ag:max-w-5xl ag:pr-5">
    <header class="ag:mb-6 ag:flex ag:items-center ag:justify-between ag:gap-4">
      <h2 class="ag:text-2xl ag:font-semibold">{{ __('Account Genius', 'wc-account-genius') }}</h2>
      <span class="ag:rounded-full ag:bg-surface ag:px-3 ag:py-1 ag:text-xs ag:text-muted ag:shadow-card">v{{ version }}</span>
    </header>
    <RouterView />
    <AgToastStack />
  </div>
</template>
