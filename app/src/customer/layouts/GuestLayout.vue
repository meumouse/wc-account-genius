<script setup lang="ts">
import { computed } from 'vue';
import { RouterView } from 'vue-router';
import StoreBrand from '../components/shell/StoreBrand.vue';
import { __ } from '@/shared/i18n';
import { useSession } from '../stores/session';

/**
 * Sign in, registration and password recovery.
 *
 * - Canvas, `auth_layout: split` (default): the form on one side, a brand panel (store name, title,
 *   text, optional image) on the other; the panel hides below 1024px.
 * - Canvas, `centered`: a card centered on the page.
 * - Classic: a card inside the theme.
 */
const session = useSession();
const split = computed(() => session.mode === 'canvas' && session.layout.auth_layout !== 'centered');
const title = computed(() => session.layout.auth_title || session.boot.store.name);
const text = computed(() => session.layout.auth_text || __('Track your orders, download your files and manage your account in one place.', 'wc-account-genius'));
</script>

<template>
  <div v-if="split" class="ag:grid ag:min-h-dvh ag:bg-(--ag-card-bg) ag:lg:grid-cols-2" data-ag-layout="guest-split">
    <div class="ag:flex ag:flex-col ag:px-5 ag:py-8 ag:sm:px-10">
      <StoreBrand />
      <div class="ag:mx-auto ag:flex ag:w-full ag:max-w-md ag:flex-1 ag:flex-col ag:justify-center ag:py-10">
        <RouterView />
      </div>
      <a :href="session.boot.urls.shop" class="ag:text-sm ag:text-muted ag:hover:text-text">← {{ __('Back to store', 'wc-account-genius') }}</a>
    </div>
    <aside class="ag:relative ag:hidden ag:overflow-hidden ag:bg-(--ag-auth-panel-bg) ag:text-(--ag-auth-panel-text) ag:lg:flex ag:lg:items-center ag:lg:justify-center" data-ag-component="auth-panel">
      <!-- Decorative grid. -->
      <svg aria-hidden="true" class="ag:absolute ag:inset-0 ag:size-full ag:opacity-15">
        <defs>
          <pattern id="ag-auth-grid" width="48" height="48" patternUnits="userSpaceOnUse">
            <path d="M48 0H0V48" fill="none" stroke="currentColor" stroke-width="1" />
          </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#ag-auth-grid)" />
      </svg>
      <div class="ag:relative ag:flex ag:max-w-md ag:flex-col ag:items-center ag:gap-6 ag:px-10 ag:text-center">
        <img v-if="session.boot.store.auth_image" :src="session.boot.store.auth_image" alt="" class="ag:max-h-72 ag:w-auto ag:rounded-(--ag-card-radius) ag:object-contain" />
        <h2 class="ag:text-3xl ag:font-semibold ag:leading-tight">{{ title }}</h2>
        <p class="ag:text-base ag:opacity-85">{{ text }}</p>
      </div>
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
