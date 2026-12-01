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
import AppearancePreview from '../appearance/AppearancePreview.vue';
import ComponentsPanel from '../appearance/ComponentsPanel.vue';
import HistoryDialog from '../appearance/HistoryDialog.vue';
import LayoutPanel from '../appearance/LayoutPanel.vue';
import PresetsPanel from '../appearance/PresetsPanel.vue';
import TokensPanel from '../appearance/TokensPanel.vue';
import { useToasts } from '@/shared/composables/useToasts';
import { useFullscreen } from '../composables/useFullscreen';
import { useQueryParam } from '../composables/useQueryState';
import { __ } from '@/shared/i18n';
import type { PreviewView } from '@/shared/preview/protocol';
import { compileCss } from '@/shared/tokens';
import { useAppStore } from '../stores/app';
import { useAppearanceStore } from '../stores/appearance';

/**
 * Visual customizer of the customer panel: presets, global tokens, component styles and layout on
 * the left, the real My Account page with sample data on the right, updated live.
 *
 * The editor state is in the URL, so a link reopens it as it was: `panel` (presets, tokens,
 * components, layout), `component`, `scheme` (dark colors of Styles), `preview` (the screen shown),
 * `device`, `colors` (preview colors) and `dialog=history` (saved versions). Defaults stay out of it.
 */
const store = useAppearanceStore();
const app = useAppStore();
const toasts = useToasts();
const { enabled: fullscreen, toggle: toggleFullscreen } = useFullscreen();

const tab = useQueryParam('panel', { default: 'presets', values: ['presets', 'tokens', 'components', 'layout'] });
const component = useQueryParam('component');
const scheme = useQueryParam<'light' | 'dark'>('scheme', { default: 'light', values: ['light', 'dark'] });
const previewTheme = useQueryParam<'layout' | 'light' | 'dark'>('colors', { default: 'layout', values: ['layout', 'light', 'dark'] });
const device = useQueryParam<'desktop' | 'tablet' | 'phone'>('device', { default: 'desktop', values: ['desktop', 'tablet', 'phone'] });
const view = useQueryParam<PreviewView>('preview', { default: 'dashboard', values: () => views.value.map((item) => item.value) });
const inspect = ref(false);
const dialog = useQueryParam('dialog', { values: ['history'] });
const historyOpen = computed({
  get: () => dialog.value === 'history',
  set: (value: boolean) => {
    dialog.value = value ? 'history' : '';
  },
});
const fileInput = ref<HTMLInputElement | null>(null);

const tabs = computed(() => [
  { value: 'presets', label: __('Presets') },
  { value: 'tokens', label: __('Styles') },
  { value: 'components', label: __('Components') },
  { value: 'layout', label: __('Layout') },
]);

const views = computed<{ value: PreviewView; label: string }[]>(() => [
  { value: 'dashboard', label: __('Dashboard') },
  { value: 'orders', label: __('Orders') },
  { value: 'order', label: __('Order details') },
  { value: 'downloads', label: __('Downloads') },
  { value: 'addresses', label: __('Addresses') },
  { value: 'address', label: __('Address form') },
  { value: 'account', label: __('Account details') },
  { value: 'payment-methods', label: __('Payment methods') },
  { value: 'login', label: __('Login and registration') },
  { value: 'lost-password', label: __('Lost password') },
]);

const css = computed(() => (store.payload && store.values ? compileCss(store.payload, store.values, store.payload.preview.selector) : ''));

// Editing dark colors shows the dark colors.
const theme = computed<'light' | 'dark' | null>(() => (previewTheme.value === 'layout' ? (tab.value === 'tokens' && scheme.value === 'dark' ? 'dark' : null) : previewTheme.value));

const highlight = computed(() => (tab.value === 'components' ? (store.payload?.components.find((item) => item.id === component.value)?.targets ?? []) : []));

const menu = computed(() => [
  { id: 'export', label: __('Export appearance'), icon: 'arrow-in-down-square-half' },
  { id: 'import', label: __('Import appearance'), icon: 'arrow-out-up-square-half' },
  { id: 'history', label: __('Saved versions'), icon: 'history' },
  { id: 'reset', label: __('Reset to defaults'), icon: 'refresh-cw', danger: true },
]);

/** Click-to-edit: the innermost clicked element with style options opens its component. */
function onSelect(names: string[]): void {
  const match = names.map((name) => store.payload?.components.find((item) => item.targets.includes(name))).find(Boolean);

  if (!match) {
    toasts.info(__('This element has no style options of its own. Use Styles to change colors, fonts and corners.'));

    return;
  }

  tab.value = 'components';
  component.value = match.id;
}

