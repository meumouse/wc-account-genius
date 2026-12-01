<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Decorative band behind the top of the Classic panel, as wide as the window although the panel sits
 * in the theme's content column. It measures its parent and the viewport (no `100vw`, which counts
 * the scrollbar and would scroll the page sideways) and follows resizes.
 */
const props = defineProps<{ variant: 'slanted' | 'gradient' | 'solid'; height: string }>();

const band = ref<HTMLElement | null>(null);
const box = ref({ left: 0, width: 0 });
let observer: ResizeObserver | null = null;

function measure(): void {
  const parent = band.value?.parentElement;

  if (!parent) {
    return;
  }

  box.value = { left: -parent.getBoundingClientRect().left, width: document.documentElement.clientWidth };
}

onMounted(() => {
  measure();
  observer = new ResizeObserver(measure);
  observer.observe(document.documentElement);

  if (band.value?.parentElement) {
    observer.observe(band.value.parentElement);
  }

  window.addEventListener('resize', measure);
});

onBeforeUnmount(() => {
  observer?.disconnect();
  window.removeEventListener('resize', measure);
});

const shape = computed(
  () =>
    ({
      slanted: 'ag:bg-(--ag-panel-band) ag:[clip-path:polygon(0_0,100%_0,100%_68%,0_100%)]',
      gradient: 'ag:bg-linear-to-b ag:from-(--ag-panel-band) ag:to-transparent',
      solid: 'ag:bg-(--ag-panel-band)',
    })[props.variant],
);
</script>

<template>
  <div
    ref="band"
    aria-hidden="true"
    :class="['ag:pointer-events-none ag:absolute ag:top-0 ag:z-0', shape]"
    :style="{ left: `${box.left}px`, width: box.width ? `${box.width}px` : '100%', height }"
    data-ag-component="panel-band"
  />
</template>
