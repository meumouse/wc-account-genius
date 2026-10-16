<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import { __ } from '@/shared/i18n';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import { useSession } from '../stores/session';

/**
 * Endpoints rendered by PHP (added by other plugins, "add payment method"): the HTML WooCommerce
 * rendered for this page is moved into the panel (its scripts already ran). Reaching such a path
 * from inside the panel needs a full page load, so the view triggers one.
 */
const session = useSession();
const route = useRoute();
const slot = ref<HTMLElement | null>(null);
const moved = ref(false);
const missing = ref(false);
let content: HTMLElement | null = null;

const item = computed(() => session.navigation.find((entry) => entry.path && route.path.replace(/^\/|\/$/g, '').startsWith(entry.path)));

onMounted(() => {
  content = document.getElementById('ag-server-content');
  const initial = window.accountGeniusCustomer?.serverContent && window.location.pathname === session.url(route.path).replace(/\/?$/, '/');

  if (content && slot.value && (initial || content.dataset.agPath === route.path)) {
    content.dataset.agPath = route.path;
    content.hidden = false;
    slot.value.appendChild(content);
    moved.value = true;

    return;
  }

  // Vue Router records the previous entry in history.state.back: null means this is the page load
  // itself, so nothing was rendered for this path and loading it again would loop.
  if (window.history.state?.back == null) {
    missing.value = true;

    return;
  }

  window.location.assign(session.url(route.fullPath));
});

onBeforeUnmount(() => {
  // Keep the server HTML alive outside the panel (navigating back to this path shows it again).
  if (content && moved.value) {
    content.hidden = true;
    document.getElementById('ag-customer')?.after(content);
  }
});
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="server">
    <AgPageHeader v-if="item" :title="item.label" />
    <AgEmptyState v-if="missing" icon="search" :title="__('Page not found', 'wc-account-genius')" :description="__('This page does not exist in your account.', 'wc-account-genius')">
      <AgButton to="/" size="sm">{{ __('Back to dashboard', 'wc-account-genius') }}</AgButton>
    </AgEmptyState>
    <AgCard v-else>
      <div ref="slot" />
      <AgSkeleton v-if="!moved" :lines="4" />
    </AgCard>
  </div>
</template>
