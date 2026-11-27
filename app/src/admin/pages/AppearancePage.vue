<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { onBeforeRouteLeave } from 'vue-router';
import AgButton from '@/shared/ui/AgButton.vue';
import AgDropdown from '@/shared/ui/AgDropdown.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import AgTabs from '@/shared/ui/AgTabs.vue';
import AgTooltip from '@/shared/ui/AgTooltip.vue';
import AppearancePreview from '../appearance/AppearancePreview.vue';
import ComponentsPanel from '../appearance/ComponentsPanel.vue';
import HistoryDialog from '../appearance/HistoryDialog.vue';
import LayoutPanel from '../appearance/LayoutPanel.vue';
import PresetsPanel from '../appearance/PresetsPanel.vue';
import TokensPanel from '../appearance/TokensPanel.vue';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import type { PreviewView } from '@/shared/preview/protocol';
import { compileCss } from '@/shared/tokens';
import { useAppStore } from '../stores/app';
import { useAppearanceStore } from '../stores/appearance';

/**
 * Visual customizer of the customer panel: presets, global tokens, component styles and layout on
 * the left, the real My Account page with sample data on the right, updated live.
 */
const store = useAppearanceStore();
const app = useAppStore();
const toasts = useToasts();

const tab = ref('presets');
const component = ref('');
const scheme = ref<'light' | 'dark'>('light');
const previewTheme = ref<'layout' | 'light' | 'dark'>('layout');
const device = ref<'desktop' | 'tablet' | 'phone'>('desktop');
const view = ref<PreviewView>('dashboard');
const inspect = ref(false);
const historyOpen = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

const tabs = computed(() => [
  { value: 'presets', label: __('Presets', 'wc-account-genius') },
  { value: 'tokens', label: __('Styles', 'wc-account-genius') },
  { value: 'components', label: __('Components', 'wc-account-genius') },
  { value: 'layout', label: __('Layout', 'wc-account-genius') },
]);

const views = computed<{ value: PreviewView; label: string }[]>(() => [
  { value: 'dashboard', label: __('Dashboard', 'wc-account-genius') },
  { value: 'orders', label: __('Orders', 'wc-account-genius') },
  { value: 'order', label: __('Order details', 'wc-account-genius') },
  { value: 'downloads', label: __('Downloads', 'wc-account-genius') },
  { value: 'addresses', label: __('Addresses', 'wc-account-genius') },
  { value: 'address', label: __('Address form', 'wc-account-genius') },
  { value: 'account', label: __('Account details', 'wc-account-genius') },
  { value: 'payment-methods', label: __('Payment methods', 'wc-account-genius') },
  { value: 'login', label: __('Login and registration', 'wc-account-genius') },
  { value: 'lost-password', label: __('Lost password', 'wc-account-genius') },
]);

const css = computed(() => (store.payload && store.values ? compileCss(store.payload, store.values, store.payload.preview.selector) : ''));

// Editing dark colors shows the dark colors.
const theme = computed<'light' | 'dark' | null>(() => (previewTheme.value === 'layout' ? (tab.value === 'tokens' && scheme.value === 'dark' ? 'dark' : null) : previewTheme.value));

const highlight = computed(() => (tab.value === 'components' ? (store.payload?.components.find((item) => item.id === component.value)?.targets ?? []) : []));

const menu = computed(() => [
  { id: 'export', label: __('Export appearance', 'wc-account-genius'), icon: 'arrow-in-down-square-half' },
  { id: 'import', label: __('Import appearance', 'wc-account-genius'), icon: 'arrow-out-up-square-half' },
  { id: 'history', label: __('Saved versions', 'wc-account-genius'), icon: 'history' },
  { id: 'reset', label: __('Reset to defaults', 'wc-account-genius'), icon: 'refresh-cw', danger: true },
]);

