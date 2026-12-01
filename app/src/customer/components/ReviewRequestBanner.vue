<script setup lang="ts">
import { computed, ref } from 'vue';
import AgBanner from '@/shared/ui/AgBanner.vue';
import { _n, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';
import type { ReviewsConfig } from '../types';

/**
 * Dashboard notice while products of the customer's orders wait for a review (Reviews module,
 * "Notice on the dashboard" on): it links to the reviews tab. Dismissing hides it in this browser
 * until a newer order has something to review.
 */
const session = useSession();
const config = computed(() => session.boot.modules.reviews as unknown as ReviewsConfig | undefined);
const pending = computed(() => (config.value?.dashboard_notice ? config.value.pending : 0));
const key = computed(() => `ag-review-notice-${config.value?.latest ?? 0}`);

function readDismissed(): boolean {
  try {
    return window.localStorage.getItem(key.value) === '1';
  } catch {
    return false;
  }
}

const dismissed = ref(readDismissed());

function dismiss(): void {
  dismissed.value = true;

  try {
    window.localStorage.setItem(key.value, '1');
  } catch {
    // Storage blocked: hidden for this page only.
  }
}
</script>

<template>
  <AgBanner
    v-if="pending > 0 && !dismissed"
    tone="info"
    :text="sprintf(_n('You have %d product to review. Tell us how it went!', 'You have %d products to review. Tell us how they went!', pending), pending)"
    :action-label="_n('Review it', 'Review them', pending)"
    :action-url="session.url(session.endpointPath('reviews'))"
    data-ag-component="review-notice"
    @dismiss="dismiss"
  />
</template>
