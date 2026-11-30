<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { RouterView, useRoute } from 'vue-router';
import AgNavMenu from '@/shared/ui/AgNavMenu.vue';
import ClassicBand from '../components/shell/ClassicBand.vue';
import AnnouncementBanner from '../components/AnnouncementBanner.vue';
import MobileNav from '../components/MobileNav.vue';
import AppTabBar from '../components/shell/AppTabBar.vue';
import MoreSheet from '../components/shell/MoreSheet.vue';
import NotificationBell from '../components/shell/NotificationBell.vue';
import SearchPalette from '../components/shell/SearchPalette.vue';
import PanelShell from '../components/PanelShell.vue';
import ProfileSummary from '../components/shell/ProfileSummary.vue';
import { __ } from '@/shared/i18n';
import { useNavigation } from '../composables/useNavigation';
import { usePageTrail } from '../composables/usePageTrail';
import { FLOATING_TAB_BAR_HEIGHT, useBottomBarOffset, useTabBar } from '../composables/useTabBar';
import { useSession } from '../stores/session';

/**
 * Classic mode, inside the theme. "cards" (default): a card with the customer and the navigation next
 * to a card with the page, over an optional full-width band; the navigation card stays in view while
 * the page scrolls (below the WordPress toolbar and the panel sticky offset). "flat" or a top
 * navigation: the navigation and the views straight on the page (`PanelShell`). Everything sizes to
 * the width the theme gives the panel (container queries). In a narrow panel the customer, search,
 * notifications and menu share one compact card (MobileNav); phones with `mobile_nav: bottom_bar` get a
 * floating tab bar at the end of the panel.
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
const general = computed(() => session.settings('general') as { search?: boolean; notifications?: boolean });
const tools = computed(() => general.value.search !== false || general.value.notifications !== false);
const cards = computed(() => session.layout.classic_shell !== 'flat' && position.value !== 'top');
const band = computed(() => session.layout.classic_band ?? 'none');
const variant = computed(() => (session.layout.nav_style === 'icons' ? 'list' : session.layout.nav_style));

/** Static class names only: Tailwind scans the source and can't see classes built at runtime. */
const grid = computed(() => (position.value === 'right' ? 'ag:@3xl:grid-cols-[minmax(0,1fr)_var(--ag-panel-sidebar-width)]' : 'ag:@3xl:grid-cols-[var(--ag-panel-sidebar-width)_minmax(0,1fr)]'));
</script>

<template>
  <div class="ag:relative ag:mx-auto ag:w-full" :style="{ maxWidth: session.layout.container_width, '--ag-bottom-bar': bottomBar }" data-ag-layout="classic">
    <ClassicBand v-if="band !== 'none'" :variant="band" :height="session.layout.classic_band_height || '22rem'" />

    <div
      v-if="cards"
      :class="[
        'ag:relative ag:z-10 ag:grid ag:items-start ag:gap-6',
        band !== 'none' ? 'ag:pt-8 ag:@3xl:pt-12' : 'ag:py-2',
        grid,
      ]"
      data-ag-component="panel-shell"
    >
      <aside
        :aria-label="__('Account navigation')"
        :class="['ag:flex ag:min-w-0 ag:flex-col ag:gap-4 ag:@3xl:sticky ag:@3xl:top-[calc(var(--wp-admin--admin-bar--height,0px)+var(--ag-panel-sticky-offset))]', position === 'right' ? 'ag:@3xl:order-2' : '']"
      >
        <!-- Wide panels only: a narrow one has the compact card of MobileNav. The card doesn't clip
             (the notifications panel opens past its edge); the navigation clips itself to the corners. -->
        <div
          class="ag:hidden ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-nav-bg) ag:shadow-(--ag-panel-shadow) ag:@3xl:block"
          data-ag-component="panel-sidebar"
        >
          <div v-if="tools" class="ag:flex ag:items-center ag:gap-2 ag:border-b ag:border-(--ag-nav-group-divider) ag:px-4 ag:py-3">
            <div class="ag:min-w-0 ag:flex-1"><SearchPalette v-if="general.search !== false" /></div>
            <NotificationBell v-if="general.notifications !== false" :align="position === 'right' ? 'end' : 'start'" />
          </div>
          <div v-if="session.layout.show_user_card" class="ag:px-6 ag:pb-6 ag:pt-8"><ProfileSummary /></div>
          <div
            :class="[
              'ag:overflow-hidden',
              tools || session.layout.show_user_card ? 'ag:rounded-b-[inherit]' : 'ag:rounded-[inherit]',
              variant === 'divided' ? (session.layout.show_user_card ? 'ag:border-t ag:border-(--ag-nav-group-divider)' : '') : 'ag:p-3',
            ]"
          >
            <AgNavMenu :items="tree" :active-id="activeId" :variant="variant" :label="__('Account')" />
          </div>
        </div>
        <MobileNav tools />
      </aside>

      <main
        class="ag:@container ag:min-w-0 ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-panel-content-bg) ag:p-4 ag:shadow-(--ag-panel-shadow) ag:@3xl:p-(--ag-panel-content-padding)"
        data-ag-region="content"
        data-ag-component="panel-content"
      >
        <div class="ag:flex ag:flex-col ag:gap-6">
          <AnnouncementBanner />
          <RouterView />
        </div>
      </main>
    </div>

    <div v-else :class="['ag:relative ag:z-10', band !== 'none' ? 'ag:pt-8 ag:@3xl:pt-12' : 'ag:py-2']">
      <PanelShell />
    </div>

    <!-- PanelShell has its own (flat Classic, simple Canvas). -->
    <template v-if="cards && tabBar">
      <AppTabBar floating :more-open="moreOpen" @more="moreOpen = true" />
      <MoreSheet v-model:open="moreOpen" />
    </template>
  </div>
</template>