/** Click-to-edit: the innermost clicked element with style options opens its component. */
function onSelect(names: string[]): void {
  const match = names.map((name) => store.payload?.components.find((item) => item.targets.includes(name))).find(Boolean);

  if (!match) {
    toasts.info(__('This element has no style options of its own. Use Styles to change colors, fonts and corners.', 'wc-account-genius'));

    return;
  }

  tab.value = 'components';
  component.value = match.id;
}

async function save(): Promise<void> {
  try {
    await store.save();
    toasts.success(__('Appearance saved.', 'wc-account-genius'));
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  }
}

function exportFile(): void {
  const blob = new Blob([JSON.stringify(store.exportData(app.bootstrap?.version ?? ''), null, 2)], { type: 'application/json' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');

  link.href = url;
  link.download = `account-genius-appearance-${new Date().toISOString().slice(0, 10)}.json`;
  link.click();
  URL.revokeObjectURL(url);
}

async function importFile(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];

  input.value = '';

  if (!file) {
    return;
  }

  try {
    if (store.importValues(JSON.parse(await file.text()))) {
      toasts.success(__('Appearance imported. Review it in the preview and save.', 'wc-account-genius'));
    } else {
      toasts.error(__('This file has no Account Genius appearance.', 'wc-account-genius'));
    }
  } catch {
    toasts.error(__('The file is not valid JSON.', 'wc-account-genius'));
  }
}

function onMenu(id: string): void {
  if (id === 'export') {
    exportFile();
  } else if (id === 'import') {
    fileInput.value?.click();
  } else if (id === 'history') {
    historyOpen.value = true;
  } else if (id === 'reset') {
    store.resetToDefaults();
    toasts.info(__('Back to the defaults. Save to keep it, or undo.', 'wc-account-genius'));
  }
}

function onKeydown(event: KeyboardEvent): void {
  const target = event.target as HTMLElement | null;

  if (!(event.ctrlKey || event.metaKey) || target?.closest('input, textarea, select, [contenteditable]')) {
    return;
  }

  const key = event.key.toLowerCase();

  if (key === 'z' && !event.shiftKey) {
    event.preventDefault();
    store.undo();
  } else if (key === 'y' || (key === 'z' && event.shiftKey)) {
    event.preventDefault();
    store.redo();
  } else if (key === 's') {
    event.preventDefault();

    if (store.dirty) {
      void save();
    }
  }
}

function onBeforeUnload(event: BeforeUnloadEvent): void {
  if (store.dirty) {
    event.preventDefault();
  }
}

onMounted(() => {
  void store.load();
  window.addEventListener('keydown', onKeydown);
  window.addEventListener('beforeunload', onBeforeUnload);
});

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown);
  window.removeEventListener('beforeunload', onBeforeUnload);
});

onBeforeRouteLeave(() => !store.dirty || window.confirm(__('You have unsaved appearance changes. Leave without saving?', 'wc-account-genius')));

