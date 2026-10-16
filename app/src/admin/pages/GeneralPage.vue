<script setup lang="ts">
import { computed, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import ModuleSettingsCard from '../components/ModuleSettingsCard.vue';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import { useAppStore } from '../stores/app';
import type { ModuleInfo } from '../types';

const store = useAppStore();
const toasts = useToasts();
const busy = ref('');

const optional = computed(() => store.modules.filter((module) => !module.is_core));
const moduleSettings = computed(() => store.modules.filter((module) => !module.is_core && module.status === 'active' && module.has_settings));
const migration = computed(() => store.bootstrap?.migration ?? null);

async function toggle(module: ModuleInfo, enabled: boolean): Promise<void> {
  busy.value = module.id;

  try {
    await store.setModule(module.id, enabled);
    toasts.success(enabled ? sprintf(__('%s enabled.', 'wc-account-genius'), module.label) : sprintf(__('%s disabled.', 'wc-account-genius'), module.label));
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    busy.value = '';
  }
}
</script>

<template>
  <div class="ag:grid ag:gap-6">
    <AgNotice v-if="migration?.unmapped_icons?.length" tone="info" :title="__('Your version 2 settings were imported', 'wc-account-genius')">
      {{ __('Some tab icons had no match in the new icon library and now use a placeholder. Review them on the Navigation screen.', 'wc-account-genius') }}
    </AgNotice>

    <ModuleSettingsCard module="general" :title="__('Customer panel', 'wc-account-genius')" :description="__('Where and how the panel replaces the My Account page.', 'wc-account-genius')" />

    <AgCard v-if="optional.length" :title="__('Features', 'wc-account-genius')" :description="__('Turn optional features on or off.', 'wc-account-genius')" flush>
      <ul class="ag:divide-y ag:divide-border">
        <li v-for="module in optional" :key="module.id" class="ag:flex ag:items-center ag:gap-4 ag:px-6 ag:py-4">
          <span class="ag:flex ag:size-10 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-control ag:bg-primary/10 ag:text-primary">
            <AgIcon :icon="module.icon" :size="22" />
          </span>
          <div class="ag:min-w-0 ag:flex-1">
            <p class="ag:flex ag:items-center ag:gap-2 ag:text-sm ag:font-medium">
              {{ module.label }}
              <AgBadge v-if="module.status === 'unavailable'" tone="warning">{{ __('Unavailable', 'wc-account-genius') }}</AgBadge>
              <AgBadge v-else-if="module.status === 'error'" tone="danger">{{ __('Error', 'wc-account-genius') }}</AgBadge>
            </p>
            <p class="ag:text-xs ag:text-muted">{{ module.unavailable_reason || module.error || module.description }}</p>
          </div>
          <AgSwitch
            :model-value="module.enabled"
            :label="module.label"
            :disabled="busy === module.id || (!module.available && !module.enabled)"
            @update:model-value="toggle(module, $event)"
          />
        </li>
      </ul>
    </AgCard>

    <ModuleSettingsCard v-for="module in moduleSettings" :key="module.id" :module="module.id" :title="module.label" :description="module.description" />
  </div>
</template>
