<script setup lang="ts">
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgDownloadItem from '@/shared/ui/AgDownloadItem.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';
import { __ } from '@/shared/i18n';
import { useSession } from '../stores/session';

const session = useSession();
const { data, loading, error, reload } = useResource(() => customerApi.downloads());
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="downloads">
    <AgPageHeader :title="__('Downloads', 'wc-account-genius')" />
    <ViewState :loading="loading" :error="error" @retry="reload">
      <AgEmptyState v-if="data && data.length === 0" icon="arrow-in-down-square-half" :title="__('No downloads available yet', 'wc-account-genius')">
        <AgButton :href="session.boot.urls.shop" size="sm">{{ __('Browse products', 'wc-account-genius') }}</AgButton>
      </AgEmptyState>
      <AgCard v-else-if="data">
        <div class="ag:-my-4 ag:divide-y ag:divide-border">
          <AgDownloadItem v-for="download in data" :key="download.id + download.order_id" :download="download" />
        </div>
      </AgCard>
    </ViewState>
  </div>
</template>
