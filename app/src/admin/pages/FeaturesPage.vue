<script setup lang="ts">
import { computed, ref } from 'vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import FeatureCard from '../components/FeatureCard.vue';
import SectionCard from '../ui/SectionCard.vue';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import { useAppStore } from '../stores/app';
import type { ModuleInfo } from '../types';

/**
 * Optional modules (core ones and add-on modules alike) as a grid of cards, each with its switch and
 * its settings dialog, like the Joinotify integrations.
 */
const store = useAppStore();
const toasts = useToasts();
const busy = ref('');

const optional = computed(() => store.modules.filter((module) => !module.is_core));

async function toggle(module: ModuleInfo, enabled: boolean): Promise<void> {
  busy.value = module.id;

  try {
    await store.setModule(module.id, enabled);
    toasts.success(enabled ? sprintf(__('%s enabled.'), module.label) : sprintf(__('%s disabled.'), module.label));
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    busy.value = '';
  }
}
</script>

<template>
  <SectionCard plain :title="__('Features')" :description="__('Turn optional features on or off and configure each one.')">
    <ul v-if="optional.length" class="ag:grid ag:gap-6 ag:@2xl:grid-cols-2 ag:@5xl:grid-cols-3 ag:@7xl:grid-cols-4">
      <li v-for="module in optional" :key="module.id" class="ag:min-w-0">
        <FeatureCard :module="module" :busy="busy === module.id" @toggle="toggle(module, $event)" />
      </li>
    </ul>
    <AgEmptyState v-else icon="extension" :title="__('No optional features')" />
  </SectionCard>
</template>
