<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import SectionCard from '../ui/SectionCard.vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgFileUpload from '@/shared/ui/AgFileUpload.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import FieldRow from '../ui/FieldRow.vue';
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
    toasts.success(__('Import finished.', 'wc-account-genius'));
  } catch (error) {
    toasts.error(error instanceof SyntaxError ? __('The file is not valid JSON.', 'wc-account-genius') : error instanceof Error ? error.message : String(error));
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
    toasts.success(__('Reset done.', 'wc-account-genius'));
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
    toasts.success(enabled ? __('The data will be deleted with the plugin.', 'wc-account-genius') : __('The data will be kept when the plugin is deleted.', 'wc-account-genius'));
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    busy.value = '';
  }
}

async function copyStatus(): Promise<void> {
  try {
    await navigator.clipboard.writeText((status.value ?? []).map((row) => `${row.label}: ${row.value}`).join('\n'));
    toasts.success(__('Copied to the clipboard.', 'wc-account-genius'));
  } catch {
    // No clipboard access (insecure origin, denied permission): the rows stay on screen to copy by hand.
    toasts.error(__('The browser did not allow copying. Select the rows and copy them by hand.', 'wc-account-genius'));
  }
}
</script>

<template>
  <div class="ag:grid ag:gap-6 ag:@5xl:grid-cols-2 ag:@5xl:items-start">
    <SectionCard :title="__('Export and import', 'wc-account-genius')" :description="__('Move the settings, navigation and appearance between sites.', 'wc-account-genius')">
      <div class="ag:grid ag:gap-4">
        <AgButton variant="outline" icon="arrow-in-down-square-half" :loading="busy === 'export'" @click="exportSettings">{{ __('Export settings', 'wc-account-genius') }}</AgButton>
        <AgFileUpload accept=".json,application/json" :disabled="busy === 'import'" @select="importSettings" @error="toasts.error($event)">
          {{ __('Choose an export file to import', 'wc-account-genius') }}
        </AgFileUpload>
        <AgNotice v-if="report" :tone="Object.keys(report.errors).length ? 'warning' : 'success'">
          {{ __('Imported:', 'wc-account-genius') }} {{ report.imported.join(', ') || '—' }}
          <span v-if="Object.keys(report.errors).length"><br />{{ __('Skipped (invalid):', 'wc-account-genius') }} {{ Object.keys(report.errors).join(', ') }}</span>
        </AgNotice>
      </div>
    </SectionCard>

    <SectionCard tone="danger" :title="__('Reset', 'wc-account-genius')" :description="__('Go back to the default configuration.', 'wc-account-genius')">
      <div class="ag:flex ag:flex-wrap ag:gap-3">
        <div class="ag:min-w-48 ag:flex-1">
          <AgSelect
            v-model="scope"
            :options="[
              { value: 'all', label: __('Everything', 'wc-account-genius') },
              { value: 'settings', label: __('Settings', 'wc-account-genius') },
              { value: 'modules', label: __('Features', 'wc-account-genius') },
              { value: 'tabs', label: __('Navigation', 'wc-account-genius') },
              { value: 'appearance', label: __('Appearance', 'wc-account-genius') },
            ]"
          />
        </div>
        <AgButton variant="danger" @click="confirming = true">{{ __('Reset', 'wc-account-genius') }}</AgButton>
      </div>
    </SectionCard>

    <SectionCard v-if="deleteDataField" tone="danger" :title="__('Uninstall', 'wc-account-genius')" :description="__('What happens to the Account Genius data when the plugin is deleted.', 'wc-account-genius')" class="ag:@5xl:col-span-2">
      <FieldRow :label="deleteDataField.label" :description="deleteDataField.description">
        <AgSwitch :model-value="deleteData" :disabled="busy === 'uninstall'" @update:model-value="setDeleteData" />
      </FieldRow>
    </SectionCard>

    <SectionCard :title="__('System status', 'wc-account-genius')" class="ag:@5xl:col-span-2" flush>
      <template #actions>
        <AgButton variant="ghost" size="sm" icon="copy" :disabled="!status" @click="copyStatus">{{ __('Copy', 'wc-account-genius') }}</AgButton>
      </template>
      <div v-if="!status" class="ag:grid ag:gap-2 ag:px-5 ag:pb-5"><AgSkeleton v-for="n in 6" :key="n" /></div>
      <dl v-else class="ag:divide-y ag:divide-slate-100 ag:border-t ag:border-slate-100">
        <div v-for="row in status" :key="row.label" class="ag:flex ag:items-center ag:justify-between ag:gap-4 ag:px-5 ag:py-3 ag:text-sm">
          <dt class="ag:text-muted">{{ row.label }}</dt>
          <dd class="ag:flex ag:items-center ag:gap-2 ag:text-right">
            {{ row.value }}
            <AgBadge v-if="row.status !== 'ok'" :tone="row.status === 'error' ? 'danger' : 'warning'">{{ row.status === 'error' ? __('Problem', 'wc-account-genius') : __('Check', 'wc-account-genius') }}</AgBadge>
          </dd>
        </div>
      </dl>
    </SectionCard>

    <AgConfirmDialog
      v-model:open="confirming"
      :title="__('Reset the configuration?', 'wc-account-genius')"
      :message="__('This cannot be undone. Export your settings first if you may need them.', 'wc-account-genius')"
      danger
      :loading="busy === 'reset'"
      :confirm-label="__('Reset', 'wc-account-genius')"
      @confirm="reset"
    />
  </div>
</template>
