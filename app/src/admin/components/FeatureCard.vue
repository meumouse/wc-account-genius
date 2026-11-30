<script setup lang="ts">
import { computed, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import SchemaForm from '../schema/SchemaForm.vue';
import { useModuleSettings } from '../composables/useModuleSettings';
import { featureMarks } from './featureMarks';
import { __ } from '@/shared/i18n';
import type { ModuleInfo } from '../types';

/**
 * Card of an optional module on the Features screen (the Joinotify integrations pattern): icon, name,
 * description, the on/off switch and, once enabled, a "Configure" button that opens its settings in a
 * dialog. The draft lives in the card, not in the dialog, so closing the dialog keeps it and the
 * screen's save bar still sees it; the dialog saves on its own too.
 */
const props = defineProps<{ module: ModuleInfo; busy?: boolean }>();

const emit = defineEmits<{ toggle: [enabled: boolean] }>();

const open = ref(false);
const { schema, values, errors, saving, dirty, save, discard } = useModuleSettings(() => props.module.id);

const unavailable = computed(() => props.module.status === 'unavailable');
const failed = computed(() => props.module.status === 'error');
const notice = computed(() => (unavailable.value ? props.module.unavailable_reason : failed.value ? props.module.error : '') || '');
const mark = computed(() => featureMarks[props.module.id] ?? null);
const configurable = computed(() => props.module.has_settings && !!schema.value);
const canConfigure = computed(() => configurable.value && props.module.status === 'active');

async function saveAndClose(): Promise<void> {
  if (!dirty.value || (await save())) {
    open.value = false;
  }
}

function discardAndClose(): void {
  discard();
  open.value = false;
}
</script>

<template>
  <article
    class="ag:flex ag:h-full ag:flex-col ag:rounded-lg ag:border ag:border-slate-200 ag:bg-white"
    data-ag-component="admin-feature-card"
    :data-ag-feature="module.id"
  >
    <div class="ag:flex ag:min-h-36 ag:items-center ag:justify-center ag:border-b ag:border-slate-200 ag:px-6 ag:py-8">
      <span v-if="mark" class="ag:flex ag:size-20 ag:items-center ag:justify-center ag:rounded-2xl ag:border ag:border-slate-200 ag:bg-white">
        <component :is="mark" :size="44" />
      </span>
      <span v-else class="ag:flex ag:size-20 ag:items-center ag:justify-center ag:rounded-2xl ag:bg-primary-50 ag:text-primary-700">
        <AgIcon :icon="module.icon" :size="40" />
      </span>
    </div>

    <div class="ag:flex ag:flex-1 ag:flex-col ag:px-6 ag:py-6 ag:text-center">
      <h3 class="ag:text-xl ag:font-semibold ag:leading-7 ag:text-slate-700">{{ module.label }}</h3>
      <div v-if="unavailable || failed || dirty" class="ag:mt-2 ag:flex ag:flex-wrap ag:justify-center ag:gap-2">
        <AgBadge v-if="unavailable" tone="warning">{{ __('Unavailable') }}</AgBadge>
        <AgBadge v-else-if="failed" tone="danger">{{ __('Error') }}</AgBadge>
        <AgBadge v-if="dirty" tone="info">{{ __('Unsaved changes') }}</AgBadge>
      </div>
      <p v-if="module.description" class="ag:mt-4 ag:text-sm ag:leading-6 ag:text-slate-500">{{ module.description }}</p>

      <p v-if="notice" class="ag:mt-5 ag:rounded-lg ag:border ag:border-amber-200 ag:bg-amber-50 ag:px-4 ag:py-3 ag:text-left ag:text-[13px] ag:leading-5 ag:text-amber-800">
        {{ notice }}
      </p>
      <p
        v-else-if="configurable && !module.enabled"
        class="ag:mt-5 ag:rounded-lg ag:border ag:border-slate-200 ag:bg-slate-50 ag:px-4 ag:py-3 ag:text-left ag:text-[13px] ag:leading-5 ag:text-slate-600"
      >
        {{ __('Turn the feature on to change its settings.') }}
      </p>

      <div class="ag:mt-6 ag:flex ag:flex-1 ag:flex-col ag:items-center ag:justify-end ag:gap-4">
        <AgSwitch
          :model-value="module.enabled"
          :label="module.label"
          :disabled="busy || (!module.available && !module.enabled)"
          data-ag-action="toggle-feature"
          @update:model-value="emit('toggle', $event)"
        />
        <AgButton v-if="canConfigure" variant="outline" icon="cog" data-ag-action="configure-feature" @click="open = true">{{ __('Configure') }}</AgButton>
      </div>
    </div>
  </article>

  <AgModal v-if="configurable && schema" v-model:open="open" :title="module.label" :description="module.description" size="lg">
    <SchemaForm v-model="values" :schema="schema" :errors="errors" />
    <template #footer>
      <span v-if="dirty" class="ag:mr-auto ag:self-center ag:text-xs ag:text-muted">{{ __('You have unsaved changes.') }}</span>
      <AgButton variant="ghost" :disabled="saving" @click="dirty ? discardAndClose() : (open = false)">{{ dirty ? __('Discard') : __('Close') }}</AgButton>
      <AgButton :loading="saving" data-ag-action="save-feature" @click="saveAndClose">{{ __('Save changes') }}</AgButton>
    </template>
  </AgModal>
</template>
