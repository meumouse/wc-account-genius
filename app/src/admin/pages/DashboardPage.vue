<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import ModuleSettingsCard from '../components/ModuleSettingsCard.vue';
import { adminApi } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { optionList } from '@/shared/tokens';
import { __ } from '@/shared/i18n';

const toasts = useToasts();
const loading = ref(true);
const saving = ref(false);
const available = ref<{ value: string; label: string }[]>([]);
/** Every widget in display order, with its visibility. */
const widgets = ref<{ id: string; label: string; enabled: boolean }[]>([]);
const saved = ref('');

const dirty = computed(() => JSON.stringify(widgets.value) !== saved.value);

onMounted(async () => {
  try {
    const appearance = await adminApi.appearance();
    const option = appearance.layout.find((item) => item.key === 'dashboard_widgets');
    const enabled = (appearance.values.layout.dashboard_widgets as string[] | undefined) ?? [];

    available.value = option ? optionList(option.options) : [];
    widgets.value = [
      ...enabled.map((id) => ({ id, label: available.value.find((item) => item.value === id)?.label ?? id, enabled: true })),
      ...available.value.filter((item) => !enabled.includes(item.value)).map((item) => ({ id: item.value, label: item.label, enabled: false })),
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

async function save(): Promise<void> {
  saving.value = true;

  try {
    await adminApi.saveAppearance({ layout: { dashboard_widgets: widgets.value.filter((widget) => widget.enabled).map((widget) => widget.id) } });
    saved.value = JSON.stringify(widgets.value);
    toasts.success(__('Dashboard saved.', 'wc-account-genius'));
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <div class="ag:grid ag:gap-6">
    <AgCard :title="__('Widgets', 'wc-account-genius')" :description="__('Choose which blocks the dashboard shows, and their order.', 'wc-account-genius')">
      <div v-if="loading" class="ag:grid ag:gap-2"><AgSkeleton v-for="n in 4" :key="n" height="2.5rem" /></div>
      <ul v-else class="ag:grid ag:gap-2">
        <li v-for="(widget, index) in widgets" :key="widget.id" class="ag:flex ag:items-center ag:gap-3 ag:rounded-control ag:border ag:border-border ag:px-4 ag:py-2">
          <div class="ag:flex-1"><AgCheckbox v-model="widget.enabled" :label="widget.label" /></div>
          <AgIconButton icon="chevron-left" class="ag:rotate-90" :label="__('Move up', 'wc-account-genius')" size="sm" :disabled="index === 0" @click="move(index, index - 1)" />
          <AgIconButton icon="chevron-right" class="ag:rotate-90" :label="__('Move down', 'wc-account-genius')" size="sm" :disabled="index === widgets.length - 1" @click="move(index, index + 1)" />
        </li>
      </ul>
      <template #footer>
        <AgButton :disabled="!dirty" :loading="saving" @click="save">{{ __('Save changes', 'wc-account-genius') }}</AgButton>
      </template>
    </AgCard>

    <ModuleSettingsCard module="dashboard" :title="__('Content', 'wc-account-genius')" :description="__('Texts and shortcuts of the dashboard widgets.', 'wc-account-genius')" />
  </div>
</template>
