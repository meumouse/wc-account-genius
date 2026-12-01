<script setup lang="ts">
import { computed, ref } from 'vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import MediaControl from './MediaControl.vue';
import { __ } from '@/shared/i18n';
import { optionList, type LayoutOption } from '@/shared/tokens';
import { useAppearanceStore } from '../stores/appearance';

/**
 * Layout of the panel, by group (general, navigation, Canvas, Classic, lists, notices). Dashboard
 * widgets and the account menu items have their own screens.
 */
const store = useAppearanceStore();
const errors = ref<Record<string, string>>({});

const sections = computed(() => {
  const options = (store.payload?.layout ?? []).filter((option) => option.type !== 'widgets' && option.type !== 'sizes' && option.type !== 'menu_items');
  const labels = store.payload?.layout_groups ?? {};
  const order = [...Object.keys(labels), ...new Set(options.map((option) => option.group ?? 'general'))];
  const seen = new Set<string>();

  return order
    .filter((group) => !seen.has(group) && seen.add(group))
    .map((group) => ({ id: group, label: labels[group] ?? group, options: options.filter((option) => (option.group ?? 'general') === group) }))
    .filter((section) => section.options.length > 0);
});

/** The site's brand (Settings → General, site logo): what empty brand options fall back to. */
const site = computed(() => store.payload?.site);

/** Placeholder of a text option: the site setting it falls back to. */
function placeholder(key: string): string | undefined {
  if (key === 'auth_title') {
    return site.value?.name || undefined;
  }

  if (key === 'auth_text') {
    return site.value?.tagline || __('Track your orders, download your files and manage your account in one place.');
  }

  return undefined;
}

/** Hint under an image option. */
function mediaHint(key: string): string {
  if (key === 'auth_image') {
    return __('Recommended size: 960 × 1080 px (JPG, PNG or WebP). The image is cropped to fill the panel.');
  }

  if (key === 'canvas_logo') {
    return site.value?.logo ? __('Empty: the site logo.') : __('Empty: the site icon and title. The site logo is used once you set one.');
  }

  return '';
}

function setLength(key: string, value: string): void {
  if (!/^(0|\d*\.?\d+(px|rem|em|%|vw))$/.test(value.trim())) {
    errors.value[key] = __('Use a CSS length such as 72rem or 1200px.');

    return;
  }

  delete errors.value[key];
  store.setLayout(key, value.trim());
}

function setText(option: LayoutOption, value: string): void {
  const clean = value.trim();

  if (option.type === 'url' && clean !== '' && !/^(https?:\/\/|\/)/.test(clean)) {
    errors.value[option.key] = __('Enter a valid URL, including https://.');

    return;
  }

  delete errors.value[option.key];
  store.setLayout(option.key, clean);
}
</script>

<template>
  <div v-if="store.values" class="ag:flex ag:flex-col ag:gap-5" data-ag-panel="layout">
    <section v-for="section in sections" :key="section.id" :aria-labelledby="`ag-layout-${section.id}`">
      <h3 :id="`ag-layout-${section.id}`" class="ag:mb-1 ag:text-xs ag:font-semibold ag:uppercase ag:tracking-wider ag:text-muted">{{ section.label }}</h3>
      <div class="ag:flex ag:flex-col ag:divide-y ag:divide-border">
        <div v-for="option in section.options" :key="option.key" class="ag:flex ag:flex-col ag:gap-1.5 ag:py-3">
          <!-- AgSwitch only names itself for assistive technology: the field shows the label beside it. -->
          <AgFormField v-if="option.type === 'toggle'" :label="option.label" inline>
            <AgSwitch :model-value="Boolean(store.values.layout[option.key])" @update:model-value="store.setLayout(option.key, $event)" />
          </AgFormField>
          <template v-else>
            <span class="ag:text-sm ag:text-text">{{ option.label }}</span>
            <AgSelect v-if="option.type === 'select'" :model-value="String(store.values.layout[option.key] ?? option.default)" :options="optionList(option.options)" size="sm" :aria-label="option.label" @update:model-value="store.setLayout(option.key, $event)" />
            <div v-else-if="option.type === 'length'" class="ag:w-40">
              <AgInput :model-value="String(store.values.layout[option.key] ?? option.default)" size="sm" :aria-label="option.label" @change="setLength(option.key, ($event.target as HTMLInputElement).value)" />
            </div>
            <AgInput
              v-else-if="option.type === 'text' || option.type === 'url'"
              :model-value="String(store.values.layout[option.key] ?? option.default ?? '')"
              :type="option.type === 'url' ? 'url' : 'text'"
              size="sm"
              :placeholder="placeholder(option.key)"
              :aria-label="option.label"
              @change="setText(option, ($event.target as HTMLInputElement).value)"
            />
            <MediaControl
              v-else-if="option.type === 'media'"
              :model-value="Number(store.values.layout[option.key] ?? 0)"
              :hint="mediaHint(option.key)"
              :fallback="option.key === 'canvas_logo' ? site?.logo : ''"
              @update:model-value="store.setLayout(option.key, $event)"
            />
            <p v-if="errors[option.key]" class="ag:text-xs ag:text-danger" role="alert">{{ errors[option.key] }}</p>
          </template>
        </div>
      </div>
    </section>
  </div>
</template>
