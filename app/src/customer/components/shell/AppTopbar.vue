<script setup lang="ts">
import { computed, inject } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import { pageBarKey } from '@/shared/ui/pageBar';
import ColorSchemeToggle from './ColorSchemeToggle.vue';
import NotificationBell from './NotificationBell.vue';
import SearchPalette from './SearchPalette.vue';
import StoreBrand from './StoreBrand.vue';
import UserMenu from './UserMenu.vue';
import { useMediaQuery } from '@/shared/composables/useMediaQuery';
import { __, _n, sprintf } from '@/shared/i18n';
import { useSession } from '../../stores/session';

/**
 * Top bar of the Canvas dashboard: the navigation button (collapses the sidebar on large screens,
 * opens the drawer on smaller ones), the brand on small screens, the search (Ctrl K), the store link,
 * the cart, the light/dark switch, the notifications and the account menu. Sticky, below the
 * WordPress toolbar when it shows; below 768px only while `topbar_sticky_mobile` is on (otherwise it
 * scrolls away with the page).
 *
 * Phone app layout (the page bar is active): a navigation bar like a native app's. "Back" on deeper
 * pages, the brand on the others, the page title once the page's own title scrolls under the bar,
 * then the search and the notifications; the rest lives in the "More" sheet of the tab bar.
 */
defineProps<{ navigationOpen: boolean }>();

defineEmits<{ 'toggle-navigation': [] }>();

const session = useSession();
const wide = useMediaQuery('(min-width: 768px)');
const general = computed(() => session.settings('general') as { search?: boolean; notifications?: boolean });
const cartCount = computed(() => session.boot.cart?.count ?? 0);
/** Phones (the viewport: the Canvas shell owns it) let the bar scroll away when the merchant turns it off. */
const position = computed(() => (session.layout.topbar_sticky_mobile === false ? 'ag:sticky ag:max-md:static' : 'ag:sticky'));

const pageBar = inject(pageBarKey, null);
const app = computed(() => pageBar?.active.value ?? false);
const page = computed(() => pageBar?.state ?? { title: '', back: null, scrolled: false });
</script>

<template>
  <header
    v-if="app"
    :class="position"
    class="ag:top-[var(--wp-admin--admin-bar--height,0px)] ag:z-30 ag:box-content ag:flex ag:h-14 ag:shrink-0 ag:items-center ag:gap-2 ag:border-b ag:border-(--ag-topbar-border) ag:bg-(--ag-topbar-bg) ag:pl-2 ag:pr-3 ag:pt-[env(safe-area-inset-top)] ag:text-(--ag-topbar-text)"
    data-ag-component="topbar"
    data-ag-variant="app"
    data-ag-theme-color
  >
    <AgIconButton v-if="page.back" icon="chevron-left" variant="ghost" class="ag:shrink-0" :label="__('Back')" data-ag-action="back" @click="page.back?.()" />

    <div class="ag:relative ag:flex ag:h-full ag:min-w-0 ag:flex-1 ag:items-center ag:px-2">
      <span
        v-if="!page.back"
        :class="['ag:flex ag:min-w-0 ag:transition-opacity ag:duration-(--ag-duration)', page.scrolled && page.title ? 'ag:pointer-events-none ag:opacity-0' : '']"
        :inert="(page.scrolled && Boolean(page.title)) || undefined"
      >
        <StoreBrand />
      </span>
      <!-- The page's own h1 names it for assistive technology; this is its visual echo. -->
      <p
        aria-hidden="true"
        :class="[
          'ag:absolute ag:inset-x-2 ag:truncate ag:text-base ag:font-semibold ag:transition-[opacity,translate] ag:duration-(--ag-duration)',
          page.scrolled && page.title ? 'ag:translate-y-0 ag:opacity-100' : 'ag:pointer-events-none ag:translate-y-1 ag:opacity-0',
        ]"
        data-ag-component="topbar-title"
      >
        {{ page.title }}
      </p>
    </div>

    <SearchPalette v-if="general.search !== false" compact />
    <NotificationBell v-if="general.notifications !== false" />
  </header>

  <header
    v-else
    :class="position"
    class="ag:top-[var(--wp-admin--admin-bar--height,0px)] ag:z-30 ag:flex ag:h-16 ag:shrink-0 ag:items-center ag:gap-2 ag:border-b ag:border-(--ag-topbar-border) ag:bg-(--ag-topbar-bg) ag:px-3 ag:text-(--ag-topbar-text) ag:sm:gap-4 ag:sm:px-4 ag:lg:h-[4.75rem] ag:lg:px-6"
    data-ag-component="topbar"
    data-ag-theme-color
  >
    <AgIconButton
      icon="menu"
      variant="outline"
      class="ag:max-sm:size-10"
      :label="__('Show or hide the navigation')"
      :aria-expanded="navigationOpen"
      data-ag-action="toggle-navigation"
      @click="$emit('toggle-navigation')"
    />
    <span class="ag:contents ag:lg:hidden ag:max-[419px]:hidden"><StoreBrand :compact="!wide" class="ag:max-w-[40vw]" /></span>

    <div class="ag:flex ag:min-w-0 ag:flex-1 ag:items-center ag:justify-end ag:md:justify-start">
      <SearchPalette v-if="general.search !== false" :compact="!wide" />
    </div>

    <div class="ag:flex ag:shrink-0 ag:items-center ag:gap-1 ag:sm:gap-3">
      <!-- Components set their own display: the wrappers decide which version shows. -->
      <template v-if="session.layout.show_store_link">
        <span class="ag:hidden ag:lg:contents">
          <AgButton :href="session.boot.urls.shop" variant="ghost" size="sm" icon="store">{{ __('Back to store') }}</AgButton>
        </span>
        <span class="ag:contents ag:lg:hidden">
          <AgIconButton :href="session.boot.urls.shop" icon="store" variant="outline" round class="ag:max-sm:size-10" :label="__('Back to store')" />
        </span>
      </template>
      <span v-if="session.layout.topbar_cart !== false && session.boot.urls.cart" class="ag:relative ag:inline-flex">
        <AgIconButton :href="session.boot.urls.cart" icon="cart" variant="outline" round class="ag:max-sm:size-10" :label="cartCount ? sprintf(_n('Cart: %d item', 'Cart: %d items', cartCount), cartCount) : __('Cart')" />
        <span v-if="cartCount" aria-hidden="true" class="ag:pointer-events-none ag:absolute ag:-right-1 ag:-top-1 ag:flex ag:h-4.5 ag:min-w-4.5 ag:items-center ag:justify-center ag:rounded-full ag:bg-primary ag:px-1 ag:text-[10px] ag:font-semibold ag:text-primary-contrast">{{ cartCount > 99 ? '99+' : cartCount }}</span>
      </span>
      <ColorSchemeToggle v-if="session.layout.topbar_theme_toggle" class="ag:max-sm:size-10" />
      <NotificationBell v-if="general.notifications !== false" />
      <UserMenu />
    </div>
  </header>
</template>
