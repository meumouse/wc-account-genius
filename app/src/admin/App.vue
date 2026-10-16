<script setup lang="ts">
import { computed, onMounted } from 'vue';
import { RouterView, useRoute } from 'vue-router';
import AgButton from '@/shared/ui/AgButton.vue';
import AgNavMenu from '@/shared/ui/AgNavMenu.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import AgToastStack from '@/shared/ui/AgToastStack.vue';
import { __ } from '@/shared/i18n';
import { useAppStore } from './stores/app';
import { screens } from './router';

const store = useAppStore();
const route = useRoute();

const items = computed(() =>
  screens.map((screen) => ({ id: screen.name, label: screen.label(), to: screen.path, icon: { source: 'boxicons' as const, name: screen.icon } })),
);
const activeId = computed(() => String(route.matched[0]?.name ?? route.name ?? ''));

onMounted(() => store.load());
</script>

<template>
  <div class="ag:@container">
  <div :class="['ag:mx-auto ag:flex ag:flex-col ag:gap-6 ag:pr-5 ag:pb-10', route.meta.wide ? 'ag:max-w-[110rem]' : 'ag:max-w-6xl']">
    <header class="ag:flex ag:flex-wrap ag:items-center ag:justify-between ag:gap-4">
      <div class="ag:flex ag:items-center ag:gap-3">
        <span class="ag:flex ag:size-10 ag:items-center ag:justify-center ag:rounded-control ag:bg-primary ag:text-lg ag:font-bold ag:text-primary-contrast">AG</span>
        <div>
          <h2 class="ag:text-xl ag:font-semibold ag:leading-tight">{{ __('Account Genius', 'wc-account-genius') }}</h2>
          <p class="ag:text-xs ag:text-muted">{{ __('Customer panel for WooCommerce', 'wc-account-genius') }} · v{{ store.bootstrap?.version }}</p>
        </div>
      </div>
      <AgButton v-if="store.bootstrap?.environment.my_account_url" variant="outline" size="sm" icon-end="arrow-up-right" :href="store.bootstrap.environment.my_account_url" target="_blank">
        {{ __('View customer panel', 'wc-account-genius') }}
      </AgButton>
    </header>

    <AgNavMenu :items="items" :active-id="activeId" orientation="horizontal" variant="pills" :label="__('Account Genius settings', 'wc-account-genius')" />

    <AgNotice v-if="store.license?.notice && route.name !== 'license'" tone="warning">
      {{ store.license.notice.message }}
      <a :href="store.license.notice.link_url" class="ag:ml-1 ag:font-medium ag:text-primary ag:underline">{{ store.license.notice.link_text }}</a>
    </AgNotice>

    <AgNotice v-if="store.error" tone="error" :title="__('Could not load the settings', 'wc-account-genius')">{{ store.error }}</AgNotice>

    <div v-if="store.loading" class="ag:grid ag:gap-4">
      <AgSkeleton height="8rem" rounded="card" />
      <AgSkeleton height="20rem" rounded="card" />
    </div>
    <RouterView v-else-if="store.bootstrap" />
  </div>
  </div>
  <div data-ag-portal />
  <AgToastStack />
</template>
