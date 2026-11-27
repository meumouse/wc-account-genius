<script setup lang="ts">
import { computed } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from './AgIconButton.vue';
import type { NoticeTone } from './AgNotice.vue';
import { useToasts, type ToastPosition, type ToastStyle } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';

/**
 * Toasts of the customer panel, styled by the `toast` component tokens (`--ag-toast-*`) and placed
 * by the layout (`toast_position`, `toast_style`). Reads the shared queue (`useToasts()`).
 */
const props = withDefaults(
  defineProps<{
    position?: ToastPosition;
    variant?: ToastStyle;
    /** Bottom positions clear the phone bottom bar. */
    raised?: boolean;
  }>(),
  { position: 'top-right', variant: 'header', raised: false },
);

const { toasts, dismiss } = useToasts();

/** Static class names only: Tailwind scans the source and can't see classes built at runtime. */
const top = 'ag:top-[calc(var(--wp-admin--admin-bar--height,0px)_+_1rem)]';

const placement = computed(() => {
  const bottom = props.raised ? 'ag:bottom-20 ag:md:bottom-4' : 'ag:bottom-4';

  return {
    'top-right': `${top} ag:right-4`,
    'top-center': `${top} ag:left-1/2 ag:-translate-x-1/2`,
    'top-left': `${top} ag:left-4`,
    'bottom-right': `${bottom} ag:right-4`,
    'bottom-center': `${bottom} ag:left-1/2 ag:-translate-x-1/2`,
    'bottom-left': `${bottom} ag:left-4`,
  }[props.position] ?? `${top} ag:right-4`;
});

const fromTop = computed(() => props.position.startsWith('top'));

const tones: Record<NoticeTone, { icon: string; title: string; fill: string; text: string; border: string }> = {
  success: { icon: 'check-circle', title: __('Success', 'wc-account-genius'), fill: 'ag:bg-(--ag-toast-success)', text: 'ag:text-(--ag-toast-success)', border: 'ag:border-l-(--ag-toast-success)' },
  error: { icon: 'alert-circle', title: __('Error', 'wc-account-genius'), fill: 'ag:bg-(--ag-toast-error)', text: 'ag:text-(--ag-toast-error)', border: 'ag:border-l-(--ag-toast-error)' },
  info: { icon: 'info-circle', title: __('Information', 'wc-account-genius'), fill: 'ag:bg-(--ag-toast-info)', text: 'ag:text-(--ag-toast-info)', border: 'ag:border-l-(--ag-toast-info)' },
  warning: { icon: 'alert-triangle', title: __('Warning', 'wc-account-genius'), fill: 'ag:bg-(--ag-toast-warning)', text: 'ag:text-(--ag-toast-warning)', border: 'ag:border-l-(--ag-toast-warning)' },
};
</script>

<template>
  <!-- Fixed, but rendered inside the mount point so tokens and the reset still apply. -->
  <div
    :class="['ag:pointer-events-none ag:fixed ag:z-[100000] ag:w-[min(var(--ag-toast-width),calc(100vw_-_2rem))]', placement]"
    aria-live="polite"
    aria-atomic="false"
    data-ag-component="toast-stack"
    :data-ag-variant="variant"
  >
    <TransitionGroup
      tag="div"
      class="ag:flex ag:flex-col ag:gap-3"
      enter-active-class="ag:transition ag:duration-200 ag:ease-out ag:motion-reduce:transition-none"
      :enter-from-class="fromTop ? 'ag:-translate-y-2 ag:opacity-0' : 'ag:translate-y-2 ag:opacity-0'"
      leave-active-class="ag:transition ag:duration-200 ag:ease-in ag:motion-reduce:transition-none"
      leave-to-class="ag:opacity-0"
    >
      <article
        v-for="toast in toasts"
        :key="toast.id"
        :class="[
          'ag:pointer-events-auto ag:relative ag:overflow-hidden ag:rounded-(--ag-toast-radius) ag:bg-(--ag-toast-bg) ag:text-(--ag-toast-text) ag:shadow-(--ag-toast-shadow)',
          variant === 'minimal' ? ['ag:border ag:border-l-4 ag:border-(--ag-card-border)', tones[toast.tone].border] : '',
        ]"
        :role="toast.tone === 'error' ? 'alert' : 'status'"
        data-ag-component="toast"
        :data-ag-variant="toast.tone"
      >
        <template v-if="variant === 'header'">
          <header
            :class="[
              'ag:flex ag:items-center ag:gap-2 ag:py-1.5 ag:pl-4 ag:pr-2 ag:font-semibold ag:text-(--ag-toast-header-text)',
              'ag:[--ag-button-ghost-text:var(--ag-toast-header-text)] ag:[--ag-button-ghost-hover-bg:color-mix(in_srgb,var(--ag-toast-header-text)_15%,transparent)]',
              tones[toast.tone].fill,
            ]"
          >
            <AgIcon :icon="tones[toast.tone].icon" :size="20" />
            <span class="ag:mr-auto ag:min-w-0 ag:truncate ag:text-sm">{{ toast.title || tones[toast.tone].title }}</span>
            <AgIconButton icon="x" :label="__('Close', 'wc-account-genius')" size="sm" @click="dismiss(toast.id)" />
          </header>
          <div class="ag:px-4 ag:py-3 ag:text-sm ag:leading-6">{{ toast.message }}</div>
        </template>

        <div v-else class="ag:flex ag:items-start ag:gap-3 ag:py-3 ag:pl-3 ag:pr-2">
          <AgIcon :icon="tones[toast.tone].icon" :size="20" :class="['ag:mt-0.5 ag:shrink-0', tones[toast.tone].text]" />
          <div class="ag:min-w-0 ag:flex-1 ag:text-sm ag:leading-6">
            <p v-if="toast.title" class="ag:font-semibold">{{ toast.title }}</p>
            <p>{{ toast.message }}</p>
          </div>
          <AgIconButton icon="x" :label="__('Close', 'wc-account-genius')" size="sm" class="ag:-mt-0.5" @click="dismiss(toast.id)" />
        </div>

        <div
          v-if="toast.timeout > 0"
          :class="['ag:absolute ag:inset-x-0 ag:bottom-0 ag:h-[3px] ag:origin-left ag:animate-ag-toast-progress ag:motion-reduce:animate-none', tones[toast.tone].fill]"
          :style="{ animationDuration: `${toast.timeout}ms` }"
        />
      </article>
    </TransitionGroup>
  </div>
</template>
