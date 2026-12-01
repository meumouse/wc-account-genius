<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import IconButton from './IconButton.vue';
import { __ } from '@/shared/i18n';

/**
 * A row of cards that scrolls sideways (products to buy again…): native scrolling with snap points,
 * swipe on touch screens, and controls that appear only when there is more to see: previous/next
 * buttons, or dots that mark the card in view (`controls="dots"`, for phone-sized rows swiped by hand).
 * `trackClass` replaces the track's layout, so a row can turn into a grid on wider containers; the
 * controls hide by themselves once nothing overflows.
 */
withDefaults(defineProps<{ label: string; controls?: 'buttons' | 'dots'; trackClass?: string | string[] }>(), {
  controls: 'buttons',
  trackClass: () => 'ag:flex ag:snap-x ag:snap-mandatory ag:gap-4 ag:overflow-x-auto ag:scroll-smooth ag:pb-2 ag:[scrollbar-width:thin]',
});

const track = ref<HTMLElement | null>(null);
const canPrev = ref(false);
const canNext = ref(false);
const count = ref(0);
const current = ref(0);
const scrollable = computed(() => canPrev.value || canNext.value);

/** The slide whose start is closest to the snap line (the track's start plus its scroll padding). */
function nearest(element: HTMLElement, slides: HTMLElement[]): number {
  const line = element.getBoundingClientRect().left + (parseFloat(getComputedStyle(element).scrollPaddingInlineStart) || 0);
  let best = 0;

  slides.forEach((slide, index) => {
    if (Math.abs(slide.getBoundingClientRect().left - line) < Math.abs(slides[best].getBoundingClientRect().left - line)) {
      best = index;
    }
  });

  return best;
}

function update(): void {
  const element = track.value;

  if (!element) {
    return;
  }

  const slides = Array.from(element.children) as HTMLElement[];

  canPrev.value = element.scrollLeft > 4;
  canNext.value = element.scrollLeft + element.clientWidth < element.scrollWidth - 4;
  count.value = slides.length;
  // At the end of the track the last slide can't reach the snap line: it is the one in view then.
  current.value = canPrev.value && !canNext.value ? slides.length - 1 : nearest(element, slides);
}

let frame = 0;

/** One update per frame while scrolling. */
function schedule(): void {
  if (!frame) {
    frame = requestAnimationFrame(() => {
      frame = 0;
      update();
    });
  }
}

function scroll(direction: 1 | -1): void {
  track.value?.scrollBy({ left: direction * track.value.clientWidth * 0.85, behavior: 'smooth' });
}

let resizes: ResizeObserver | null = null;
let mutations: MutationObserver | null = null;

onMounted(() => {
  update();
  resizes = new ResizeObserver(update);
  // Slides that replace others (skeletons → cards) don't always resize the track.
  mutations = new MutationObserver(update);

  if (track.value) {
    resizes.observe(track.value);
    mutations.observe(track.value, { childList: true });
  }
});

onBeforeUnmount(() => {
  resizes?.disconnect();
  mutations?.disconnect();
  cancelAnimationFrame(frame);
});
</script>

<template>
  <div class="ag:relative" role="region" :aria-label="label" :aria-roledescription="scrollable ? 'carousel' : undefined" data-ag-component="carousel">
    <div ref="track" :class="trackClass" :tabindex="scrollable ? 0 : undefined" @scroll.passive="schedule">
      <slot />
    </div>
    <div v-if="scrollable && controls === 'buttons'" class="ag:mt-2 ag:flex ag:justify-end ag:gap-1">
      <IconButton icon="chevron-left" size="sm" variant="outline" :label="__('Previous')" :disabled="!canPrev" @click="scroll(-1)" />
      <IconButton icon="chevron-right" size="sm" variant="outline" :label="__('Next')" :disabled="!canNext" @click="scroll(1)" />
    </div>
    <!-- Only a visual cue: every slide stays in the reading order, and swiping or the keyboard moves the track. -->
    <div v-else-if="scrollable && controls === 'dots'" class="ag:mt-3 ag:flex ag:items-center ag:justify-center ag:gap-1.5" aria-hidden="true" data-ag-component="carousel-dots">
      <span
        v-for="(_, index) in count"
        :key="index"
        :class="[
          'ag:h-1.5 ag:rounded-full ag:transition-[width,background-color] ag:duration-300 ag:motion-reduce:transition-none',
          index === current ? 'ag:w-5 ag:bg-primary' : 'ag:w-1.5 ag:bg-muted/40',
        ]"
        :data-ag-active="index === current || undefined"
      />
    </div>
  </div>
</template>
