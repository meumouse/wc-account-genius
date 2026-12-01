<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AgCommandPalette, { type CommandGroup } from '@/shared/ui/AgCommandPalette.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import { customerApi } from '../../api';
import { __, sprintf } from '@/shared/i18n';
import { useNavigation } from '../../composables/useNavigation';
import { useSession } from '../../stores/session';
import type { Download, OrderSummary, SubscriptionSummary } from '../../types';

/**
 * Search of the panel: a field-like button (an icon on small screens) and Ctrl K / ⌘K open the
 * command palette. Pages come from the navigation; orders, downloads and (Subscriptions module)
 * subscriptions from GET /customer/search.
 */
withDefaults(defineProps<{ compact?: boolean }>(), { compact: false });

const session = useSession();
const { items } = useNavigation();
const open = ref(false);
const query = ref('');
const loading = ref(false);
const orders = ref<OrderSummary[]>([]);
const downloads = ref<Download[]>([]);
const subscriptions = ref<SubscriptionSummary[]>([]);
const isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);

let timer = 0;
let ticket = 0;

watch(query, (value) => {
  window.clearTimeout(timer);

  const term = value.trim();

  if (term.length < 2) {
    orders.value = [];
    downloads.value = [];
    subscriptions.value = [];
    loading.value = false;

    return;
  }

  loading.value = true;
  timer = window.setTimeout(async () => {
    const current = ++ticket;

    try {
      const result = await customerApi.search(term);

      if (current === ticket) {
        orders.value = result.orders;
        downloads.value = result.downloads;
        subscriptions.value = result.subscriptions ?? [];
      }
    } catch {
      orders.value = [];
      downloads.value = [];
      subscriptions.value = [];
    } finally {
      if (current === ticket) {
        loading.value = false;
      }
    }
  }, 250);
});

const groups = computed<CommandGroup[]>(() => {
  const term = query.value.trim().toLowerCase();
  const pages = items.value
    .filter((item) => item.id !== 'customer-logout' && (!term || item.label.toLowerCase().includes(term)))
    .map((item) => ({ id: `page-${item.id}`, label: item.label, icon: item.icon ?? 'arrow-right', to: item.to, href: item.to ? undefined : item.href }));

  return [
    { label: __('Pages'), items: pages },
    {
      label: __('Orders'),
      items: orders.value.map((order) => ({
        id: `order-${order.id}`,
        label: sprintf(__('Order #%s'), order.number),
        description: `${order.date?.formatted ?? ''} · ${order.status.label} · ${order.total.formatted}`,
        icon: 'cart',
        to: session.endpointPath('view-order', order.id),
      })),
    },
    {
      label: __('Subscriptions'),
      items: subscriptions.value.map((subscription) => ({
        id: `subscription-${subscription.id}`,
        label: sprintf(__('Subscription #%s'), subscription.number),
        description: [subscription.name, subscription.status.label, subscription.recurring].filter(Boolean).join(' · '),
        icon: 'repeat',
        to: session.endpointPath('view-subscription', subscription.id),
      })),
    },
    {
      label: __('Downloads'),
      items: downloads.value.map((download) => ({ id: `download-${download.id}-${download.order_id}`, label: download.name, description: download.product.name, icon: 'arrow-in-down-square-half', href: download.url })),
    },
  ];
});

function onShortcut(event: KeyboardEvent): void {
  if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
    event.preventDefault();
    open.value = !open.value;
  }
}

watch(open, (value) => !value && (query.value = ''));

onMounted(() => window.addEventListener('keydown', onShortcut));
onBeforeUnmount(() => window.removeEventListener('keydown', onShortcut));
</script>

<template>
  <AgIconButton v-if="compact" icon="search" variant="outline" round class="ag:shrink-0 ag:max-sm:size-10" :label="__('Search')" @click="open = true" />
  <button
    v-else
    type="button"
    class="ag:flex ag:h-11 ag:w-full ag:max-w-[27rem] ag:items-center ag:gap-3 ag:rounded-(--ag-input-radius) ag:border ag:border-(--ag-input-border) ag:bg-transparent ag:pl-4 ag:pr-2 ag:text-sm ag:text-muted ag:transition-colors ag:hover:border-primary ag:focus-visible:outline-2 ag:focus-visible:outline-primary"
    aria-keyshortcuts="Control+K Meta+K"
    data-ag-component="search-trigger"
    @click="open = true"
  >
    <AgIcon icon="search" :size="20" />
    <span class="ag:flex-1 ag:truncate ag:text-left">{{ __('Search…') }}</span>
    <kbd class="ag:shrink-0 ag:whitespace-nowrap ag:rounded-(--ag-input-radius) ag:border ag:border-border ag:bg-surface-muted ag:px-2 ag:py-1 ag:font-sans ag:text-xs ag:leading-none ag:text-muted">{{ isMac ? '⌘' : 'Ctrl' }} K</kbd>
  </button>
  <AgCommandPalette v-model:open="open" v-model:query="query" :groups="groups" :loading="loading" />
</template>
