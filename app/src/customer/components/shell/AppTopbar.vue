<script setup lang="ts">
import { computed } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import StoreBrand from './StoreBrand.vue';
import UserMenu from './UserMenu.vue';
import { __ } from '@/shared/i18n';
import { useColorScheme } from '../../composables/useColorScheme';
import { useSession } from '../../stores/session';

/**
 * Top bar of the Canvas dashboard: the navigation button (collapses the sidebar on large screens,
 * opens the drawer on smaller ones), the brand on small screens, extra tools (`#tools`: search,
 * notifications), the store link, the light/dark switch and the account menu. Sticky, below the
 * WordPress toolbar when it shows.
 */
defineProps<{ navigationOpen: boolean }>();

defineEmits<{ 'toggle-navigation': [] }>();

const session = useSession();
const { scheme, cycle } = useColorScheme();

const schemeIcon = computed(() => ({ light: 'sun', dark: 'moon', auto: 'contrast' })[scheme.value]);
const schemeLabel = computed(
  () =>
    ({
      light: __('Light theme (switch to dark)', 'wc-account-genius'),
      dark: __('Dark theme (switch to automatic)', 'wc-account-genius'),
      auto: __('Automatic theme (switch to light)', 'wc-account-genius'),
    })[scheme.value],
);
</script>

<template>
  <header
    class="ag:sticky ag:top-[var(--wp-admin--admin-bar--height,0px)] ag:z-30 ag:flex ag:h-16 ag:shrink-0 ag:items-center ag:gap-2 ag:border-b ag:border-(--ag-topbar-border) ag:bg-(--ag-topbar-bg) ag:px-3 ag:text-(--ag-topbar-text) ag:sm:gap-3 ag:sm:px-4 ag:lg:px-6"
    data-ag-component="topbar"
  >
    <AgIconButton
      icon="menu"
      variant="outline"
      :label="__('Show or hide the navigation', 'wc-account-genius')"
      :aria-expanded="navigationOpen"
      @click="$emit('toggle-navigation')"
    />
    <span class="ag:contents ag:lg:hidden"><StoreBrand class="ag:max-w-[40vw]" /></span>

    <div class="ag:flex ag:min-w-0 ag:flex-1 ag:items-center"><slot name="search" /></div>

    <div class="ag:flex ag:shrink-0 ag:items-center ag:gap-1 ag:sm:gap-2">
      <!-- Components set their own display: the wrappers decide which version shows. -->
      <template v-if="session.layout.show_store_link">
        <span class="ag:hidden ag:md:contents">
          <AgButton :href="session.boot.urls.shop" variant="ghost" size="sm" icon="store">{{ __('Back to store', 'wc-account-genius') }}</AgButton>
        </span>
        <span class="ag:contents ag:md:hidden">
          <AgIconButton :href="session.boot.urls.shop" icon="store" :label="__('Back to store', 'wc-account-genius')" />
        </span>
      </template>
      <AgIconButton v-if="session.layout.topbar_theme_toggle" :icon="schemeIcon" :label="schemeLabel" @click="cycle" />
      <slot name="tools" />
      <UserMenu />
    </div>
  </header>
</template>