async function save(): Promise<void> {
  try {
    await store.save();
    toasts.success(__('Appearance saved.'));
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
      toasts.success(__('Appearance imported. Review it in the preview and save.'));
    } else {
      toasts.error(__('This file has no Account Genius appearance.'));
    }
  } catch {
    toasts.error(__('The file is not valid JSON.'));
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
    toasts.info(__('Back to the defaults. Save to keep it, or undo.'));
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

onBeforeRouteLeave(() => !store.dirty || window.confirm(__('You have unsaved appearance changes. Leave without saving?')));

// Leaving inspect mode once a component is picked keeps the preview usable.
watch(component, () => (inspect.value = false));
</script>

<template>
  <div class="ag:flex ag:flex-col" :class="fullscreen ? 'ag:gap-3' : 'ag:gap-4'" data-ag-page="appearance">
    <AgNotice v-if="store.error" tone="error" :title="__('Could not load the appearance')">{{ store.error }}</AgNotice>

    <div v-else-if="!store.payload || !store.values" class="ag:grid ag:gap-4 ag:@5xl:grid-cols-[24rem_1fr]">
      <AgSkeleton height="36rem" rounded="card" />
      <AgSkeleton height="36rem" rounded="card" />
    </div>

    <template v-else>
      <!-- Toolbar -->
      <div class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-3 ag:rounded-card ag:border ag:border-border ag:bg-surface ag:px-3 ag:py-2">
        <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
          <div class="ag:w-48"><AgSelect v-model="view" :options="views" size="sm" :aria-label="__('Screen shown in the preview')" /></div>
          <div class="ag:flex ag:rounded-control ag:bg-surface-muted ag:p-0.5" role="group" :aria-label="__('Device')">
            <AgIconButton v-for="option in [{ value: 'desktop', icon: 'desktop', label: __('Desktop') }, { value: 'tablet', icon: 'tablet', label: __('Tablet') }, { value: 'phone', icon: 'mobile', label: __('Phone') }] as const" :key="option.value" :icon="option.icon" :label="option.label" size="sm" :variant="device === option.value ? 'secondary' : 'ghost'" :aria-pressed="device === option.value" tooltip="bottom" @click="device = option.value" />
          </div>
          <div class="ag:flex ag:rounded-control ag:bg-surface-muted ag:p-0.5" role="group" :aria-label="__('Preview colors')">
            <AgIconButton v-for="option in [{ value: 'layout', icon: 'palette', label: __('Colors of the layout setting') }, { value: 'light', icon: 'sun', label: __('Light colors') }, { value: 'dark', icon: 'moon', label: __('Dark colors') }] as const" :key="option.value" :icon="option.icon" :label="option.label" size="sm" :variant="previewTheme === option.value ? 'secondary' : 'ghost'" :aria-pressed="previewTheme === option.value" tooltip="bottom" @click="previewTheme = option.value" />
          </div>
          <AgButton size="sm" :variant="inspect ? 'primary' : 'outline'" icon="cursor-click" :aria-pressed="inspect" @click="inspect = !inspect">{{ __('Select in preview') }}</AgButton>
        </div>

        <div class="ag:flex ag:items-center ag:gap-1">
          <AgIconButton
            :icon="fullscreen ? 'fullscreen-exit' : 'fullscreen'"
            size="sm"
            :label="fullscreen ? __('Exit fullscreen') : __('Fullscreen')"
            :aria-pressed="fullscreen"
            data-ag-action="toggle-fullscreen"
            @click="toggleFullscreen"
          />
          <AgIconButton icon="undo" size="sm" :label="__('Undo')" :disabled="!store.canUndo" @click="store.undo()" />
          <AgIconButton icon="redo" size="sm" :label="__('Redo')" :disabled="!store.canRedo" @click="store.redo()" />
          <AgDropdown :items="menu" :label="__('More actions')" @select="onMenu" />
          <AgButton size="sm" :disabled="!store.dirty" :loading="store.saving" @click="save">{{ store.dirty ? __('Save') : __('Saved') }}</AgButton>
        </div>
      </div>

      <div class="ag:grid ag:gap-4 ag:@5xl:grid-cols-[24rem_minmax(0,1fr)]" :class="fullscreen ? 'ag:@5xl:min-h-0 ag:@5xl:flex-1' : 'ag:@5xl:h-[calc(100vh-22rem)] ag:@5xl:min-h-[36rem]'">
        <!-- Controls -->
        <aside class="ag:min-h-0 ag:overflow-y-auto ag:rounded-card ag:border ag:border-border ag:bg-surface ag:p-4" :aria-label="__('Appearance settings')">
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
