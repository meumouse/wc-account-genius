<script setup lang="ts">
import { computed } from 'vue';
import CanvasLayout from './layouts/CanvasLayout.vue';
import ClassicLayout from './layouts/ClassicLayout.vue';
import GuestLayout from './layouts/GuestLayout.vue';
import AgToastStack from '@/shared/ui/AgToastStack.vue';
import { useSession } from './stores/session';

const session = useSession();

const layout = computed(() => (!session.user ? GuestLayout : session.mode === 'canvas' ? CanvasLayout : ClassicLayout));
</script>

<template>
  <!-- The panel adapts to the width it gets (a narrow theme column or the whole screen) through
       container queries; overlays render in the portal, outside the container, which would otherwise
       become their containing block. -->
  <div class="ag:@container">
    <component :is="layout" />
  </div>
  <div data-ag-portal />
  <AgToastStack />
</template>
