<script setup lang="ts">
import { RouterView } from 'vue-router';
import PanelNav from '../components/PanelNav.vue';
</script>

<template>
  <div class="ag:grid ag:gap-6 ag:py-4 ag:md:grid-cols-[14rem_1fr]" data-ag-layout="classic">
    <aside>
      <PanelNav />
    </aside>
    <main class="ag:min-w-0">
      <RouterView />
    </main>
  </div>
</template>
