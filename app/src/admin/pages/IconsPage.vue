<script setup lang="ts">
import { ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import SectionCard from '../ui/SectionCard.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgFileUpload from '@/shared/ui/AgFileUpload.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgTabs from '@/shared/ui/AgTabs.vue';
import AgTextarea from '@/shared/ui/AgTextarea.vue';
import { adminApi, uploadIcon } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useAppStore } from '../stores/app';
import type { CustomIcon } from '../types';

const store = useAppStore();
const toasts = useToasts();
const mode = ref<'file' | 'code'>('file');
const name = ref('');
const markup = ref('');
const monochrome = ref(true);
const busy = ref(false);
const removing = ref<CustomIcon | null>(null);

async function added(icon: CustomIcon): Promise<void> {
  store.setCustomIcons([icon, ...store.customIcons]);
  name.value = '';
  markup.value = '';
  toasts.success(__('Icon added.', 'wc-account-genius'));
}

async function fromFile(file: File): Promise<void> {
  busy.value = true;

  try {
    await added(await uploadIcon(file, name.value, monochrome.value));
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    busy.value = false;
  }
}

async function fromCode(): Promise<void> {
  busy.value = true;

  try {
    await added(await adminApi.createIconFromMarkup(name.value, markup.value, monochrome.value));
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    busy.value = false;
  }
}

async function remove(): Promise<void> {
  const icon = removing.value;

  if (!icon) {
    return;
  }

  try {
    await adminApi.deleteIcon(icon.id);
    store.setCustomIcons(store.customIcons.filter((item) => item.id !== icon.id));
    toasts.success(__('Icon deleted.', 'wc-account-genius'));
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    removing.value = null;
  }
}
</script>

<template>
  <div class="ag:grid ag:gap-6 ag:@5xl:grid-cols-[22rem_1fr] ag:@5xl:items-start">
    <SectionCard :title="__('Add an icon', 'wc-account-genius')" :description="__('SVG files are cleaned on the server before they are stored.', 'wc-account-genius')">
      <div class="ag:grid ag:gap-4">
        <AgTabs v-model="mode" variant="pills" :tabs="[{ value: 'file', label: __('Upload file', 'wc-account-genius') }, { value: 'code', label: __('Paste SVG', 'wc-account-genius') }]" />
        <AgFormField :label="__('Name', 'wc-account-genius')">
          <AgInput v-model="name" :placeholder="__('Optional', 'wc-account-genius')" />
        </AgFormField>
        <AgCheckbox v-model="monochrome" :label="__('Follow the text color', 'wc-account-genius')" :description="__('Recommended for single-color SVG icons.', 'wc-account-genius')" />
        <AgFileUpload v-if="mode === 'file'" accept=".svg,.png,.webp,image/svg+xml,image/png,image/webp" :max-bytes="1048576" :disabled="busy" :hint="__('SVG up to 200 KB, PNG or WebP up to 1 MB', 'wc-account-genius')" @select="fromFile" @error="toasts.error($event)" />
        <template v-else>
          <AgTextarea v-model="markup" :rows="6" monospace placeholder="<svg viewBox=&quot;0 0 24 24&quot;>…</svg>" />
          <AgButton :loading="busy" :disabled="!markup.trim()" @click="fromCode">{{ __('Add icon', 'wc-account-genius') }}</AgButton>
        </template>
      </div>
    </SectionCard>

    <SectionCard :title="__('Your icons', 'wc-account-genius')" :description="__('Use them in the navigation and in the dashboard shortcuts.', 'wc-account-genius')">
      <AgEmptyState v-if="store.customIcons.length === 0" icon="image" :title="__('No icons yet', 'wc-account-genius')" :description="__('Icons you upload appear here.', 'wc-account-genius')" />
      <ul v-else class="ag:grid ag:grid-cols-[repeat(auto-fill,minmax(7rem,1fr))] ag:gap-3">
        <li v-for="icon in store.customIcons" :key="icon.id" class="ag:group ag:relative ag:flex ag:flex-col ag:items-center ag:gap-2 ag:rounded-control ag:border ag:border-border ag:p-4 ag:text-text">
          <AgIcon :icon="icon.ref" :size="32" :label="icon.name" />
          <span class="ag:w-full ag:truncate ag:text-center ag:text-xs ag:text-muted">{{ icon.name }}</span>
          <AgIconButton icon="trash" :label="__('Delete', 'wc-account-genius')" size="sm" class="ag:absolute ag:right-1 ag:top-1 ag:opacity-0 ag:group-hover:opacity-100 ag:focus:opacity-100" @click="removing = icon" />
        </li>
      </ul>
    </SectionCard>

    <AgConfirmDialog
      :open="removing !== null"
      :title="__('Delete this icon?', 'wc-account-genius')"
      :message="__('Tabs that use it will show a placeholder icon.', 'wc-account-genius')"
      danger
      :confirm-label="__('Delete', 'wc-account-genius')"
      @update:open="!$event && (removing = null)"
      @confirm="remove"
    />
  </div>
</template>
