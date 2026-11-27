<script setup lang="ts">
import { computed, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import SectionCard from '../ui/SectionCard.vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgDescriptionList from '@/shared/ui/AgDescriptionList.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgTable from '@/shared/ui/AgTable.vue';
import { adminApi } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import { useAppStore } from '../stores/app';
import type { UpdateCheck, VersionRow } from '../types';

const store = useAppStore();
const toasts = useToasts();
const key = ref('');
const busy = ref('');
const versions = ref<VersionRow[] | null>(null);
const update = ref<UpdateCheck | null>(null);
const rollbackTo = ref<string | null>(null);

const license = computed(() => store.license);
const date = (value: string | null) => (value ? new Date(value).toLocaleDateString() : null);

async function run(action: string, task: () => Promise<void>): Promise<void> {
  busy.value = action;

  try {
    await task();
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    busy.value = '';
  }
}

const activate = () =>
  run('activate', async () => {
    store.setLicense(await adminApi.activateLicense(key.value.trim()));
    key.value = '';
    toasts.success(__('License activated.', 'wc-account-genius'));
  });
const deactivate = () => run('deactivate', async () => store.setLicense(await adminApi.deactivateLicense()));
const check = () => run('check', async () => store.setLicense(await adminApi.checkLicense()));
const loadVersions = () =>
  run('versions', async () => {
    versions.value = await adminApi.versions(true);
  });
const checkUpdates = () =>
  run('updates', async () => {
    update.value = await adminApi.checkUpdates();
  });
const rollback = () =>
  run('rollback', async () => {
    const version = rollbackTo.value;

    rollbackTo.value = null;

    if (version) {
      await adminApi.rollback(version);
      toasts.success(sprintf(__('Version %s installed. Reloading…', 'wc-account-genius'), version));
      window.setTimeout(() => window.location.reload(), 1200);
    }
  });
</script>

<template>
  <div v-if="license" class="ag:grid ag:gap-6">
    <AgNotice v-if="!license.configured" tone="warning" :title="__('Licensing is not configured', 'wc-account-genius')">
      {{ __('The product keys of the distribution service are missing from this build. Updates are paused; every feature keeps working.', 'wc-account-genius') }}
    </AgNotice>

    <SectionCard :title="__('License', 'wc-account-genius')" :description="__('The license gives access to updates and previous versions. Every feature works without it.', 'wc-account-genius')">
      <template #actions>
        <AgBadge :tone="license.active ? 'success' : license.has_key ? 'danger' : 'neutral'">
          {{ license.active ? __('Active', 'wc-account-genius') : license.has_key ? __('Not valid', 'wc-account-genius') : __('Not activated', 'wc-account-genius') }}
        </AgBadge>
      </template>

      <div class="ag:grid ag:gap-5">
        <!-- Without product keys the "not configured" notice above already explains it. -->
        <AgNotice v-if="license.notice && license.configured" :tone="license.notice.code === 'invalid' ? 'error' : 'warning'">{{ license.notice.message }}</AgNotice>

        <AgDescriptionList
          v-if="license.has_key"
          :columns="2"
          :items="[
            { label: __('Key', 'wc-account-genius'), value: license.key },
            { label: __('Plan', 'wc-account-genius'), value: license.plan },
            { label: __('Expires', 'wc-account-genius'), value: date(license.expires_at) },
            { label: __('Activations', 'wc-account-genius'), value: license.activations.max ? `${license.activations.used ?? 0} / ${license.activations.max}` : null },
            { label: __('Last check', 'wc-account-genius'), value: date(license.checked_at) },
            { label: __('Domain', 'wc-account-genius'), value: license.domain },
          ]"
        />

        <form v-if="!license.has_key" class="ag:flex ag:flex-wrap ag:items-end ag:gap-3" @submit.prevent="activate">
          <div class="ag:min-w-64 ag:flex-1">
            <AgFormField :label="__('License key', 'wc-account-genius')">
              <AgInput v-model="key" autocomplete="off" :disabled="!license.available" />
            </AgFormField>
          </div>
          <AgButton type="submit" :loading="busy === 'activate'" :disabled="!key.trim() || !license.available">{{ __('Activate', 'wc-account-genius') }}</AgButton>
        </form>
      </div>

      <template v-if="license.has_key" #footer>
        <AgButton v-if="license.renew_url" variant="outline" :href="license.renew_url" target="_blank">{{ __('Renew', 'wc-account-genius') }}</AgButton>
        <AgButton variant="ghost" :loading="busy === 'deactivate'" @click="deactivate">{{ __('Deactivate on this site', 'wc-account-genius') }}</AgButton>
        <AgButton variant="outline" icon="refresh-cw" :loading="busy === 'check'" @click="check">{{ __('Check now', 'wc-account-genius') }}</AgButton>
      </template>
    </SectionCard>

    <SectionCard :title="__('Updates', 'wc-account-genius')">
      <div class="ag:grid ag:gap-4">
        <p class="ag:text-sm ag:text-muted">{{ sprintf(__('Installed version: %s', 'wc-account-genius'), store.bootstrap?.version ?? '') }}</p>
        <AgNotice v-if="update" :tone="update.update_available ? 'info' : 'success'">
          {{ update.update_available ? sprintf(__('Version %s is available.', 'wc-account-genius'), update.latest_version) : __('You have the latest version.', 'wc-account-genius') }}
          <a v-if="update.update_url" :href="update.update_url" class="ag:ml-1 ag:font-medium ag:text-primary ag:underline">{{ __('Update now', 'wc-account-genius') }}</a>
        </AgNotice>
        <div class="ag:flex ag:flex-wrap ag:gap-2">
          <AgButton variant="outline" :loading="busy === 'updates'" :disabled="!store.bootstrap?.environment.can_update_plugins || !license.available" @click="checkUpdates">{{ __('Check for updates', 'wc-account-genius') }}</AgButton>
          <AgButton variant="ghost" :loading="busy === 'versions'" :disabled="!license.allows_downloads" @click="loadVersions">{{ __('Previous versions', 'wc-account-genius') }}</AgButton>
        </div>
      </div>
      <div v-if="versions" class="ag:mt-4 ag:rounded-control ag:border ag:border-border">
        <AgTable
          :columns="[{ key: 'version', label: __('Version', 'wc-account-genius') }, { key: 'published_at', label: __('Published', 'wc-account-genius') }, { key: 'actions', label: __('Actions', 'wc-account-genius'), align: 'right', srOnly: true }]"
          :rows="versions"
          row-key="version"
        >
          <template #cell-version="{ row }">
            {{ row.version }} <AgBadge v-if="row.is_installed" tone="success">{{ __('Installed', 'wc-account-genius') }}</AgBadge>
          </template>
          <template #cell-published_at="{ row }">{{ date(row.published_at) ?? '—' }}</template>
          <template #cell-actions="{ row }">
            <AgButton v-if="!row.is_installed" size="sm" variant="outline" @click="rollbackTo = row.version">{{ __('Install', 'wc-account-genius') }}</AgButton>
          </template>
        </AgTable>
      </div>
    </SectionCard>

    <AgConfirmDialog
      :open="rollbackTo !== null"
      :title="sprintf(__('Install version %s?', 'wc-account-genius'), rollbackTo ?? '')"
      :message="__('The plugin files are replaced by this version. Settings are kept.', 'wc-account-genius')"
      :loading="busy === 'rollback'"
      @update:open="!$event && (rollbackTo = null)"
      @confirm="rollback"
    />
  </div>
</template>
