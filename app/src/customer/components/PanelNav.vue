<script setup lang="ts">
import { RouterLink } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import { __ } from '@/shared/i18n';

// Phase 0 placeholder with the default WooCommerce endpoints; phase 5 renders the navigation
// configured in the admin (labels, icons, order, visibility) from the boot payload.
const items = [
  { to: '/', label: __('Dashboard', 'wc-account-genius'), icon: 'home' },
  { to: '/orders/', label: __('Orders', 'wc-account-genius'), icon: 'cart' },
  { to: '/downloads/', label: __('Downloads', 'wc-account-genius'), icon: 'arrow-in-down-square-half' },
  { to: '/edit-address/', label: __('Addresses', 'wc-account-genius'), icon: 'map' },
  { to: '/payment-methods/', label: __('Payment methods', 'wc-account-genius'), icon: 'credit-card' },
  { to: '/edit-account/', label: __('Account details', 'wc-account-genius'), icon: 'user' },
];
</script>

<template>
  <nav :aria-label="__('Account', 'wc-account-genius')" data-ag-component="nav-menu">
    <ul class="ag:flex ag:gap-1 ag:overflow-x-auto ag:md:flex-col">
      <li v-for="item in items" :key="item.to">
        <RouterLink
          :to="item.to"
          class="ag:flex ag:items-center ag:gap-3 ag:whitespace-nowrap ag:rounded-control ag:px-3 ag:py-2 ag:text-sm ag:text-muted ag:transition-colors ag:hover:bg-background ag:hover:text-text"
          exact-active-class="ag:bg-primary/10 ag:text-primary ag:font-medium"
          data-ag-component="nav-item"
        >
          <AgIcon :icon="item.icon" :size="20" />
          {{ item.label }}
        </RouterLink>
      </li>
    </ul>
  </nav>
</template>
