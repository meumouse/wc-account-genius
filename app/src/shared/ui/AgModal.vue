<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';
import AgIconButton from './AgIconButton.vue';
import { __ } from '@/shared/i18n';

const open = defineModel<boolean>('open', { default: false });

const props = withDefaults(defineProps<{ title: string; description?: string; size?: 'sm' | 'md' | 'lg'; persistent?: boolean }>(), {
  description: '',
  size: 'md',
  persistent: false,
});

const id = `ag-modal-${useId()}`;
const dialog = ref<HTMLElement | null>(null);
let previous: HTMLElement | null = null;

const widths = { sm: 'ag:max-w-sm', md: 'ag:max-w-lg', lg: 'ag:max-w-3xl' } as const;

function close(): void {
  if (!props.persistent) {
    open.value = false;
  }
}

function focusables(): HTMLElement[] {
  return [...(dialog.value?.querySelectorAll<HTMLElement>('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])') ?? [])];
}

/** Keep the focus inside the dialog and close on Escape. */
function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape') {
    event.stopPropagation();
    close();

    return;
  }

  if (event.key !== 'Tab') {
    return;
  }

  const items = focusables();

  if (items.length === 0) {
    return;
  }

  const first = items[0];
  const last = items[items.length - 1];

  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault();
    first.focus();
  }
}

watch(open, async (value) => {
  if (value) {
    previous = document.activeElement as HTMLElement | null;
    document.documentElement.style.overflow = 'hidden';
    await nextTick();
    (focusables()[1] ?? focusables()[0] ?? dialog.value)?.focus();
  } else {
    document.documentElement.style.overflow = '';
    previous?.focus();
  }
});

onBeforeUnmount(() => {
  document.documentElement.style.overflow = '';
});
</script>

<template>
  <!-- Into the portal of the app ([data-ag-portal], inside the mount point: the reset and the tokens
       still apply), outside the container-query wrapper that would trap fixed positioning. -->
  <Teleport defer to="[data-ag-portal]">
  <div v-if="open" class="ag:fixed ag:inset-0 ag:z-[99999] ag:flex ag:items-end ag:justify-center ag:p-4 ag:@2xl:items-center" data-ag-component="modal">
    <div class="ag:absolute ag:inset-0 ag:bg-(--ag-modal-overlay) ag:animate-ag-fade-in" @click="close" />
    <div
      ref="dialog"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="`${id}-title`"
      :aria-describedby="description ? `${id}-description` : undefined"
      tabindex="-1"
      :class="['ag:relative ag:flex ag:max-h-[90vh] ag:w-full ag:flex-col ag:rounded-(--ag-modal-radius) ag:bg-(--ag-modal-bg) ag:shadow-xl ag:animate-ag-slide-up ag:focus:outline-none', widths[size]]"
      @keydown="onKeydown"
    >
      <header class="ag:flex ag:items-start ag:justify-between ag:gap-4 ag:p-5 ag:pb-3">
        <div>
          <h2 :id="`${id}-title`" class="ag:text-lg ag:text-text ag:[font-weight:var(--ag-heading-weight)]">{{ title }}</h2>
          <p v-if="description" :id="`${id}-description`" class="ag:mt-1 ag:text-sm ag:text-muted">{{ description }}</p>
        </div>
        <AgIconButton v-if="!persistent" icon="x" :label="__('Close', 'wc-account-genius')" size="sm" class="ag:-m-1" @click="close" />
      </header>
      <div class="ag:overflow-y-auto ag:px-5 ag:pb-5"><slot /></div>
      <footer v-if="$slots.footer" class="ag:flex ag:flex-wrap ag:justify-end ag:gap-2 ag:border-t ag:border-border ag:px-5 ag:py-4">
        <slot name="footer" />
      </footer>
    </div>
  </div>
  </Teleport>
</template>
