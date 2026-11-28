<script setup lang="ts">
import { computed, onMounted, watchEffect } from 'vue';
import { useRoute } from 'vue-router';
import CanvasAppLayout from './layouts/CanvasAppLayout.vue';
import CanvasLayout from './layouts/CanvasLayout.vue';
import ClassicLayout from './layouts/ClassicLayout.vue';
import GuestLayout from './layouts/GuestLayout.vue';
import AgToastStack from '@/shared/ui/AgToastStack.vue';
import { setToastTimeout, useToasts } from '@/shared/composables/useToasts';
import { useSession } from './stores/session';

const session = useSession();
const toasts = useToasts();
const route = useRoute();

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

/** Bottom toasts clear the phone bottom bar while it shows. */
const raised = computed(() => Boolean(session.user) && session.layout.mobile_nav === 'bottom_bar');

watchEffect(() => setToastTimeout(Number(session.layout.toast_duration ?? 5000)));

// WooCommerce notices queued for this page (after "order again", a payment, a redirect…).
onMounted(() => {
  session.boot.notices.forEach((notice) => toasts.show(notice.tone, notice.message));

  // A notice carried by a redirect (`?ag_notice=`, see Notices::url() in PHP) shows once.
  const url = new URL(window.location.href);

  if (url.searchParams.has('ag_notice')) {
    url.searchParams.delete('ag_notice');
    window.history.replaceState(window.history.state, '', url.toString());
  }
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
