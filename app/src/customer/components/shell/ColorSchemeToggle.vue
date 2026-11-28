<script setup lang="ts">
import { computed } from 'vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import { __ } from '@/shared/i18n';
import { useColorScheme } from '../../composables/useColorScheme';

/** Round light / dark / automatic switch (top bar, sign-in screen). */
const { scheme, cycle } = useColorScheme();

const icon = computed(() => ({ light: 'sun', dark: 'moon', auto: 'contrast' })[scheme.value]);
const label = computed(
  () =>
    ({
      light: __('Light theme (switch to dark)', 'wc-account-genius'),
      dark: __('Dark theme (switch to automatic)', 'wc-account-genius'),
      auto: __('Automatic theme (switch to light)', 'wc-account-genius'),
    })[scheme.value],
);
</script>

<template>
  <AgIconButton :icon="icon" :label="label" variant="outline" round data-ag-action="color-scheme" @click="cycle" />
</template>
