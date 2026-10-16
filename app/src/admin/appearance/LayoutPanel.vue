<script setup lang="ts">
import { computed, ref } from 'vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import MediaControl from './MediaControl.vue';
import { __ } from '@/shared/i18n';
import { optionList } from '@/shared/tokens';
import { useAppearanceStore } from '../stores/appearance';

/** Layout of the panel: color scheme, navigation, Canvas mode details. Dashboard widgets have their own screen. */
const store = useAppearanceStore();
const options = computed(() => (store.payload?.layout ?? []).filter((option) => option.type !== 'widgets'));
const errors = ref<Record<string, string>>({});

function setLength(key: string, value: string): void {
  if (!/^(0|\d*\.?\d+(px|rem|em|%|vw))$/.test(value.trim())) {
    errors.value[key] = __('Use a CSS length such as 72rem or 1200px.', 'wc-account-genius');

    return;
  }

  delete errors.value[key];
  store.setLayout(key, value.trim());
}
</script>

<template>
  <div v-if="store.values" class="ag:flex ag:flex-col ag:divide-y ag:divide-border" data-ag-panel="layout">
    <div v-for="option in options" :key="option.key" class="ag:flex ag:flex-col ag:gap-1.5 ag:py-3">
      <template v-if="option.type === 'toggle'">
        <AgSwitch :model-value="Boolean(store.values.layout[option.key])" :label="option.label" @update:model-value="store.setLayout(option.key, $event)" />
      </template>
      <template v-else>
        <span class="ag:text-sm ag:text-text">{{ option.label }}</span>
        <AgSelect v-if="option.type === 'select'" :model-value="String(store.values.layout[option.key] ?? option.default)" :options="optionList(option.options)" size="sm" :aria-label="option.label" @update:model-value="store.setLayout(option.key, $event)" />
        <div v-else-if="option.type === 'length'" class="ag:w-40">
          <AgInput :model-value="String(store.values.layout[option.key] ?? option.default)" size="sm" :aria-label="option.label" @change="setLength(option.key, ($event.target as HTMLInputElement).value)" />
        </div>
        <MediaControl v-else-if="option.type === 'media'" :model-value="Number(store.values.layout[option.key] ?? 0)" @update:model-value="store.setLayout(option.key, $event)" />
        <p v-if="errors[option.key]" class="ag:text-xs ag:text-danger" role="alert">{{ errors[option.key] }}</p>
      </template>
    </div>
  </div>
</template>
