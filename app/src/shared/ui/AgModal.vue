<script setup lang="ts">
import { ref, useId } from 'vue';
import AgIconButton from './AgIconButton.vue';
import { useFocusTrap } from '@/shared/composables/useFocusTrap';
import { __ } from '@/shared/i18n';

const open = defineModel<boolean>('open', { default: false });

const props = withDefaults(defineProps<{ title: string; description?: string; size?: 'sm' | 'md' | 'lg'; persistent?: boolean }>(), {
  description: '',
  size: 'md',
  persistent: false,
});

const id = `ag-modal-${useId()}`;
const dialog = ref<HTMLElement | null>(null);

const widths = { sm: 'ag:sm:max-w-sm', md: 'ag:sm:max-w-lg', lg: 'ag:sm:max-w-3xl' } as const;

function close(): void {
  if (!props.persistent) {
    open.value = false;
  }
}

const { onKeydown } = useFocusTrap(open, dialog, close);
</script>

<template>
  <!-- Into the portal of the app ([data-ag-portal], inside the mount point: the reset and the tokens
       still apply), outside the container-query wrapper that would trap fixed positioning. On phones
       the dialog is a bottom sheet (full width, rounded top, safe-area padding). -->
  <Teleport defer to="[data-ag-portal]">
  <div v-if="open" class="ag:fixed ag:inset-0 ag:z-[99999] ag:flex ag:items-end ag:justify-center ag:sm:items-center ag:sm:p-4" data-ag-component="modal">
    <div class="ag:absolute ag:inset-0 ag:bg-(--ag-modal-overlay) ag:animate-ag-fade-in" @click="close" />
    <div
      ref="dialog"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="`${id}-title`"
      :aria-describedby="description ? `${id}-description` : undefined"
      tabindex="-1"
      :class="[
        'ag:relative ag:flex ag:max-h-[92dvh] ag:w-full ag:flex-col ag:bg-(--ag-modal-bg) ag:shadow-xl ag:animate-ag-slide-up ag:focus:outline-none ag:sm:max-h-[90vh]',
        'ag:rounded-t-(--ag-modal-radius) ag:pb-[env(safe-area-inset-bottom)] ag:sm:rounded-(--ag-modal-radius) ag:sm:pb-0',
        widths[size],
      ]"
      @keydown="onKeydown"
    >
      <span aria-hidden="true" class="ag:mx-auto ag:mt-2 ag:block ag:h-1 ag:w-10 ag:rounded-full ag:bg-border ag:sm:hidden" />
      <header class="ag:flex ag:items-start ag:justify-between ag:gap-4 ag:p-5 ag:pb-3">
        <div>
          <!-- Level 1: a modal dialog is a document of its own while it is open. -->
          <h1 :id="`${id}-title`" class="ag:text-lg ag:text-text ag:font-(--ag-heading-weight)">{{ title }}</h1>
          <p v-if="description" :id="`${id}-description`" class="ag:mt-1 ag:text-sm ag:text-muted">{{ description }}</p>
        </div>
        <AgIconButton v-if="!persistent" icon="x" :label="__('Close')" size="sm" class="ag:-m-1" @click="close" />
      </header>
      <div class="ag:overflow-y-auto ag:px-5 ag:pb-5"><slot /></div>
      <footer v-if="$slots.footer" class="ag:flex ag:flex-wrap ag:justify-end ag:gap-2 ag:border-t ag:border-border ag:px-5 ag:py-4">
        <slot name="footer" />
      </footer>
    </div>
  </div>
  </Teleport>
</template>
