<script setup lang="ts">
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import { __ } from '@/shared/i18n';

const icons = ['home', 'cart', 'arrow-in-down-square-half', 'map', 'user', 'credit-card', 'arrow-out-right-square-half'];
</script>

<template>
  <div class="ag:grid ag:gap-6">
    <AgCard :title="__('Version 3 foundation', 'wc-account-genius')">
      <p class="ag:text-muted">
        {{ __('The new admin panel is a Vue app fed by the account-genius/v1 REST API. Settings screens arrive in the next phases.', 'wc-account-genius') }}
      </p>
    </AgCard>

    <AgCard :title="__('Components', 'wc-account-genius')">
      <div class="ag:flex ag:flex-wrap ag:gap-3">
        <AgButton icon="home">{{ __('Primary', 'wc-account-genius') }}</AgButton>
        <AgButton variant="secondary">{{ __('Secondary', 'wc-account-genius') }}</AgButton>
        <AgButton variant="outline">{{ __('Outline', 'wc-account-genius') }}</AgButton>
        <AgButton variant="ghost">{{ __('Ghost', 'wc-account-genius') }}</AgButton>
        <AgButton variant="danger" size="sm">{{ __('Danger', 'wc-account-genius') }}</AgButton>
      </div>
      <div class="ag:mt-6 ag:flex ag:flex-wrap ag:gap-4 ag:text-primary">
        <AgIcon v-for="icon in icons" :key="icon" :icon="icon" :size="28" :label="icon" />
        <AgIcon :icon="{ source: 'boxicons', name: 'cart', pack: 'filled' }" :size="28" label="cart (filled)" />
      </div>
    </AgCard>
  </div>
</template>
