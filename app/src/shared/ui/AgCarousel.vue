<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import AgIconButton from './AgIconButton.vue';
import { __ } from '@/shared/i18n';

/**
 * A row of cards that scrolls sideways (products to buy again…): native scrolling with snap points,
 * swipe on touch screens, and previous/next buttons that appear when there is more to see.
 */
defineProps<{ label: string }>();

const track = ref<HTMLElement | null>(null);
const canPrev = ref(false);
const canNext = ref(false);

function update(): void {
  const element = track.value;

  if (!element) {
    return;
  }

  canPrev.value = element.scrollLeft > 4;
  canNext.value = element.scrollLeft + element.clientWidth < element.scrollWidth - 4;
}

function scroll(direction: 1 | -1): void {
  track.value?.scrollBy({ left: direction * track.value.clientWidth * 0.85, behavior: 'smooth' });
}

let observer: ResizeObserver | null = null;

onMounted(() => {
  update();
  observer = new ResizeObserver(update);

  if (track.value) {
    observer.observe(track.value);
  }
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
  <div class="ag:relative" role="region" :aria-label="label" aria-roledescription="carousel" data-ag-component="carousel">
    <div
      ref="track"
      class="ag:flex ag:snap-x ag:snap-mandatory ag:gap-4 ag:overflow-x-auto ag:scroll-smooth ag:pb-2 ag:[scrollbar-width:thin]"
      tabindex="0"
      @scroll.passive="update"
    >
      <slot />
    </div>
    <div v-if="canPrev || canNext" class="ag:mt-2 ag:flex ag:justify-end ag:gap-1">
      <AgIconButton icon="chevron-left" size="sm" variant="outline" :label="__('Previous', 'wc-account-genius')" :disabled="!canPrev" @click="scroll(-1)" />
      <AgIconButton icon="chevron-right" size="sm" variant="outline" :label="__('Next', 'wc-account-genius')" :disabled="!canNext" @click="scroll(1)" />
    </div>
  </div>
</template>
