<script setup lang="ts">
import { computed } from 'vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import ModuleSettingsCard from '../components/ModuleSettingsCard.vue';
import SignInScreenCard from '../components/SignInScreenCard.vue';
import { __ } from '@/shared/i18n';
import { useAppStore } from '../stores/app';

const store = useAppStore();
const migration = computed(() => store.bootstrap?.migration ?? null);
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-12">
    <AgNotice v-if="migration?.unmapped_icons?.length" tone="info" :title="__('Your version 2 settings were imported')">
      {{ __('Some tab icons had no match in the new icon library and now use a placeholder. Review them on the Navigation screen.') }}
    </AgNotice>

    <!-- Optional modules (profile picture, sign in with WhatsApp or Google, subscriptions…) live on the
         Features screen, one card and settings dialog each. The WooCommerce account settings are
         `option` fields of the General module: they read and write the WooCommerce options. -->
    <ModuleSettingsCard module="general" :exclude-sections="['tools']" :title="__('Customer panel')" :description="__('How the customer panel looks and what it offers.')" />

    <SignInScreenCard />
  </div>
</template>
