<script setup lang="ts">
import { computed } from 'vue';
import { useSession } from '../../stores/session';

/** Logo of the store (Canvas logo, else the theme logo) or its name; a monogram when compact. */
withDefaults(defineProps<{ compact?: boolean }>(), { compact: false });

const session = useSession();
const name = computed(() => session.boot.store.name);
const initial = computed(() => name.value.trim().charAt(0).toUpperCase() || 'A');
</script>

<template>
  <a :href="session.boot.urls.home" class="ag:flex ag:min-w-0 ag:items-center ag:gap-3 ag:rounded-control ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-primary" data-ag-component="brand">
    <span v-if="compact" class="ag:flex ag:size-10 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-control ag:bg-primary ag:text-lg ag:font-bold ag:text-primary-contrast" :title="name">
      {{ initial }}
      <span class="ag:sr-only">{{ name }}</span>
    </span>
    <img v-else-if="session.boot.store.logo" :src="session.boot.store.logo" :alt="name" class="ag:h-9 ag:w-auto ag:max-w-44 ag:object-contain" />
    <span v-else class="ag:truncate ag:text-lg ag:font-semibold ag:text-text">{{ name }}</span>
  </a>
</template>
