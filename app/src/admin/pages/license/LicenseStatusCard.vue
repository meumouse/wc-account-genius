<script setup lang="ts">
import { computed, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import type { BadgeTone } from '@/shared/ui/AgBadge.vue';
import DescriptionList, { type DescriptionItem } from '../../ui/DescriptionList.vue';
import SectionCard from '../../ui/SectionCard.vue';
import { adminApi } from '../../api';
import { useAppStore } from '../../stores/app';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import type { LicenseSummary } from '../../types';

/**
 * License status and activation (same pattern as Headpress): the key form without a license, the
 * verified details with one. The license only gates updates and version downloads, which the card
 * says in every state.
 */
const props = defineProps<{ license: LicenseSummary }>();

const store = useAppStore();
const toasts = useToasts();
const key = ref('');
const error = ref('');
const busy = ref('');
const confirmDeactivate = ref(false);

const badge = computed((): { tone: BadgeTone; label: string } => {
  if (props.license.active) {
    return { tone: 'success', label: __('Active', 'wc-account-genius') };
  }

  if (!props.license.configured) {
    return { tone: 'neutral', label: __('Unavailable', 'wc-account-genius') };
  }

  switch (props.license.notice?.code) {
    case 'expired':
      return { tone: 'warning', label: __('Expired', 'wc-account-genius') };
    case 'invalid':
      return { tone: 'danger', label: __('Invalid', 'wc-account-genius') };
    case 'unverified':
      return { tone: 'warning', label: __('Not verified', 'wc-account-genius') };
    default:
      return { tone: 'neutral', label: __('Not activated', 'wc-account-genius') };
  }
});

/** The notice of the card: missing product keys first, then the license's own notice. */
const notice = computed((): { tone: 'error' | 'warning'; message: string } | null => {
  if (!props.license.configured) {
    return {
      tone: 'warning',
      message: __('The product keys of the distribution service are missing from this build. Updates are paused; every feature keeps working.', 'wc-account-genius'),
    };
  }

  return props.license.notice ? { tone: props.license.notice.code === 'invalid' ? 'error' : 'warning', message: props.license.notice.message } : null;
});

/** Expiry dates are day boundaries in UTC; showing them in the local zone could move them a day. */
function date(value: string | null): string {
  return value ? new Date(value).toLocaleDateString(undefined, { timeZone: 'UTC' }) : '';
}

const details = computed((): DescriptionItem[] => {
  const license = props.license;
  const items: DescriptionItem[] = [{ key: 'key', label: __('License key', 'wc-account-genius'), value: license.key, mono: true }];

  if (license.plan) {
    items.push({ label: __('Plan', 'wc-account-genius'), value: license.plan });
  }

  if (license.domain) {
    items.push({ label: __('Domain', 'wc-account-genius'), value: license.domain, mono: true });
  }

  items.push({
    label: __('Expires', 'wc-account-genius'),
    value: license.expires_at ? date(license.expires_at) : license.active ? __('Never (lifetime)', 'wc-account-genius') : '—',
  });

  if (license.activations.max !== null) {
    items.push({
      label: __('Activations', 'wc-account-genius'),
      value: sprintf(__('%1$d of %2$d sites', 'wc-account-genius'), license.activations.used ?? 0, license.activations.max),
    });
  }

  items.push(
    { key: 'updates', label: __('Updates', 'wc-account-genius') },
    { key: 'downloads', label: __('Version downloads', 'wc-account-genius') },
    { label: __('Last checked', 'wc-account-genius'), value: license.checked_at ? new Date(license.checked_at).toLocaleString() : '—' },
  );

  return items;
});

function message(failure: unknown): string {
  return failure instanceof Error ? failure.message : String(failure);
}

async function activate(): Promise<void> {
  if (!key.value.trim()) {
    error.value = __('Enter a license key.', 'wc-account-genius');
    return;
  }

  busy.value = 'activate';
  error.value = '';

  try {
    store.setLicense(await adminApi.activateLicense(key.value.trim()));
    key.value = '';
    toasts.success(__('License activated.', 'wc-account-genius'));
  } catch (failure) {
    error.value = message(failure);
  } finally {
    busy.value = '';
  }
}

async function check(): Promise<void> {
  busy.value = 'check';

  try {
    store.setLicense(await adminApi.checkLicense());
    toasts.success(__('License checked.', 'wc-account-genius'));
  } catch (failure) {
    toasts.error(message(failure));
  } finally {
    busy.value = '';
  }
}

async function deactivate(): Promise<void> {
  busy.value = 'deactivate';

  try {
    store.setLicense(await adminApi.deactivateLicense());
    toasts.success(__('License deactivated on this site.', 'wc-account-genius'));
  } catch (failure) {
    toasts.error(message(failure));
  } finally {
    busy.value = '';
    confirmDeactivate.value = false;
  }
}
</script>

<template>
  <SectionCard
    :title="__('License', 'wc-account-genius')"
    :description="__('The license keeps Account Genius updated and lets you install other versions. Every feature works with or without it.', 'wc-account-genius')"
  >
    <template #title-extra>
      <AgBadge :tone="badge.tone">{{ badge.label }}</AgBadge>
    </template>
    <template v-if="license.has_key" #actions>
      <AgButton v-if="license.renew_url && !license.active" variant="primary" size="sm" icon-end="arrow-up-right" :href="license.renew_url" target="_blank">
        {{ __('Renew license', 'wc-account-genius') }}
      </AgButton>
      <AgButton variant="outline" size="sm" icon="refresh-cw" :loading="busy === 'check'" :disabled="!!busy" @click="check">{{ __('Check now', 'wc-account-genius') }}</AgButton>
      <AgButton variant="ghost" size="sm" :disabled="!!busy" @click="confirmDeactivate = true">{{ __('Deactivate', 'wc-account-genius') }}</AgButton>
    </template>

    <div class="ag:flex ag:flex-col ag:gap-5">
      <AgNotice v-if="notice" :tone="notice.tone">{{ notice.message }}</AgNotice>

      <form v-if="!license.has_key && license.available" class="ag:flex ag:flex-wrap ag:items-start ag:gap-3" @submit.prevent="activate">
        <div class="ag:min-w-72 ag:flex-1">
          <AgFormField :label="__('License key', 'wc-account-genius')" :hint="__('Find your key in your MeuMouse account.', 'wc-account-genius')" :error="error">
            <AgInput v-model="key" autocomplete="off" />
          </AgFormField>
        </div>
        <AgButton type="submit" class="ag:mt-7" :loading="busy === 'activate'">{{ __('Activate', 'wc-account-genius') }}</AgButton>
      </form>

      <DescriptionList v-if="license.has_key" :items="details">
        <template #value-updates>
          <AgBadge :tone="license.allows_updates ? 'success' : 'warning'">{{ license.allows_updates ? __('Delivered', 'wc-account-genius') : __('Paused', 'wc-account-genius') }}</AgBadge>
        </template>
        <template #value-downloads>
          <AgBadge :tone="license.allows_downloads ? 'success' : 'warning'">{{ license.allows_downloads ? __('Allowed', 'wc-account-genius') : __('Paused', 'wc-account-genius') }}</AgBadge>
        </template>
      </DescriptionList>

      <p v-if="license.has_key && license.message && !license.active" class="ag:text-[13px] ag:text-slate-500">
        {{ sprintf(__('Licensing server: %s', 'wc-account-genius'), license.message) }}
      </p>
    </div>

    <AgConfirmDialog
      v-model:open="confirmDeactivate"
      :title="__('Deactivate the license on this site?', 'wc-account-genius')"
      :message="__('This site stops receiving updates and the activation is released, so the key can be used on another site. Every feature keeps working.', 'wc-account-genius')"
      :confirm-label="__('Deactivate', 'wc-account-genius')"
      danger
      :loading="busy === 'deactivate'"
      @confirm="deactivate"
    />
  </SectionCard>
</template>
