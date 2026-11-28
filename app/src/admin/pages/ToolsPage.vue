<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import FieldRow from '../ui/FieldRow.vue';
import FileButton from '../ui/FileButton.vue';
import SectionCard from '../ui/SectionCard.vue';
import { adminApi } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useAppStore } from '../stores/app';
import type { ImportReport, StatusRow } from '../types';

type Scope = 'all' | 'settings' | 'modules' | 'tabs' | 'appearance';

const store = useAppStore();
const toasts = useToasts();
const status = ref<StatusRow[] | null>(null);
const report = ref<ImportReport | null>(null);
const scope = ref<Scope>('all');
const confirming = ref(false);
const busy = ref('');

/** The General module's `tools` section setting, saved as soon as it changes (no save bar here). */
const deleteDataField = computed(() => store.bootstrap?.schema.general?.fields.find((field) => field.key === 'delete_data_on_uninstall') ?? null);
const deleteData = computed(() => store.values('general').delete_data_on_uninstall === true);

onMounted(async () => {
  try {
    status.value = await adminApi.status();
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  }
});

async function exportSettings(): Promise<void> {
  busy.value = 'export';

  try {
    const data = await adminApi.exportSettings();
    const url = URL.createObjectURL(new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' }));
    const link = document.createElement('a');

    link.href = url;
    link.download = `account-genius-${new Date().toISOString().slice(0, 10)}.json`;
    link.click();
    URL.revokeObjectURL(url);
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    busy.value = '';
  }
}

async function importSettings(file: File): Promise<void> {
  busy.value = 'import';
  report.value = null;

  try {
    report.value = await adminApi.importSettings(JSON.parse(await file.text()));
    await store.load();
    toasts.success(__('Import finished.'));
  } catch (error) {
    toasts.error(error instanceof SyntaxError ? __('The file is not valid JSON.') : error instanceof Error ? error.message : String(error));
  } finally {
    busy.value = '';
  }
}

async function reset(): Promise<void> {
  busy.value = 'reset';

  try {
    await adminApi.reset(scope.value);
    confirming.value = false;
    await store.load();
    toasts.success(__('Reset done.'));
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    busy.value = '';
  }
}

async function setDeleteData(enabled: boolean): Promise<void> {
  busy.value = 'uninstall';

  try {
    await store.saveSettings('general', { ...store.values('general'), delete_data_on_uninstall: enabled });
    toasts.success(enabled ? __('The data will be deleted with the plugin.') : __('The data will be kept when the plugin is deleted.'));
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    busy.value = '';
  }
}

async function copyStatus(): Promise<void> {
  try {
    await navigator.clipboard.writeText((status.value ?? []).map((row) => `${row.label}: ${row.value}`).join('\n'));
    toasts.success(__('Copied to the clipboard.'));
  } catch {
    // No clipboard access (insecure origin, denied permission): the rows stay on screen to copy by hand.
    toasts.error(__('The browser did not allow copying. Select the rows and copy them by hand.'));
  }
}
</script>

<template>
  <!-- Same pattern as the Headpress Tools screen: settings rows, a danger zone, then the system status. -->
  <div>
    <div class="ag:divide-y ag:divide-slate-100">
      <FieldRow
        :label="__('Export settings')"
        :description="__('Download the settings, features, navigation and appearance as JSON, to move them to another site.')"
      >
        <div>
          <AgButton variant="outline" icon="arrow-in-down-square-half" :loading="busy === 'export'" @click="exportSettings">{{ __('Export settings') }}</AgButton>
        </div>
      </FieldRow>

      <FieldRow
        :label="__('Import settings')"
        :description="__('Load a file exported from another site. The parts it contains replace the current ones.')"
      >
        <div>
          <FileButton accept="application/json,.json" icon="arrow-out-up-square-half" :loading="busy === 'import'" @select="importSettings">{{ __('Choose a file') }}</FileButton>
        </div>
        <AgNotice v-if="report" :tone="Object.keys(report.errors).length ? 'warning' : 'success'">
          {{ __('Imported:') }} {{ report.imported.join(', ') || '—' }}
          <span v-if="Object.keys(report.errors).length"><br />{{ __('Skipped (invalid):') }} {{ Object.keys(report.errors).join(', ') }}</span>
        </AgNotice>
      </FieldRow>
    </div>

    <!-- Danger zone: actions that remove data. -->
    <div class="ag:mt-8 ag:divide-y ag:divide-red-100 ag:rounded-lg ag:border ag:border-red-200 ag:bg-red-50/40 ag:p-6">
      <FieldRow
        :label="__('Reset settings')"
        :description="__('Go back to the default configuration of the part you choose. This cannot be undone.')"
       
      >
        <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-3">
          <div class="ag:min-w-48 ag:flex-1">
            <AgSelect
              v-model="scope"
              :aria-label="__('What to reset')"
              :options="[
                { value: 'all', label: __('Everything') },
                { value: 'settings', label: __('Settings') },
                { value: 'modules', label: __('Features') },
                { value: 'tabs', label: __('Navigation') },
                { value: 'appearance', label: __('Appearance') },
              ]"
            />
          </div>
          <AgButton variant="danger" :loading="busy === 'reset'" @click="confirming = true">{{ __('Reset') }}</AgButton>
        </div>
      </FieldRow>

      <FieldRow v-if="deleteDataField" :label="deleteDataField.label" :description="deleteDataField.description">
        <AgSwitch :model-value="deleteData" :label="deleteDataField.label" :disabled="busy === 'uninstall'" @update:model-value="setDeleteData" />
      </FieldRow>
    </div>

    <div class="ag:mt-6 ag:border-t ag:border-slate-100 ag:pt-8">
      <SectionCard :title="__('System status')" :description="__('The environment Account Genius runs in.')" flush>
        <template #actions>
          <AgButton variant="ghost" size="sm" icon="copy" :disabled="!status" @click="copyStatus">{{ __('Copy') }}</AgButton>
        </template>
        <div v-if="!status" class="ag:grid ag:gap-2 ag:px-5 ag:pb-5"><AgSkeleton v-for="n in 6" :key="n" /></div>
        <dl v-else class="ag:divide-y ag:divide-slate-100 ag:border-t ag:border-slate-200">
          <div v-for="row in status" :key="row.label" class="ag:flex ag:items-center ag:justify-between ag:gap-4 ag:px-5 ag:py-3 ag:text-sm">
            <dt class="ag:text-slate-500">{{ row.label }}</dt>
            <dd class="ag:flex ag:items-center ag:gap-2 ag:text-right ag:font-medium ag:text-slate-800">
              {{ row.value }}
              <AgBadge v-if="row.status !== 'ok'" :tone="row.status === 'error' ? 'danger' : 'warning'">{{ row.status === 'error' ? __('Problem') : __('Check') }}</AgBadge>
            </dd>
          </div>
        </dl>
      </SectionCard>
    </div>

    <AgConfirmDialog
      v-model:open="confirming"
      :title="__('Reset the configuration?')"
      :message="__('This cannot be undone. Export your settings first if you may need them.')"
      danger
      :loading="busy === 'reset'"
      :confirm-label="__('Reset')"
      @confirm="reset"
    />
  </div>
</template>
