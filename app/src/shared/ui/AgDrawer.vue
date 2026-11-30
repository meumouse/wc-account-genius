<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import AgIconButton from './AgIconButton.vue';
import { useFocusTrap } from '@/shared/composables/useFocusTrap';
import { __ } from '@/shared/i18n';

/**
 * Off-canvas panel (the navigation on phones, filters, the search on small screens): slides in from
 * a side, over an overlay, with the focus kept inside until it closes (Escape, the overlay, the close
 * button). Rendered in the portal of the mount point, so the reset and the tokens still apply. Side
 * panels start below the WordPress toolbar when it shows.
 */
const open = defineModel<boolean>('open', { default: false });

const props = withDefaults(
  defineProps<{
    /** Accessible name (also the visible title unless `hideHeader`). */
    title: string;
    side?: 'left' | 'right' | 'bottom';
    /** Width of side drawers (CSS length). */
    width?: string;
    /** Hide the title bar (the slot renders its own header and close control). */
    hideHeader?: boolean;
  }>(),
  { side: 'left', width: 'min(20rem, 86vw)', hideHeader: false },
);

const id = `ag-drawer-${useId()}`;
const panel = ref<HTMLElement | null>(null);

const { onKeydown } = useFocusTrap(open, panel, () => (open.value = false));

const placement = computed(
  () =>
    ({
      left: 'ag:bottom-0 ag:left-0 ag:top-[var(--wp-admin--admin-bar--height,0px)] ag:animate-ag-slide-right',
      right: 'ag:bottom-0 ag:right-0 ag:top-[var(--wp-admin--admin-bar--height,0px)] ag:animate-ag-slide-left',
      bottom: 'ag:inset-x-0 ag:bottom-0 ag:max-h-[92dvh] ag:rounded-t-(--ag-drawer-radius) ag:animate-ag-slide-up ag:pb-[env(safe-area-inset-bottom)]',
    })[props.side],
);
</script>

<template>
  <Teleport defer to="[data-ag-portal]">
  <div v-if="open" class="ag:fixed ag:inset-0 ag:z-[99990]" data-ag-component="drawer">
    <div class="ag:absolute ag:inset-0 ag:bg-(--ag-modal-overlay) ag:animate-ag-fade-in" @click="open = false" />
    <div
      ref="panel"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="`${id}-title`"
      tabindex="-1"
      :class="['ag:absolute ag:flex ag:flex-col ag:overflow-hidden ag:bg-(--ag-drawer-bg) ag:text-text ag:shadow-xl ag:focus:outline-none', placement]"
      :style="side === 'bottom' ? undefined : { width }"
      @keydown="onKeydown"
    >
      <span v-if="side === 'bottom'" aria-hidden="true" class="ag:mx-auto ag:mt-2 ag:block ag:h-1 ag:w-10 ag:shrink-0 ag:rounded-full ag:bg-border" />
      <header v-if="!hideHeader" class="ag:flex ag:items-center ag:justify-between ag:gap-3 ag:border-b ag:border-border ag:px-4 ag:py-3">
        <h1 :id="`${id}-title`" class="ag:text-base ag:text-text ag:font-(--ag-heading-weight)">{{ title }}</h1>
        <AgIconButton icon="x" :label="__('Close')" size="sm" @click="open = false" />
      </header>
      <h1 v-else :id="`${id}-title`" class="ag:sr-only">{{ title }}</h1>
      <div class="ag:min-h-0 ag:flex-1 ag:overflow-y-auto ag:overscroll-contain">
        <slot :close="() => (open = false)" />
      </div>
      <footer v-if="$slots.footer" class="ag:border-t ag:border-border ag:px-4 ag:py-3">
        <slot name="footer" />
      </footer>
    </div>
  </div>
  </Teleport>
</template>
