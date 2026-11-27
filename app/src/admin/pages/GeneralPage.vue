<script setup lang="ts">
import { computed, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import ModuleSettingsCard from '../components/ModuleSettingsCard.vue';
import SectionCard from '../ui/SectionCard.vue';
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
  <div class="ag:flex ag:flex-col ag:gap-12">
    <AgNotice v-if="migration?.unmapped_icons?.length" tone="info" :title="__('Your version 2 settings were imported', 'wc-account-genius')">
      {{ __('Some tab icons had no match in the new icon library and now use a placeholder. Review them on the Navigation screen.', 'wc-account-genius') }}
    </AgNotice>

    <ModuleSettingsCard module="general" :title="__('Customer panel', 'wc-account-genius')" :description="__('Where and how the panel replaces the My Account page.', 'wc-account-genius')" />

    <SectionCard v-if="optional.length" plain :title="__('Features', 'wc-account-genius')" :description="__('Turn optional features on or off.', 'wc-account-genius')">
      <ul class="ag:grid ag:gap-3 ag:@3xl:grid-cols-2">
        <li v-for="module in optional" :key="module.id" class="ag:flex ag:items-center ag:gap-4 ag:rounded-lg ag:border ag:border-slate-200 ag:bg-white ag:p-4 ag:transition-shadow ag:hover:shadow-soft">
          <span class="ag:flex ag:size-11 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-lg ag:bg-primary-50 ag:text-primary-700">
            <AgIcon :icon="module.icon" :size="22" />
          </span>
          <div class="ag:min-w-0 ag:flex-1">
            <p class="ag:flex ag:flex-wrap ag:items-center ag:gap-2 ag:text-[15px] ag:font-semibold ag:text-slate-800">
              {{ module.label }}
              <AgBadge v-if="module.status === 'unavailable'" tone="warning">{{ __('Unavailable', 'wc-account-genius') }}</AgBadge>
              <AgBadge v-else-if="module.status === 'error'" tone="danger">{{ __('Error', 'wc-account-genius') }}</AgBadge>
            </p>
            <p class="ag:mt-0.5 ag:text-[13px] ag:leading-5 ag:text-slate-500">{{ module.unavailable_reason || module.error || module.description }}</p>
          </div>
          <AgSwitch
            :model-value="module.enabled"
            :label="module.label"
            :disabled="busy === module.id || (!module.available && !module.enabled)"
            @update:model-value="toggle(module, $event)"
          />
        </li>
      </ul>
    </SectionCard>

    <ModuleSettingsCard v-for="module in moduleSettings" :key="module.id" :module="module.id" :title="module.label" :description="module.description" />
  </div>
</template>
