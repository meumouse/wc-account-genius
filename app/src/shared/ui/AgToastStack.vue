<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from './AgIconButton.vue';
import type { NoticeTone } from './AgNotice.vue';
import { useToasts, type ToastPosition, type ToastStyle } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';

/**
 * Toasts of both panels (the MeuMouse toast of the settings screens: colored header with the icon,
 * the title and the close button, the message below and a bar counting down to the auto close).
 * Styled by the `toast` component tokens (`--ag-toast-*`: the merchant's appearance on the customer
 * panel, `Appearance\Admin_Theme` on the admin) and, on the customer panel, placed by the layout
 * (`toast_position`, `toast_style`). Reads the shared queue (`useToasts()`).
 */
const props = withDefaults(
  defineProps<{
    position?: ToastPosition;
    variant?: ToastStyle;
    /** Bottom positions clear the phone bottom bar. */
    raised?: boolean;
    /** Header title of the toasts that bring none; the tone name when empty. */
    title?: string;
  }>(),
  { position: 'top-right', variant: 'header', raised: false, title: '' },
);

const { toasts, dismiss, hold } = useToasts();

const stack = ref<HTMLElement | null>(null);
/** Where the focus was before it entered the stack: it goes back there when the last focused toast closes. */
let returnTo: HTMLElement | null = null;

function onStackFocusIn(event: FocusEvent): void {
  const from = event.relatedTarget as HTMLElement | null;

  if (from && !stack.value?.contains(from)) {
    returnTo = from;
  }
}

/** A toast keeps itself open while the focus is inside it (a customer reading or reaching its button). */
function onToastFocusOut(event: FocusEvent, id: number): void {
  if (!(event.currentTarget as HTMLElement).contains(event.relatedTarget as Node | null)) {
    hold(id, false);
  }
}

/** Close a toast by hand; when it had the focus, the focus moves to the next toast or back to where it came from. */
function close(id: number): void {
  const index = toasts.findIndex((toast) => toast.id === id);
  const focused = !!stack.value?.contains(document.activeElement);

  dismiss(id);

  if (!focused) {
    return;
  }

  const next = toasts[index] ?? toasts[index - 1];

  void nextTick(() => {
    const target = next ? stack.value?.querySelector<HTMLElement>(`[data-ag-toast-id="${next.id}"] [data-ag-action="toast-close"]`) : returnTo;

    target?.focus();
  });
}

/** Static class names only: Tailwind scans the source and can't see classes built at runtime. */
const top = 'ag:top-[calc(var(--wp-admin--admin-bar--height,0px)_+_1rem)]';

const placement = computed(() => {
  const bottom = props.raised ? 'ag:bottom-[calc(5.5rem+env(safe-area-inset-bottom))] ag:md:bottom-4' : 'ag:bottom-4';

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

const tones: Record<NoticeTone, { icon: string; title: string; fill: string; header: string; text: string; border: string }> = {
  success: { icon: 'check-circle', title: __('Success'), fill: 'ag:bg-(--ag-toast-success)', header: 'ag:text-(--ag-toast-header-text)', text: 'ag:text-(--ag-toast-success)', border: 'ag:border-l-(--ag-toast-success)' },
  error: { icon: 'alert-circle', title: __('Error'), fill: 'ag:bg-(--ag-toast-error)', header: 'ag:text-(--ag-toast-header-text)', text: 'ag:text-(--ag-toast-error)', border: 'ag:border-l-(--ag-toast-error)' },
  info: { icon: 'info-circle', title: __('Information'), fill: 'ag:bg-(--ag-toast-info)', header: 'ag:text-(--ag-toast-header-text)', text: 'ag:text-(--ag-toast-info)', border: 'ag:border-l-(--ag-toast-info)' },
  warning: { icon: 'alert-triangle', title: __('Warning'), fill: 'ag:bg-(--ag-toast-warning)', header: 'ag:text-(--ag-toast-warning-header-text)', text: 'ag:text-(--ag-toast-warning)', border: 'ag:border-l-(--ag-toast-warning)' },
};
</script>

<template>
  <!-- Fixed, but rendered inside the mount point so tokens and the reset still apply. A named region, so it can be found from the landmarks. -->
  <div
    ref="stack"
    :class="['ag:pointer-events-none ag:fixed ag:z-[100000] ag:w-[min(var(--ag-toast-width),calc(100vw_-_2rem))]', placement]"
    role="region"
    :aria-label="__('Notifications')"
    aria-live="polite"
    aria-atomic="false"
    data-ag-component="toast-stack"
    :data-ag-variant="variant"
    @focusin="onStackFocusIn"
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
        :data-ag-toast-id="toast.id"
        @focusin="hold(toast.id, true)"
        @focusout="onToastFocusOut($event, toast.id)"
      >
        <template v-if="variant === 'header'">
          <header :class="['ag:flex ag:items-center ag:gap-2 ag:px-4 ag:py-2 ag:font-bold', tones[toast.tone].fill, tones[toast.tone].header]">
            <AgIcon :icon="tones[toast.tone].icon" :size="20" />
            <span class="ag:mr-auto ag:min-w-0 ag:truncate ag:text-sm">{{ toast.title || title || tones[toast.tone].title }}</span>
            <!-- Plain close button of the MeuMouse toast: the icon alone, brighter on hover and focus. -->
            <button
              type="button"
              class="ag:flex ag:size-6 ag:shrink-0 ag:cursor-pointer ag:items-center ag:justify-center ag:rounded ag:border-0 ag:bg-transparent ag:p-0 ag:text-current ag:opacity-60 ag:transition-opacity ag:hover:opacity-90 ag:focus-visible:opacity-100 ag:focus-visible:outline-2 ag:focus-visible:outline-current"
              :aria-label="__('Close')"
              data-ag-action="toast-close"
              @click="close(toast.id)"
            >
              <AgIcon icon="x" :size="18" />
            </button>
          </header>
          <div class="ag:px-4 ag:py-4 ag:text-[15px] ag:leading-6">{{ toast.message }}</div>
        </template>

        <div v-else class="ag:flex ag:items-start ag:gap-3 ag:py-3 ag:pl-3 ag:pr-2">
          <AgIcon :icon="tones[toast.tone].icon" :size="20" :class="['ag:mt-0.5 ag:shrink-0', tones[toast.tone].text]" />
          <div class="ag:min-w-0 ag:flex-1 ag:text-sm ag:leading-6">
            <p v-if="toast.title" class="ag:font-semibold">{{ toast.title }}</p>
            <p>{{ toast.message }}</p>
          </div>
          <AgIconButton icon="x" :label="__('Close')" size="sm" class="ag:-mt-0.5" data-ag-action="toast-close" @click="close(toast.id)" />
        </div>

        <div
          v-if="toast.timeout > 0"
          :class="[
            'ag:h-[3px] ag:w-full ag:origin-left ag:animate-ag-toast-progress ag:motion-reduce:animate-none',
            variant === 'minimal' && 'ag:absolute ag:inset-x-0 ag:bottom-0',
            tones[toast.tone].fill,
          ]"
          :style="{ animationDuration: `${toast.timeout}ms` }"
        />
      </article>
    </TransitionGroup>
  </div>
</template>
