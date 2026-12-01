<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { RouterView, useRoute } from 'vue-router';
import AgNavMenu from '@/shared/ui/AgNavMenu.vue';
import AgUserCard from '@/shared/ui/AgUserCard.vue';
import AnnouncementBanner from './AnnouncementBanner.vue';
import MobileNav from './MobileNav.vue';
import AppTabBar from './shell/AppTabBar.vue';
import MoreSheet from './shell/MoreSheet.vue';
import { __ } from '@/shared/i18n';
import { useNavigation } from '../composables/useNavigation';
import { usePageTrail } from '../composables/usePageTrail';
import { FLOATING_TAB_BAR_HEIGHT, useBottomBarOffset, useTabBar } from '../composables/useTabBar';
import { useSession } from '../stores/session';

/**
 * Navigation + content, arranged by the layout options: sidebar on the left or right, or tabs on top.
 * Phones with `mobile_nav: bottom_bar` get a floating tab bar at the end.
 */
const session = useSession();
const { tree, activeId } = useNavigation();

usePageTrail();

const route = useRoute();
const { visible: tabBar } = useTabBar();
const moreOpen = ref(false);
const bottomBar = useBottomBarOffset(tabBar, FLOATING_TAB_BAR_HEIGHT);

watch(() => route.fullPath, () => (moreOpen.value = false));

const position = computed(() => session.layout.nav_position);
const variant = computed(() => (session.layout.nav_style === 'divided' ? 'list' : session.layout.nav_style));

/** Static class names only: Tailwind scans the source and can't see classes built at runtime. */
const grid = computed(() => {
  if (position.value === 'top') {
    return '';
  }

  if (position.value === 'right') {
    return variant.value === 'icons' ? 'ag:@3xl:grid-cols-[minmax(0,1fr)_4.5rem]' : 'ag:@3xl:grid-cols-[minmax(0,1fr)_16rem]';
  }

  return variant.value === 'icons' ? 'ag:@3xl:grid-cols-[4.5rem_minmax(0,1fr)]' : 'ag:@3xl:grid-cols-[16rem_minmax(0,1fr)]';
});
</script>

<template>
  <div
    :class="['ag:grid ag:gap-6', grid]"
    :style="{ '--ag-bottom-bar': bottomBar }"
    data-ag-component="panel-shell"
  >
    <aside
      :class="[
        'ag:hidden ag:@3xl:block ag:min-w-0',
        position === 'right' ? 'ag:@3xl:order-2' : '',
      ]"
    >
      <div
        :class="[
          'ag:flex ag:flex-col ag:gap-4 ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-nav-bg) ag:p-3 ag:shadow-(--ag-card-shadow)',
          position === 'top' ? '' : 'ag:@3xl:sticky ag:@3xl:top-6',
        ]"
      >
        <div v-if="session.layout.show_user_card && session.user && position !== 'top'" :class="variant === 'icons' ? 'ag:flex ag:justify-center' : 'ag:border-b ag:border-(--ag-card-border) ag:px-1 ag:pb-3'">
          <AgUserCard :name="session.user.display_name" :email="session.user.email" :avatar="session.user.avatar" :compact="variant === 'icons'" />
        </div>
        <AgNavMenu
          :items="tree"
          :active-id="activeId"
          :orientation="position === 'top' ? 'horizontal' : 'vertical'"
          :variant="variant"
          :label="__('Account')"
        />
      </div>
    </aside>

    <MobileNav />

    <main class="ag:flex ag:min-w-0 ag:flex-col ag:gap-6" data-ag-region="content">
      <AnnouncementBanner />
      <RouterView />
    </main>

    <template v-if="tabBar">
      <AppTabBar floating :more-open="moreOpen" @more="moreOpen = true" />
      <MoreSheet v-model:open="moreOpen" />
    </template>
  </div>
</template>
