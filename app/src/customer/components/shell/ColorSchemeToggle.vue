<script setup lang="ts">
import { computed } from 'vue';
import IconButton from '@/shared/ui/IconButton.vue';
import { __ } from '@/shared/i18n';
import { useColorScheme } from '../../composables/useColorScheme';

/** Round light / dark / automatic switch (top bar, sign-in screen). */
const { scheme, cycle } = useColorScheme();

const icon = computed(() => ({ light: 'sun', dark: 'moon', auto: 'contrast' })[scheme.value]);
const label = computed(
  () =>
    ({
      light: __('Light theme (switch to dark)'),
      dark: __('Dark theme (switch to automatic)'),
      auto: __('Automatic theme (switch to light)'),
    })[scheme.value],
);
</script>

<template>
  <IconButton :icon="icon" :label="label" variant="outline" round data-ag-action="color-scheme" @click="cycle" />
</template>
