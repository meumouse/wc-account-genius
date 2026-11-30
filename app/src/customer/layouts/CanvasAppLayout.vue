<script setup lang="ts">
import { computed, provide, ref, watch } from 'vue';
import { RouterView, useRoute } from 'vue-router';
import AgDrawer from '@/shared/ui/AgDrawer.vue';
import { createPageBar, pageBarKey } from '@/shared/ui/pageBar';
import AppSidebar from '../components/shell/AppSidebar.vue';
import AppTopbar from '../components/shell/AppTopbar.vue';
import AnnouncementBanner from '../components/AnnouncementBanner.vue';
import AppTabBar from '../components/shell/AppTabBar.vue';
import MoreSheet from '../components/shell/MoreSheet.vue';
import { useMediaQuery } from '@/shared/composables/useMediaQuery';
import { useTypingFocus } from '@/shared/composables/useTypingFocus';
import { __ } from '@/shared/i18n';
import { usePageTrail } from '../composables/usePageTrail';
import { useTabBar } from '../composables/useTabBar';
import { useViewTransitions } from '../composables/useViewTransitions';
import { useSession } from '../stores/session';

/**
 * Canvas mode, dashboard layout: a sidebar (expanded, or a rail of icons that widens on hover) next to
 * a sticky top bar and the content. Below 1024px the sidebar becomes a drawer opened from the top bar;
 * between 1024px and 1280px it starts as a rail unless the customer chose otherwise. On phones the
 * app layout (`canvas_mobile_nav`) swaps the drawer for a tab bar and a "More" sheet.
 */
const STORAGE_KEY = 'ag-sidebar-collapsed';

const session = useSession();
const route = useRoute();

usePageTrail();

const large = useMediaQuery('(min-width: 1024px)');
const wide = useMediaQuery('(min-width: 1280px)');

function storedCollapsed(): boolean | null {
  try {
    const value = window.localStorage.getItem(STORAGE_KEY);

    return value === null ? null : value === '1';
  } catch {
    return null;
  }
}

const collapsed = ref(storedCollapsed() ?? (session.layout.sidebar_default === 'collapsed' || !wide.value));
const drawerOpen = ref(false);
const moreOpen = ref(false);
const { visible: tabBar } = useTabBar();

/**
 * Height of the tab bar for what sticks to the bottom of the screen (AgActionBar): none while a field
 * has the keyboard, which hides the bar.
 */
const typing = useTypingFocus();
const bottomBar = computed(() => (tabBar.value && !typing.value ? 'calc(4rem + 1px + env(safe-area-inset-bottom))' : '0px'));

// Phone app layout: screens cross-fade like an app's.
useViewTransitions(tabBar);

// Phone app layout: the top bar shows the page title and "Back" (AgPageHeader hands them over).
provide(pageBarKey, createPageBar(tabBar));

const navigationOpen = computed(() => (large.value ? !collapsed.value : drawerOpen.value));

function toggleNavigation(): void {
  if (!large.value) {
    drawerOpen.value = !drawerOpen.value;

    return;
  }

  collapsed.value = !collapsed.value;

  try {
    window.localStorage.setItem(STORAGE_KEY, collapsed.value ? '1' : '0');
  } catch {
    // Storage blocked: the choice lasts for this page.
  }
}

watch(
  () => route.fullPath,
  () => {
    drawerOpen.value = false;
    moreOpen.value = false;
  },
);
watch(large, (value) => value && (drawerOpen.value = false));
watch(tabBar, (value) => (value ? (drawerOpen.value = false) : (moreOpen.value = false)));
</script>

<template>
  <!-- Horizontal safe-area insets: phones in landscape keep the notch off the content. -->
  <div class="ag:flex ag:min-h-dvh ag:bg-background ag:pl-[env(safe-area-inset-left)] ag:pr-[env(safe-area-inset-right)]" :style="{ '--ag-bottom-bar': bottomBar }" data-ag-layout="canvas-app">
    <aside
      v-if="large"
      :aria-label="__('Account navigation')"
      class="ag:relative ag:z-40 ag:shrink-0 ag:transition-[width] ag:duration-(--ag-duration)"
      :style="{ width: collapsed ? 'var(--ag-sidebar-collapsed-width)' : 'var(--ag-sidebar-width)' }"
    >
      <div class="ag:sticky ag:top-[var(--wp-admin--admin-bar--height,0px)] ag:h-[calc(100dvh-var(--wp-admin--admin-bar--height,0px))]">
        <AppSidebar :collapsed="collapsed" :hover-expand="session.layout.sidebar_hover_expand !== false" />
      </div>
    </aside>

    <!-- With the tab bar, the column clears it (and the home indicator) below the footer. -->
    <div :class="['ag:flex ag:min-w-0 ag:flex-1 ag:flex-col', tabBar ? 'ag:pb-[calc(4rem+1px+env(safe-area-inset-bottom))]' : '']">
      <AppTopbar :navigation-open="navigationOpen" @toggle-navigation="toggleNavigation" />

      <main class="ag:flex-1 ag:p-4 ag:md:p-6" data-ag-region="content">
        <div class="ag:@container ag:mx-auto ag:flex ag:w-full ag:flex-col ag:gap-6" :style="{ maxWidth: session.layout.container_width }">
          <AnnouncementBanner />
          <RouterView />
        </div>
      </main>

      <footer v-if="session.layout.canvas_footer_text" class="ag:border-t ag:border-(--ag-topbar-border) ag:px-4 ag:py-4 ag:text-center ag:text-sm ag:text-muted ag:sm:px-6" data-ag-component="footer">
        {{ session.layout.canvas_footer_text }}
      </footer>
    </div>

    <AgDrawer v-if="!large && !tabBar" v-model:open="drawerOpen" :title="__('Account navigation')" hide-header width="min(18rem, 86vw)">
      <template #default="{ close }">
        <AppSidebar in-drawer @close="close" />
      </template>
    </AgDrawer>

    <template v-if="tabBar">
      <AppTabBar :more-open="moreOpen" @more="moreOpen = true" />
      <MoreSheet v-model:open="moreOpen" />
    </template>
  </div>
</template>
