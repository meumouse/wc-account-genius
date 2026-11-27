<script setup lang="ts">
import { computed } from 'vue';
import { RouterView } from 'vue-router';
import AgNavMenu from '@/shared/ui/AgNavMenu.vue';
import AgUserCard from '@/shared/ui/AgUserCard.vue';
import AnnouncementBanner from './AnnouncementBanner.vue';
import MobileNav from './MobileNav.vue';
import { __ } from '@/shared/i18n';
import { useNavigation } from '../composables/useNavigation';
import { usePageTrail } from '../composables/usePageTrail';
import { useSession } from '../stores/session';

/**
 * Navigation + content, arranged by the layout options: sidebar on the left or right, or tabs on top.
 */
const session = useSession();
const { tree, activeId, showIcons } = useNavigation();

usePageTrail();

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
    :class="['ag:grid ag:gap-6', grid, session.layout.mobile_nav === 'bottom_bar' ? 'ag:pb-20 ag:@3xl:pb-0' : '']"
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
          :show-icons="showIcons"
          :label="__('Account', 'wc-account-genius')"
        />
      </div>
    </aside>

    <MobileNav />

    <main class="ag:flex ag:min-w-0 ag:flex-col ag:gap-6" data-ag-region="content">
      <AnnouncementBanner />
      <RouterView />
    </main>
  </div>
</template>
