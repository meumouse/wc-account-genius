<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import ModuleSettingsCard from '../components/ModuleSettingsCard.vue';
import SectionCard from '../ui/SectionCard.vue';
import { useScreenForm } from '../composables/useSettingsScreen';
import { adminApi } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { optionList } from '@/shared/tokens';
import { __ } from '@/shared/i18n';

const toasts = useToasts();
const loading = ref(true);
const saving = ref(false);
const available = ref<{ value: string; label: string }[]>([]);
/** Every widget in display order, with its visibility and width. */
const widgets = ref<{ id: string; label: string; enabled: boolean; size: string }[]>([]);
const sizeOptions = ref<{ value: string; label: string }[]>([]);
const saved = ref('');

const dirty = computed(() => JSON.stringify(widgets.value) !== saved.value);

onMounted(async () => {
  try {
    const appearance = await adminApi.appearance();
    const option = appearance.layout.find((item) => item.key === 'dashboard_widgets');
    const enabled = (appearance.values.layout.dashboard_widgets as string[] | undefined) ?? [];
    const sizesOption = appearance.layout.find((item) => item.key === 'dashboard_sizes');
    const sizes = { ...((sizesOption?.default as Record<string, string> | undefined) ?? {}), ...((appearance.values.layout.dashboard_sizes as Record<string, string> | undefined) ?? {}) };
    const sizeOf = (id: string) => sizes[id] ?? 'full';

    available.value = option ? optionList(option.options) : [];
    sizeOptions.value = sizesOption ? optionList(sizesOption.options) : [];
    widgets.value = [
      ...enabled.map((id) => ({ id, label: available.value.find((item) => item.value === id)?.label ?? id, enabled: true, size: sizeOf(id) })),
      ...available.value.filter((item) => !enabled.includes(item.value)).map((item) => ({ id: item.value, label: item.label, enabled: false, size: sizeOf(item.value) })),
    ];
    saved.value = JSON.stringify(widgets.value);
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    loading.value = false;
  }
});

function move(from: number, to: number): void {
  const next = [...widgets.value];
  const [widget] = next.splice(from, 1);

  next.splice(to, 0, widget);
  widgets.value = next;
}

async function save(): Promise<boolean> {
  saving.value = true;

  try {
    await adminApi.saveAppearance({
      layout: {
        dashboard_widgets: widgets.value.filter((widget) => widget.enabled).map((widget) => widget.id),
        dashboard_sizes: Object.fromEntries(widgets.value.map((widget) => [widget.id, widget.size])),
      },
    });
    saved.value = JSON.stringify(widgets.value);

    return true;
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));

    return false;
  } finally {
    saving.value = false;
  }
}

useScreenForm({ dirty, save, discard: () => (widgets.value = JSON.parse(saved.value)) });
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-12">
    <SectionCard plain :title="__('Widgets', 'wc-account-genius')" :description="__('Choose which blocks the dashboard shows, their order and their width. Widths apply on large screens; phones show one block per row.', 'wc-account-genius')">
      <div v-if="loading" class="ag:grid ag:gap-2"><AgSkeleton v-for="n in 4" :key="n" height="3rem" /></div>
      <ul v-else class="ag:grid ag:gap-2 ag:@3xl:max-w-3xl">
        <li v-for="(widget, index) in widgets" :key="widget.id" class="ag:flex ag:items-center ag:gap-3 ag:rounded-lg ag:border ag:border-slate-200 ag:bg-white ag:px-4 ag:py-3">
          <div class="ag:flex-1"><AgCheckbox v-model="widget.enabled" :label="widget.label" /></div>
          <div class="ag:w-40"><AgSelect v-model="widget.size" :options="sizeOptions" size="sm" :aria-label="`${__('Width', 'wc-account-genius')}: ${widget.label}`" :disabled="!widget.enabled" /></div>
          <AgIconButton icon="chevron-left" class="ag:rotate-90" :label="__('Move up', 'wc-account-genius')" size="sm" :disabled="index === 0" @click="move(index, index - 1)" />
          <AgIconButton icon="chevron-right" class="ag:rotate-90" :label="__('Move down', 'wc-account-genius')" size="sm" :disabled="index === widgets.length - 1" @click="move(index, index + 1)" />
        </li>
      </ul>
    </SectionCard>

    <ModuleSettingsCard module="dashboard" :title="__('Content', 'wc-account-genius')" :description="__('Texts and shortcuts of the dashboard widgets.', 'wc-account-genius')" />
  </div>
</template>
