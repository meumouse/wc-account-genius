<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import SchemaForm from '../schema/SchemaForm.vue';
import { useModuleSettings } from '../composables/useModuleSettings';
import { highlightElement, useQueryParam } from '../composables/useQueryState';
import { featureMarks } from './featureMarks';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import { useAppStore } from '../stores/app';
import type { ModuleInfo, ModuleRequirement } from '../types';

/**
 * Card of an optional module on the Features screen (the Joinotify integrations pattern): icon, name,
 * description, the on/off switch and, once enabled, a "Configure" button that opens its settings in a
 * dialog. The draft lives in the card, not in the dialog, so closing the dialog keeps it and the
 * screen's save bar still sees it; the dialog saves on its own too. A missing plugin from
 * WordPress.org (Joinotify) can be installed and activated from the card.
 *
 * The open dialog is the `module` argument of the URL (`&tab=features&module=google_login`): a link
 * opens it, and a link to a feature that can't be configured right now scrolls to its card.
 */
const props = defineProps<{ module: ModuleInfo; busy?: boolean }>();

const emit = defineEmits<{ toggle: [enabled: boolean] }>();

const store = useAppStore();
const toasts = useToasts();
const card = ref<HTMLElement | null>(null);
const requested = useQueryParam('module');
const installing = ref('');
const { schema, values, errors, saving, dirty, save, discard } = useModuleSettings(() => props.module.id);

const unavailable = computed(() => props.module.status === 'unavailable');
const failed = computed(() => props.module.status === 'error');
const problem = computed(() => (unavailable.value ? props.module.unavailable_reason : failed.value ? props.module.error : '') || '');
const missing = computed(() => (unavailable.value ? (props.module.requirements ?? []).filter((requirement) => !requirement.active && requirement.installable) : []));
const noticeClasses = {
  info: 'ag:border-primary-100 ag:bg-primary-50 ag:text-primary-800',
  warning: 'ag:border-amber-200 ag:bg-amber-50 ag:text-amber-800',
} as const;
const mark = computed(() => featureMarks[props.module.id] ?? null);
const configurable = computed(() => props.module.has_settings && !!schema.value);
const canConfigure = computed(() => configurable.value && props.module.status === 'active');

const open = computed({
  get: () => requested.value === props.module.id && canConfigure.value,
  set: (value: boolean) => {
    requested.value = value ? props.module.id : '';
  },
});

// The schema loads after the card: decide from the module, not from it.
onMounted(() => {
  if (requested.value === props.module.id && card.value && !(props.module.has_settings && props.module.status === 'active')) {
    highlightElement(card.value);
  }
});

/** Installing needs both rights (WordPress activates right after); activating an installed one, one. */
function canInstall(requirement: ModuleRequirement): boolean {
  const environment = store.bootstrap?.environment;

  return requirement.installed ? !!environment?.can_activate_plugins : !!environment?.can_install_plugins && !!environment?.can_activate_plugins;
}

async function install(requirement: ModuleRequirement): Promise<void> {
  installing.value = requirement.key;

  try {
    const result = await store.installPlugin(requirement.key);

    toasts.success(result.installed ? sprintf(__('%s installed and activated.'), requirement.label) : sprintf(__('%s activated.'), requirement.label));
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    installing.value = '';
  }
}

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
    ref="card"
    class="ag:flex ag:h-full ag:flex-col ag:rounded-lg ag:border ag:border-slate-200 ag:bg-white ag:transition-shadow ag:duration-500 ag:data-highlighted:ring-4 ag:data-highlighted:ring-primary-200"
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

      <div v-if="module.notice || problem || (configurable && !module.enabled)" class="ag:mt-5 ag:flex ag:flex-col ag:gap-3 ag:text-left ag:text-[13px] ag:leading-5">
        <p v-if="module.notice" :class="['ag:rounded-lg ag:border ag:px-4 ag:py-3', noticeClasses[module.notice.tone] ?? noticeClasses.info]" data-ag-component="admin-feature-notice">
          {{ module.notice.message }}
        </p>

        <div v-if="problem" class="ag:rounded-lg ag:border ag:border-amber-200 ag:bg-amber-50 ag:px-4 ag:py-3 ag:text-amber-800">
          <p>{{ problem }}</p>
          <div v-for="requirement in missing" :key="requirement.key" class="ag:mt-3 ag:flex ag:flex-wrap ag:items-center ag:gap-2">
            <AgButton
              v-if="canInstall(requirement)"
              size="sm"
              :icon="requirement.installed ? 'bolt' : 'arrow-in-down-square-half'"
              :loading="installing === requirement.key"
              :disabled="installing !== '' && installing !== requirement.key"
              data-ag-action="install-plugin"
              @click="install(requirement)"
            >
              {{ requirement.installed ? sprintf(__('Activate %s'), requirement.label) : sprintf(__('Install %s'), requirement.label) }}
            </AgButton>
            <AgButton v-if="requirement.url" variant="ghost" size="sm" :href="requirement.url" target="_blank" icon-end="arrow-up-right">
              {{ __('View on WordPress.org') }}
            </AgButton>
          </div>
        </div>
        <p v-else-if="configurable && !module.enabled" class="ag:rounded-lg ag:border ag:border-slate-200 ag:bg-slate-50 ag:px-4 ag:py-3 ag:text-slate-600">
          {{ __('Turn the feature on to change its settings.') }}
        </p>
      </div>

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
