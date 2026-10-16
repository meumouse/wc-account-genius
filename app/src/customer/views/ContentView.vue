<script setup lang="ts">
import AgCard from '@/shared/ui/AgCard.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';

const props = defineProps<{ id: string }>();

const { data, loading, error, reload } = useResource(() => customerApi.tabContent(props.id), [() => props.id]);
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" :data-ag-view="`tab-${id}`">
    <AgPageHeader v-if="data" :title="data.label" />
    <ViewState :loading="loading" :error="error" :lines="3" @retry="reload">
      <AgCard v-if="data">
        <!-- Merchant content (sanitized on save) with shortcodes rendered by the server; `.ag-raw`
             keeps the theme typography instead of the panel reset. -->
        <div class="ag-raw entry-content" v-html="data.html" />
      </AgCard>
    </ViewState>
  </div>
</template>
