<script setup lang="ts">
import { computed } from 'vue';
import AgTooltip from '@/shared/ui/AgTooltip.vue';
import { useSession } from '../../stores/session';

/** Logo of the store (Canvas logo, else the theme logo) or its monogram and name; the monogram alone when compact. */
withDefaults(defineProps<{ compact?: boolean }>(), { compact: false });

const session = useSession();
const name = computed(() => session.boot.store.name);
const initial = computed(() => name.value.trim().charAt(0).toUpperCase() || 'A');
</script>

<template>
  <!-- Monogram only: the store name shows in a tooltip (it repeats the hidden name). -->
  <AgTooltip :text="name" placement="bottom" :disabled="!compact" :describe="false">
    <a :href="session.boot.urls.home" class="ag:flex ag:min-w-0 ag:items-center ag:gap-3 ag:rounded-control ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-primary" data-ag-component="brand">
      <span v-if="compact" class="ag:flex ag:size-10 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-control ag:bg-primary ag:text-lg ag:font-bold ag:text-primary-contrast">
        {{ initial }}
        <span class="ag:sr-only">{{ name }}</span>
      </span>
      <img v-else-if="session.boot.store.logo" :src="session.boot.store.logo" :alt="name" class="ag:h-9 ag:w-auto ag:max-w-44 ag:object-contain" />
      <template v-else>
        <span aria-hidden="true" class="ag:flex ag:size-8 ag:shrink-0 ag:items-center ag:justify-center ag:rounded-control ag:bg-primary ag:text-base ag:font-bold ag:text-primary-contrast">{{ initial }}</span>
        <span class="ag:truncate ag:text-xl ag:font-semibold ag:text-text">{{ name }}</span>
      </template>
    </a>
  </AgTooltip>
</template>
