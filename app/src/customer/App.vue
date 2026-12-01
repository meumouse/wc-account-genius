<script setup lang="ts">
import { computed, onMounted, watchEffect } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import CanvasAppLayout from './layouts/CanvasAppLayout.vue';
import CanvasLayout from './layouts/CanvasLayout.vue';
import ClassicLayout from './layouts/ClassicLayout.vue';
import GuestLayout from './layouts/GuestLayout.vue';
import AgToastStack from '@/shared/ui/AgToastStack.vue';
import { setToastTimeout, useToasts } from '@/shared/composables/useToasts';
import { useSession } from './stores/session';
import { useMediaQuery } from '@/shared/composables/useMediaQuery';
import { PHONE_QUERY, useTabBar } from './composables/useTabBar';
import { useViewTransitions } from './composables/useViewTransitions';
import { useThemeColor } from './composables/useThemeColor';

const session = useSession();
const toasts = useToasts();
const route = useRoute();
const router = useRouter();

/** Guest screens (the preview shows them next to the customer screens). */
const guest = computed(() => !session.user || route.name === 'login' || route.name === 'lost-password');

const layout = computed(() => {
  if (guest.value) {
    return GuestLayout;
  }

  if (session.mode === 'canvas') {
    return session.layout.canvas_shell === 'simple' ? CanvasLayout : CanvasAppLayout;
  }

  return ClassicLayout;
});

// Canvas owns the document: the phone's browser bar takes the panel's top color.
useThemeColor(() => session.mode === 'canvas', layout);

/** Bottom toasts clear the phone tab bar. */
const raised = useTabBar().enabled;

// On phones the screens of the panel cross-fade like an app's (every layout).
const phone = useMediaQuery(PHONE_QUERY);

useViewTransitions(computed(() => phone.value && Boolean(session.user)));

watchEffect(() => setToastTimeout(Number(session.layout.toast_duration ?? 5000)));

// WooCommerce notices queued for this page (after "order again", a payment, a redirect…).
onMounted(() => {
  session.boot.notices.forEach((notice) => toasts.show(notice.tone, notice.message));

  // A notice carried by a redirect (`?ag_notice=`, see Notices::url() in PHP) shows once. Through the
  // router, after its first navigation: it would put the argument back otherwise.
  void router.isReady().then(() => {
    if (route.query.ag_notice !== undefined) {
      const query = { ...route.query };

      delete query.ag_notice;
      void router.replace({ query, hash: route.hash });
    }
  });
});
</script>

<template>
  <!-- The panel adapts to the width it gets (a narrow theme column or the whole screen) through
       container queries; overlays render in the portal, outside the container, which would otherwise
       become their containing block. -->
  <div class="ag:@container">
    <component :is="layout" />
  </div>
  <div data-ag-portal />
  <AgToastStack :position="session.layout.toast_position" :variant="session.layout.toast_style" :raised="raised" />
</template>
