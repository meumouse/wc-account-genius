<script setup lang="ts">
import PanelShell from '../components/PanelShell.vue';
import { useSession } from '../stores/session';

const session = useSession();
</script>

<template>
  <div class="ag:mx-auto ag:w-full ag:py-2" :style="{ maxWidth: session.layout.container_width }" data-ag-layout="classic">
    <PanelShell />
  </div>
</template>
