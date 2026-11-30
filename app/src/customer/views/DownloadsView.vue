<script setup lang="ts">
import { computed, ref } from 'vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import ItemNodes from '../components/ItemNodes.vue';
import ViewSections from '../components/ViewSections.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';
import { __, _n, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';
import type { Download } from '../types';

/** Downloads grouped by product, with what is left of each file and when it expires; searchable. */
const session = useSession();
const { data, loading, error, reload } = useResource(() => customerApi.downloads());
const search = ref('');

const groups = computed(() => {
  const term = search.value.trim().toLowerCase();
  const map = new Map<string, { key: string; name: string; url: string; files: Download[] }>();

  for (const download of data.value ?? []) {
    if (term && !`${download.product.name} ${download.name}`.toLowerCase().includes(term)) {
      continue;
    }

    const key = `${download.product.id}-${download.product.name}`;
    const group = map.get(key) ?? { key, name: download.product.name, url: download.product.url, files: [] };

    group.files.push(download);
    map.set(key, group);
  }

  return [...map.values()];
});

/** Expired or used up: still listed (WooCommerce lists them), with the reason. */
const unavailable = (download: Download) => download.remaining === 0 || (download.expires !== null && new Date(download.expires.iso).getTime() < Date.now());
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="downloads">
    <AgPageHeader :title="__('Downloads')" />
    <ViewSections view="downloads" :manifest="session.boot.ui?.views.downloads" :data="data" @reload="reload">
      <template #layout="{ area }">
        <ViewState :loading="loading" :error="error" @retry="reload">
          <component :is="area('main')" />
        </ViewState>
      </template>

      <template #list>
        <AgEmptyState v-if="data && data.length === 0" icon="arrow-in-down-square-half" :title="__('No downloads available yet')">
          <AgButton :href="session.boot.urls.shop" size="sm">{{ __('Browse products') }}</AgButton>
        </AgEmptyState>

        <template v-else-if="data">
          <div v-if="data.length > 4" role="search">
            <AgInput v-model="search" type="search" icon="search" size="sm" :placeholder="__('Search downloads')" :aria-label="__('Search downloads')" />
          </div>

          <AgEmptyState v-if="groups.length === 0" icon="search" :title="__('No downloads match your search')" />

          <AgCard v-for="group in groups" :key="group.key" :title="group.name" data-ag-component="download-group">
            <template v-if="group.url" #actions>
              <AgButton :href="group.url" variant="ghost" size="sm" icon-end="arrow-up-right">{{ __('Product page') }}</AgButton>
            </template>
            <ul class="ag:flex ag:flex-col ag:divide-y ag:divide-border">
              <li v-for="file in group.files" :key="file.id + file.order_id" class="ag:flex ag:flex-wrap ag:items-center ag:gap-3 ag:py-3 ag:first:pt-0 ag:last:pb-0">
                <span class="ag:flex ag:size-10 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-control ag:bg-primary/10 ag:text-primary">
                  <AgIcon icon="file" :size="20" />
                </span>
                <div class="ag:min-w-0 ag:flex-1">
                  <p class="ag:truncate ag:text-sm ag:font-medium ag:text-text">{{ file.name }}</p>
                  <p class="ag:mt-0.5 ag:flex ag:flex-wrap ag:items-center ag:gap-x-3 ag:gap-y-1 ag:text-xs ag:text-muted">
                    <span>{{ file.remaining === null ? __('Unlimited downloads') : sprintf(_n('%d download left', '%d downloads left', file.remaining), file.remaining) }}</span>
                    <span>{{ file.expires ? sprintf(__('Expires on %s'), file.expires.formatted) : __('Never expires') }}</span>
                  </p>
                </div>
                <ItemNodes :payload="file.ui?.actions" @reload="reload" />
                <AgBadge v-if="unavailable(file)" tone="danger">{{ __('Unavailable') }}</AgBadge>
                <AgButton v-else :href="file.url" size="sm" icon="arrow-in-down-square-half">{{ __('Download') }}</AgButton>
              </li>
            </ul>
          </AgCard>
        </template>
      </template>
    </ViewSections>
  </div>
</template>
