<script setup lang="ts">
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import ViewSections from '../components/ViewSections.vue';
import ViewState from '../components/ViewState.vue';
import { client } from '../api';
import { useResource } from '@/shared/composables/useResource';
import type { ViewManifest } from '@/shared/nodes/types';

/**
 * A screen an add-on described in PHP (`Ui\Screens`): the title and the nodes its callback builds
 * for the customer (GET /customer/screens/{id}), drawn with the panel's components. `value` is the
 * endpoint value of the URL (/loyalty/42/ → 42).
 */
const props = defineProps<{ id: string; value?: string }>();

interface ScreenData {
  id: string;
  title: string;
  description: string;
  ui: ViewManifest | null;
}

const { data, loading, error, reload } = useResource(
  () => client.request<ScreenData>('GET', `customer/screens/${encodeURIComponent(props.id)}${props.value ? `?value=${encodeURIComponent(props.value)}` : ''}`),
  [() => props.id, () => props.value],
);
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" :data-ag-view="`screen-${id}`">
    <AgPageHeader :title="data?.title ?? ''" :description="data?.description ?? ''" />
    <ViewState :loading="loading" :error="error" :lines="3" @retry="reload">
      <ViewSections v-if="data" :view="`screen-${id}`" :manifest="data.ui" :data="data" @reload="reload">
        <template #layout="{ area }">
          <div class="ag:flex ag:flex-col ag:gap-6"><component :is="area('main')" /></div>
        </template>
      </ViewSections>
    </ViewState>
  </div>
</template>
