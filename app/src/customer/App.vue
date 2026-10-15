<script setup lang="ts">
import { computed } from 'vue';
import CanvasLayout from './layouts/CanvasLayout.vue';
import ClassicLayout from './layouts/ClassicLayout.vue';

const layout = computed(() => (window.accountGeniusCustomer?.mode === 'canvas' ? CanvasLayout : ClassicLayout));
</script>

<template>
  <component :is="layout" />
</template>
