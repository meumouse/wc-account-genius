<script setup lang="ts">
import { computed } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import NotificationBell from './NotificationBell.vue';
import SearchPalette from './SearchPalette.vue';
import StoreBrand from './StoreBrand.vue';
import UserMenu from './UserMenu.vue';
import { useMediaQuery } from '@/shared/composables/useMediaQuery';
import { __, _n, sprintf } from '@/shared/i18n';
import { useColorScheme } from '../../composables/useColorScheme';
import { useSession } from '../../stores/session';

/**
 * Top bar of the Canvas dashboard: the navigation button (collapses the sidebar on large screens,
 * opens the drawer on smaller ones), the brand on small screens, the search (Ctrl K), the store link,
 * the cart, the light/dark switch, the notifications and the account menu. Sticky, below the
 * WordPress toolbar when it shows.
 */
defineProps<{ navigationOpen: boolean }>();

defineEmits<{ 'toggle-navigation': [] }>();

const session = useSession();
const { scheme, cycle } = useColorScheme();
const wide = useMediaQuery('(min-width: 768px)');
const general = computed(() => session.settings('general') as { search?: boolean; notifications?: boolean });
const cartCount = computed(() => session.boot.cart?.count ?? 0);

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
    class="ag:sticky ag:top-[var(--wp-admin--admin-bar--height,0px)] ag:z-30 ag:flex ag:h-16 ag:shrink-0 ag:items-center ag:gap-2 ag:border-b ag:border-(--ag-topbar-border) ag:bg-(--ag-topbar-bg) ag:px-3 ag:text-(--ag-topbar-text) ag:sm:gap-4 ag:sm:px-4 ag:lg:h-[4.75rem] ag:lg:px-6"
    data-ag-component="topbar"
  >
    <AgIconButton
      icon="menu"
      variant="outline"
      class="ag:max-sm:size-10"
      :label="__('Show or hide the navigation', 'wc-account-genius')"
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
          <AgButton :href="session.boot.urls.shop" variant="ghost" size="sm" icon="store">{{ __('Back to store', 'wc-account-genius') }}</AgButton>
        </span>
        <span class="ag:contents ag:lg:hidden">
          <AgIconButton :href="session.boot.urls.shop" icon="store" variant="outline" round class="ag:max-sm:size-10" :label="__('Back to store', 'wc-account-genius')" />
        </span>
      </template>
      <span v-if="session.layout.topbar_cart !== false && session.boot.urls.cart" class="ag:relative ag:inline-flex">
        <AgIconButton :href="session.boot.urls.cart" icon="cart" variant="outline" round class="ag:max-sm:size-10" :label="cartCount ? sprintf(_n('Cart: %d item', 'Cart: %d items', cartCount, 'wc-account-genius'), cartCount) : __('Cart', 'wc-account-genius')" />
        <span v-if="cartCount" aria-hidden="true" class="ag:pointer-events-none ag:absolute ag:-right-1 ag:-top-1 ag:flex ag:h-4.5 ag:min-w-4.5 ag:items-center ag:justify-center ag:rounded-full ag:bg-primary ag:px-1 ag:text-[10px] ag:font-semibold ag:text-primary-contrast">{{ cartCount > 99 ? '99+' : cartCount }}</span>
      </span>
      <AgIconButton v-if="session.layout.topbar_theme_toggle" :icon="schemeIcon" variant="outline" round class="ag:max-sm:size-10" :label="schemeLabel" data-ag-action="color-scheme" @click="cycle" />
      <NotificationBell v-if="general.notifications !== false" />
      <UserMenu />
    </div>
  </header>
</template>