// Leaving inspect mode once a component is picked keeps the preview usable.
watch(component, () => (inspect.value = false));
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-4" data-ag-page="appearance">
    <AgNotice v-if="store.error" tone="error" :title="__('Could not load the appearance', 'wc-account-genius')">{{ store.error }}</AgNotice>

    <div v-else-if="!store.payload || !store.values" class="ag:grid ag:gap-4 ag:@5xl:grid-cols-[24rem_1fr]">
      <AgSkeleton height="36rem" rounded="card" />
      <AgSkeleton height="36rem" rounded="card" />
    </div>

    <template v-else>
      <!-- Toolbar -->
      <div class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-3 ag:rounded-card ag:border ag:border-border ag:bg-surface ag:px-3 ag:py-2 ag:shadow-card">
        <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
          <div class="ag:w-48"><AgSelect v-model="view" :options="views" size="sm" :aria-label="__('Screen shown in the preview', 'wc-account-genius')" /></div>
          <div class="ag:flex ag:rounded-control ag:bg-surface-muted ag:p-0.5" role="group" :aria-label="__('Device', 'wc-account-genius')">
            <AgTooltip v-for="option in [{ value: 'desktop', icon: 'desktop', label: __('Desktop', 'wc-account-genius') }, { value: 'tablet', icon: 'tablet', label: __('Tablet', 'wc-account-genius') }, { value: 'phone', icon: 'mobile', label: __('Phone', 'wc-account-genius') }] as const" :key="option.value" :text="option.label" placement="bottom">
              <AgIconButton :icon="option.icon" :label="option.label" size="sm" :variant="device === option.value ? 'secondary' : 'ghost'" :aria-pressed="device === option.value" @click="device = option.value" />
            </AgTooltip>
          </div>
          <div class="ag:flex ag:rounded-control ag:bg-surface-muted ag:p-0.5" role="group" :aria-label="__('Preview colors', 'wc-account-genius')">
            <AgTooltip v-for="option in [{ value: 'layout', icon: 'palette', label: __('Colors of the layout setting', 'wc-account-genius') }, { value: 'light', icon: 'sun', label: __('Light colors', 'wc-account-genius') }, { value: 'dark', icon: 'moon', label: __('Dark colors', 'wc-account-genius') }] as const" :key="option.value" :text="option.label" placement="bottom">
              <AgIconButton :icon="option.icon" :label="option.label" size="sm" :variant="previewTheme === option.value ? 'secondary' : 'ghost'" :aria-pressed="previewTheme === option.value" @click="previewTheme = option.value" />
            </AgTooltip>
          </div>
          <AgButton size="sm" :variant="inspect ? 'primary' : 'outline'" icon="cursor-click" :aria-pressed="inspect" @click="inspect = !inspect">{{ __('Select in preview', 'wc-account-genius') }}</AgButton>
        </div>

        <div class="ag:flex ag:items-center ag:gap-1">
          <AgIconButton icon="undo" size="sm" :label="__('Undo', 'wc-account-genius')" :disabled="!store.canUndo" @click="store.undo()" />
          <AgIconButton icon="redo" size="sm" :label="__('Redo', 'wc-account-genius')" :disabled="!store.canRedo" @click="store.redo()" />
          <AgDropdown :items="menu" :label="__('More actions', 'wc-account-genius')" @select="onMenu" />
          <AgButton size="sm" :disabled="!store.dirty" :loading="store.saving" @click="save">{{ store.dirty ? __('Save', 'wc-account-genius') : __('Saved', 'wc-account-genius') }}</AgButton>
        </div>
      </div>

      <div class="ag:grid ag:gap-4 ag:@5xl:h-[calc(100vh-22rem)] ag:@5xl:min-h-[36rem] ag:@5xl:grid-cols-[24rem_minmax(0,1fr)]">
        <!-- Controls -->
        <aside class="ag:min-h-0 ag:overflow-y-auto ag:rounded-card ag:border ag:border-border ag:bg-surface ag:p-4 ag:shadow-card" :aria-label="__('Appearance settings', 'wc-account-genius')">
          <AgTabs v-model="tab" :tabs="tabs" variant="pills" stretch>
            <template #default="{ active }">
              <PresetsPanel v-if="active === 'presets'" />
              <TokensPanel v-else-if="active === 'tokens'" v-model:scheme="scheme" />
              <ComponentsPanel v-else-if="active === 'components'" v-model:selected="component" />
              <LayoutPanel v-else />
            </template>
          </AgTabs>
        </aside>

        <!-- Preview -->
        <div class="ag:h-[70vh] ag:min-h-0 ag:overflow-hidden ag:rounded-card ag:border ag:border-border ag:@5xl:h-auto">
          <AppearancePreview
            v-model:view="view"
            :url="store.payload.preview.url"
            :css="css"
            :layout="store.values.layout"
            :theme="theme"
            :inspect="inspect"
            :highlight="highlight"
            :device="device"
            @select="onSelect"
          />
        </div>
      </div>
    </template>

    <HistoryDialog v-model:open="historyOpen" />
    <input ref="fileInput" type="file" accept=".json,application/json" class="ag:hidden" @change="importFile" />
  </div>
</template>
