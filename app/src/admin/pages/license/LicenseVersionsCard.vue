<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import AgTable, { type TableColumn } from '@/shared/ui/AgTable.vue';
import SectionCard from '../../ui/SectionCard.vue';
import { adminApi } from '../../api';
import { useAppStore } from '../../stores/app';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import type { LicenseSummary, UpdateCheck, VersionRow } from '../../types';

/**
 * Published versions this site may install, with a reinstall (rollback) action, and the update check
 * (same pattern as Headpress). The list needs download rights: it is fetched only then, and no
 * download token is minted until a version is chosen.
 */
const props = defineProps<{ license: LicenseSummary }>();

const store = useAppStore();
const toasts = useToasts();
const versions = ref<VersionRow[] | null>(null);
const versionsError = ref('');
const loading = ref(false);
const checking = ref(false);
const update = ref<UpdateCheck | null>(null);
const target = ref<VersionRow | null>(null);
const installing = ref(false);

const canCheck = computed(() => props.license.available && store.bootstrap?.environment.can_update_plugins === true);

const columns = computed((): TableColumn[] => [
  { key: 'version', label: __('Version', 'wc-account-genius') },
  { key: 'published_at', label: __('Published', 'wc-account-genius') },
  { key: 'requires', label: __('Requires', 'wc-account-genius'), hideOnMobile: true },
  { key: 'size', label: __('Size', 'wc-account-genius'), align: 'right', hideOnMobile: true },
  { key: 'actions', label: __('Actions', 'wc-account-genius'), align: 'right', srOnly: true },
]);

function size(bytes: number | null): string {
  return bytes ? `${(bytes / 1024 / 1024).toFixed(2)} MB` : '—';
}

function requirements(row: VersionRow): string {
  const parts = [row.requires ? `WordPress ${row.requires}` : '', row.requires_php ? `PHP ${row.requires_php}` : ''].filter(Boolean);

  return parts.length ? parts.join(' · ') : '—';
}

async function load(refresh = false): Promise<void> {
  if (!props.license.allows_downloads) {
    return;
  }

  loading.value = true;
  versionsError.value = '';

  try {
    versions.value = await adminApi.versions(refresh);
  } catch (failure) {
    versionsError.value = failure instanceof Error ? failure.message : String(failure);
  } finally {
    loading.value = false;
  }
}

async function checkUpdates(): Promise<void> {
  checking.value = true;

  try {
    update.value = await adminApi.checkUpdates();
  } catch (failure) {
    toasts.error(failure instanceof Error ? failure.message : String(failure));
  } finally {
    checking.value = false;
  }
}

async function install(): Promise<void> {
  const version = target.value?.version;

  if (!version) {
    return;
  }

  installing.value = true;

  try {
    await adminApi.rollback(version);
    toasts.success(sprintf(__('Account Genius %s installed. Reloading…', 'wc-account-genius'), version));
    // The plugin files changed: reload so the panel runs the installed version.
    window.setTimeout(() => window.location.reload(), 1500);
  } catch (failure) {
    toasts.error(failure instanceof Error ? failure.message : String(failure));
    installing.value = false;
  } finally {
    target.value = null;
  }
}

onMounted(() => load());
watch(
  () => props.license.allows_downloads && versions.value === null,
  (stale) => stale && load(),
);
</script>

<template>
  <SectionCard
    :title="__('Versions', 'wc-account-genius')"
    :description="__('Install another published version of Account Genius, for example to go back after an update. Settings and data are kept.', 'wc-account-genius')"
    flush
  >
    <template v-if="canCheck || license.allows_downloads" #actions>
      <AgButton v-if="canCheck" variant="outline" size="sm" :loading="checking" @click="checkUpdates">{{ __('Check for updates', 'wc-account-genius') }}</AgButton>
      <AgButton v-if="license.allows_downloads" variant="ghost" size="sm" icon="refresh-cw" :loading="loading" @click="load(true)">{{ __('Refresh', 'wc-account-genius') }}</AgButton>
    </template>

    <div v-if="update" class="ag:px-5">
      <AgNotice :tone="update.update_available ? 'info' : 'success'">
        {{ update.update_available ? sprintf(__('Version %s is available.', 'wc-account-genius'), update.latest_version) : __('You have the latest version.', 'wc-account-genius') }}
        <a v-if="update.update_url" :href="update.update_url" class="ag:ml-1 ag:font-medium ag:text-primary ag:underline">{{ __('Update now', 'wc-account-genius') }}</a>
      </AgNotice>
    </div>

    <div v-if="!license.allows_downloads" class="ag:border-t ag:border-slate-200 ag:px-5 ag:py-5">
      <AgNotice tone="info">{{ __('Downloading versions needs an active license.', 'wc-account-genius') }}</AgNotice>
    </div>

    <div v-else-if="versionsError" class="ag:border-t ag:border-slate-200 ag:px-5 ag:py-5">
      <AgNotice tone="error">{{ versionsError }}</AgNotice>
    </div>

    <div v-else-if="versions === null" class="ag:grid ag:gap-3 ag:border-t ag:border-slate-200 ag:px-5 ag:py-5" aria-busy="true">
      <AgSkeleton height="2.5rem" />
      <AgSkeleton height="2.5rem" />
    </div>

    <div v-else class="ag:border-t ag:border-slate-200">
      <AgTable :columns="columns" :rows="versions" row-key="version" :loading="loading" :caption="__('Versions', 'wc-account-genius')">
        <template #cell-version="{ row }">
          <span class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
            <span class="ag:font-mono ag:font-semibold ag:text-slate-800">{{ row.version }}</span>
            <AgBadge v-if="row.is_installed" tone="info">{{ __('Installed', 'wc-account-genius') }}</AgBadge>
            <AgBadge v-else-if="row.is_latest" tone="success">{{ __('Latest', 'wc-account-genius') }}</AgBadge>
            <AgBadge v-if="row.channel !== 'stable'" tone="warning">{{ row.channel }}</AgBadge>
          </span>
        </template>
        <template #cell-published_at="{ row }">{{ row.published_at ? new Date(row.published_at).toLocaleDateString() : '—' }}</template>
        <template #cell-requires="{ row }">{{ requirements(row) }}</template>
        <template #cell-size="{ row }">{{ size(row.size) }}</template>
        <template #cell-actions="{ row }">
          <AgButton v-if="!row.is_installed" variant="outline" size="sm" :disabled="installing" @click="target = row">{{ __('Install', 'wc-account-genius') }}</AgButton>
        </template>
        <template #empty>
          <p class="ag:px-5 ag:py-5 ag:text-sm ag:text-slate-500">{{ __('No published version is available for this license.', 'wc-account-genius') }}</p>
        </template>
      </AgTable>
    </div>

    <AgConfirmDialog
      :open="!!target"
      :title="target ? sprintf(__('Install Account Genius %s?', 'wc-account-genius'), target.version) : ''"
      :message="__('WordPress replaces the installed Account Genius files with this version and keeps the plugin active. Settings and data are kept.', 'wc-account-genius')"
      :confirm-label="__('Install', 'wc-account-genius')"
      :loading="installing"
      @update:open="!$event && (target = null)"
      @confirm="install"
    />
  </SectionCard>
</template>
