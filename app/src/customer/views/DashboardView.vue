<script setup lang="ts">
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import { __, sprintf } from '@/shared/i18n';

const config = window.accountGeniusCustomer;
const name = config?.user?.displayName ?? '';
</script>

<template>
  <AgCard :title="name ? sprintf(__('Hello, %s', 'wc-account-genius'), name) : __('Welcome', 'wc-account-genius')">
    <p class="ag:mb-6 ag:text-muted">
      {{ __('This is the Account Genius 3 customer panel foundation. Orders, addresses and account details arrive in the next phases.', 'wc-account-genius') }}
    </p>
    <div class="ag:flex ag:flex-wrap ag:gap-3">
      <AgButton to="/orders/" icon="cart">{{ __('View orders', 'wc-account-genius') }}</AgButton>
      <AgButton to="/edit-account/" variant="outline" icon="user">{{ __('Account details', 'wc-account-genius') }}</AgButton>
    </div>
    <p class="ag:mt-6 ag:text-xs ag:text-muted">
      {{ sprintf(__('Render mode: %s', 'wc-account-genius'), config?.mode ?? '') }}
    </p>
  </AgCard>
</template>
