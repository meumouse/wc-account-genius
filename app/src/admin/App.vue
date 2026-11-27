<script setup lang="ts">
import { computed, onMounted } from 'vue';
import { RouterView, useRoute, useRouter } from 'vue-router';
import AgButton from '@/shared/ui/AgButton.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import AgToastStack from '@/shared/ui/AgToastStack.vue';
import PageHeader from './ui/PageHeader.vue';
import SectionTabs from './ui/SectionTabs.vue';
import SettingsActionBar from './ui/SettingsActionBar.vue';
import SettingsPanel from './ui/SettingsPanel.vue';
import { provideSettingsScreen } from './composables/useSettingsScreen';
import { __ } from '@/shared/i18n';
import { useAppStore } from './stores/app';
import { screens } from './router';

const store = useAppStore();
const route = useRoute();
const router = useRouter();
const settings = provideSettingsScreen();

const tabs = computed(() => screens.map((screen) => ({ id: screen.name, label: screen.label(), to: screen.path, icon: screen.icon })));
const activeId = computed(() => String(route.matched[0]?.name ?? route.name ?? ''));
const screen = computed(() => screens.find((item) => item.name === activeId.value) ?? null);
const wide = computed(() => route.meta.wide === true);

// Leaving a screen drops its drafts: ask first, like the browser does for a closing tab.
router.beforeEach((to, from) => {
  if (to.path === from.path || !settings.dirty.value) {
    return true;
  }

  return window.confirm(__('You have unsaved changes. Leave this screen and discard them?', 'wc-account-genius'));
});

window.addEventListener('beforeunload', (event) => {
  if (settings.dirty.value) {
    event.preventDefault();
  }
});

onMounted(() => store.load());
</script>

<template>
  <div class="ag:@container">
    <div :class="['ag:mx-auto ag:flex ag:flex-col ag:gap-8 ag:pr-5 ag:pb-10', wide ? 'ag:max-w-[110rem]' : 'ag:max-w-6xl']">
      <PageHeader
        :title="screen?.label() ?? __('Components', 'wc-account-genius')"
        :description="screen?.description() ?? __('Internal catalog of the customer panel components.', 'wc-account-genius')"
      >
        <template v-if="store.bootstrap?.version" #meta>
          <span class="ag:rounded-full ag:bg-shell-100 ag:px-2 ag:py-0.5 ag:tracking-normal ag:normal-case ag:text-shell-600">v{{ store.bootstrap.version }}</span>
        </template>
        <template v-if="store.bootstrap?.environment.my_account_url" #actions>
          <AgButton variant="outline" icon-end="arrow-up-right" :href="store.bootstrap.environment.my_account_url" target="_blank">
            {{ __('View customer panel', 'wc-account-genius') }}
          </AgButton>
        </template>
      </PageHeader>

      <div class="ag:flex ag:flex-col ag:gap-4">
        <SectionTabs :tabs="tabs" :active-id="activeId" :label="__('Account Genius settings', 'wc-account-genius')" />

        <AgNotice v-if="store.license?.notice && route.name !== 'license'" tone="warning">
          {{ store.license.notice.message }}
          <a :href="store.license.notice.link_url" class="ag:ml-1 ag:font-medium ag:text-primary ag:underline">{{ store.license.notice.link_text }}</a>
        </AgNotice>

        <AgNotice v-if="store.error" tone="error" :title="__('Could not load the settings', 'wc-account-genius')">{{ store.error }}</AgNotice>
      </div>

      <SettingsPanel v-if="store.loading">
        <div class="ag:grid ag:gap-6">
          <AgSkeleton height="2rem" width="40%" />
          <AgSkeleton height="6rem" rounded="card" />
          <AgSkeleton height="6rem" rounded="card" />
          <AgSkeleton height="6rem" rounded="card" />
        </div>
      </SettingsPanel>

      <!-- Wide screens (the appearance editor) lay out their own panels. -->
      <RouterView v-else-if="store.bootstrap && wide" />

      <SettingsPanel v-else-if="store.bootstrap">
        <RouterView />
        <SettingsActionBar
          v-if="settings.active.value"
          :dirty="settings.dirty.value"
          :saving="settings.saving.value"
          @save="settings.saveAll()"
          @discard="settings.discardAll()"
        />
      </SettingsPanel>
    </div>
  </div>
  <div data-ag-portal />
  <AgToastStack />
</template>
