<script setup lang="ts">
import { computed, provide } from 'vue';
import { RouterView } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgLink from '@/shared/ui/AgLink.vue';
import ColorSchemeToggle from '../components/shell/ColorSchemeToggle.vue';
import StoreBrand from '../components/shell/StoreBrand.vue';
import { authPlainKey } from '../components/authFrame';
import { __ } from '@/shared/i18n';
import { useSession } from '../stores/session';

/**
 * Sign in, registration and password recovery.
 *
 * - Canvas, `auth_layout: split` (default): a visual panel on the left (the sign-in image edge to edge,
 *   or the brand panel: site icon (or the store monogram), title and text over a fading grid; hidden
 *   below 1024px) and,
 *   on the right, one column with the brand and the light/dark switch, the form straight on the page
 *   and a footer (store link, copyright).
 * - Canvas, `centered`: a card centered on the page.
 * - Classic: a card inside the theme.
 */
const session = useSession();
const split = computed(() => session.mode === 'canvas' && session.layout.auth_layout !== 'centered');
/** Empty options fall back to the site's title and tagline (Settings → General). */
const title = computed(() => session.layout.auth_title || session.boot.store.name);
const text = computed(() => session.layout.auth_text || session.boot.store.tagline || __('Track your orders, download your files and manage your account in one place.'));
const image = computed(() => session.boot.store.auth_image ?? '');
const icon = computed(() => session.boot.store.icon ?? '');
/** Over a photo, only the merchant's own words show (as a caption). */
const caption = computed(() => Boolean(session.layout.auth_title || session.layout.auth_text));
const initial = computed(() => session.boot.store.name.trim().charAt(0).toUpperCase() || 'A');
const year = new Date().getFullYear();

provide(authPlainKey, split);
</script>

<template>
  <div v-if="split" class="ag:grid ag:min-h-dvh ag:bg-(--ag-card-bg) ag:lg:grid-cols-2" data-ag-layout="guest-split">
    <div class="ag:flex ag:min-h-dvh ag:flex-col ag:px-5 ag:py-6 ag:sm:px-10 ag:sm:py-10">
      <div class="ag:mx-auto ag:flex ag:w-full ag:max-w-md ag:flex-1 ag:flex-col">
        <div class="ag:flex ag:items-center ag:justify-between ag:gap-4">
          <StoreBrand />
          <ColorSchemeToggle v-if="session.layout.topbar_theme_toggle" />
        </div>
        <div class="ag:flex ag:flex-1 ag:flex-col ag:justify-center ag:py-12">
          <RouterView />
        </div>
        <footer class="ag:flex ag:flex-col ag:items-center ag:gap-2 ag:text-center ag:text-xs ag:text-muted">
          <AgLink :href="session.boot.urls.shop" muted>
            <AgIcon icon="chevron-left" :size="16" />
            {{ __('Back to store') }}
          </AgLink>
          <p class="ag:tracking-wide">© {{ session.boot.store.name }} · {{ year }}</p>
        </footer>
      </div>
    </div>

    <aside
      class="ag:relative ag:hidden ag:overflow-hidden ag:bg-(--ag-auth-panel-bg) ag:text-(--ag-auth-panel-text) ag:lg:order-first ag:lg:flex ag:lg:items-center ag:lg:justify-center"
      data-ag-component="auth-panel"
    >
      <template v-if="image">
        <img :src="image" alt="" class="ag:absolute ag:inset-0 ag:size-full ag:object-cover" />
        <div v-if="caption" class="ag:absolute ag:inset-x-0 ag:bottom-0 ag:flex ag:flex-col ag:gap-2 ag:bg-linear-to-t ag:from-black/70 ag:to-transparent ag:p-10 ag:pt-24 ag:text-white">
          <h2 v-if="session.layout.auth_title" class="ag:text-3xl ag:font-semibold ag:leading-tight">{{ session.layout.auth_title }}</h2>
          <p v-if="session.layout.auth_text" class="ag:max-w-md ag:opacity-85">{{ session.layout.auth_text }}</p>
        </div>
      </template>
      <template v-else>
        <!-- Decorative grid, fading towards the edges. -->
        <svg aria-hidden="true" class="ag:absolute ag:inset-0 ag:size-full ag:opacity-10 ag:[mask-image:radial-gradient(ellipse_at_center,black_20%,transparent_75%)]">
          <defs>
            <pattern id="ag-auth-grid" width="48" height="48" patternUnits="userSpaceOnUse">
              <path d="M48 0H0V48" fill="none" stroke="currentColor" stroke-width="1" />
            </pattern>
          </defs>
          <rect width="100%" height="100%" fill="url(#ag-auth-grid)" />
        </svg>
        <div class="ag:relative ag:flex ag:max-w-md ag:flex-col ag:items-center ag:gap-5 ag:px-10 ag:text-center">
          <img v-if="icon" :src="icon" alt="" class="ag:size-14 ag:rounded-2xl ag:object-contain" />
          <span v-else aria-hidden="true" class="ag:flex ag:size-14 ag:items-center ag:justify-center ag:rounded-2xl ag:bg-primary ag:text-2xl ag:font-bold ag:text-primary-contrast">{{ initial }}</span>
          <h2 class="ag:text-3xl ag:font-semibold ag:leading-tight">{{ title }}</h2>
          <p class="ag:text-base ag:opacity-70">{{ text }}</p>
        </div>
      </template>
    </aside>
  </div>

  <div
    v-else
    :class="['ag:flex ag:w-full ag:justify-center ag:px-4', session.mode === 'canvas' ? 'ag:min-h-dvh ag:items-center ag:bg-background ag:py-10' : 'ag:py-6']"
    data-ag-layout="guest"
  >
    <div class="ag:flex ag:w-full ag:max-w-md ag:flex-col ag:gap-4">
      <div v-if="session.mode === 'canvas'" class="ag:flex ag:justify-center"><StoreBrand /></div>
      <RouterView />
    </div>
  </div>
</template>
