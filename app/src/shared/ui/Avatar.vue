<script setup lang="ts">
import { computed, ref, watch } from 'vue';

const props = withDefaults(defineProps<{ src?: string; name?: string; size?: number }>(), { src: '', name: '', size: 40 });

const failed = ref(false);

watch(
  () => props.src,
  () => (failed.value = false),
);

const initials = computed(() =>
  props.name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase() ?? '')
    .join(''),
);
</script>

<template>
  <span
    class="ag:inline-flex ag:shrink-0 ag:items-center ag:justify-center ag:overflow-hidden ag:rounded-(--ag-avatar-radius) ag:bg-(--ag-avatar-bg) ag:text-(--ag-avatar-text) ag:font-semibold"
    :style="{ width: `${size}px`, height: `${size}px`, fontSize: `${Math.round(size * 0.38)}px` }"
    data-ag-component="avatar"
  >
    <img v-if="src && !failed" :src="src" :alt="name" class="ag:size-full ag:object-cover" @error="failed = true" />
    <span v-else aria-hidden="true">{{ initials }}</span>
  </span>
</template>
