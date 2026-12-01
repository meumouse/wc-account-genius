<script setup lang="ts">
import { computed, onMounted } from 'vue';
import { RouterView, useRoute, useRouter } from 'vue-router';
import AgButton from '@/shared/ui/AgButton.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import PageHeader from './ui/PageHeader.vue';
import SectionTabs from './ui/SectionTabs.vue';
import SettingsActionBar from './ui/SettingsActionBar.vue';
import SettingsPanel from './ui/SettingsPanel.vue';
import AgToastStack from '@/shared/ui/AgToastStack.vue';
import { useFullscreen, useFullscreenLayer } from './composables/useFullscreen';
import { provideSettingsScreen } from './composables/useSettingsScreen';
import { useSettingFocus } from './composables/useQueryState';
import { __ } from '@/shared/i18n';
import { useAppStore } from './stores/app';
import { pageScreens, screens } from './router';
import { currentPage } from './screen';

const store = useAppStore();
const route = useRoute();
const router = useRouter();
const settings = provideSettingsScreen();

// `field=<key>` in the URL jumps to that setting, on any screen or in the open feature dialog.
useSettingFocus(() => document.getElementById('ag-admin'));

const tabs = computed(() => screens.map((screen) => ({ id: screen.name, label: screen.label(), to: screen.path, icon: screen.icon })));
const activeId = computed(() => String(route.matched[0]?.name ?? route.name ?? ''));
const wide = computed(() => route.meta.wide === true);

// Fullscreen applies to the wide editors only: leaving one for another screen brings wp-admin back.
const { enabled: fullscreenEnabled } = useFullscreen();
const fullscreen = computed(() => wide.value && fullscreenEnabled.value && !store.loading && !!store.bootstrap);

useFullscreenLayer(document.getElementById('ag-admin'), fullscreen);

/** Header of each menu screen: Settings (with its section tabs), Tools and License. */
const header = computed(() =>
  currentPage === 'settings'
    ? {
        title: __('Settings'),
        description: __('Configure the customer panel that replaces the WooCommerce My Account page: how it renders, its navigation, dashboard, appearance and icons.'),
      }
    : { title: pageScreens[currentPage].label(), description: pageScreens[currentPage].description?.() ?? '' },
);

// Leaving a section drops its drafts: ask first, like the browser does for a closing tab. Query changes
// (a dialog, an editor panel) stay on the section.
router.beforeEach((to, from) => {
  if (to.path === from.path || !settings.dirty.value) {
    return true;
  }

  return window.confirm(__('You have unsaved changes. Leave this screen and discard them?'));
});

window.addEventListener('beforeunload', (event) => {
  if (settings.dirty.value) {
    event.preventDefault();
  }
});

onMounted(() => store.load());
</script>

<template>
  <div class="ag:@container" :class="fullscreen && 'ag:h-full'">
    <div class="ag:flex ag:w-full ag:flex-col" :class="fullscreen ? 'ag:min-h-full ag:p-3 ag:@5xl:h-full' : 'ag:gap-8 ag:py-6 ag:pr-5'">
      <PageHeader v-if="!fullscreen" :title="header.title" :description="header.description">
        <template v-if="store.bootstrap?.version" #meta>
          <span class="ag:rounded-full ag:bg-shell-100 ag:px-2 ag:py-0.5 ag:tracking-normal ag:normal-case ag:text-shell-600">v{{ store.bootstrap.version }}</span>
        </template>
        <template v-if="store.bootstrap?.environment.my_account_url" #actions>
          <AgButton variant="outline" icon-end="arrow-up-right" :href="store.bootstrap.environment.my_account_url" target="_blank">
            {{ __('View customer panel') }}
          </AgButton>
        </template>
      </PageHeader>

      <AgNotice v-if="!fullscreen && store.license?.notice && currentPage !== 'license'" tone="warning">
        {{ store.license.notice.message }}
        <a :href="store.license.notice.link_url" class="ag:ml-1 ag:font-medium ag:text-primary ag:underline">{{ store.license.notice.link_text }}</a>
      </AgNotice>

      <AgNotice v-if="store.error" tone="error" :title="__('Could not load the settings')">{{ store.error }}</AgNotice>

      <SectionTabs v-if="!fullscreen && currentPage === 'settings'" :tabs="tabs" :active-id="activeId" :label="__('Account Genius settings')" />

      <SettingsPanel v-if="store.loading">
        <div class="ag:grid ag:gap-6">
          <AgSkeleton height="2rem" width="40%" />
          <AgSkeleton height="6rem" rounded="card" />
          <AgSkeleton height="6rem" rounded="card" />
          <AgSkeleton height="6rem" rounded="card" />
        </div>
      </SettingsPanel>

      <!-- Wide sections (the appearance editor) and the License screen lay out their own cards. -->
      <RouterView v-else-if="store.bootstrap && (wide || currentPage === 'license')" :class="fullscreen && 'ag:min-h-0 ag:flex-1'" />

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
  <AgToastStack :title="__('Account Genius')" />
</template>
