<script setup lang="ts">
import LicenseStatusCard from './license/LicenseStatusCard.vue';
import LicenseVersionsCard from './license/LicenseVersionsCard.vue';
import { useAppStore } from '../stores/app';

/**
 * License screen (same pattern as Headpress): status and activation, then the versions this site may
 * install and the update check.
 */
const store = useAppStore();
</script>

<template>
  <div v-if="store.license" class="ag:flex ag:flex-col ag:gap-6">
    <LicenseStatusCard :license="store.license" />
    <LicenseVersionsCard :license="store.license" />
  </div>
</template>
