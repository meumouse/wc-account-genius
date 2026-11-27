<script setup lang="ts">
import AgIcon from '@/shared/icons/AgIcon.vue';
import { useToasts } from '@/shared/composables/useToasts';
import type { NoticeTone } from '@/shared/ui/AgNotice.vue';
import { __ } from '@/shared/i18n';

/**
 * Toasts of the MeuMouse admin design system (Joinotify, Headpress): a colored header with the icon,
 * the title and the close button, the message below and a bar counting down to the auto close.
 * Reads the shared toast queue (`useToasts()`), so every admin screen keeps calling the same API.
 */
const { toasts, dismiss } = useToasts();

const headers: Record<NoticeTone, string> = {
  success: 'ag:bg-success ag:text-white',
  warning: 'ag:bg-warning ag:text-[#212529]',
  error: 'ag:bg-danger ag:text-white',
  info: 'ag:bg-info ag:text-white',
};

const bars: Record<NoticeTone, string> = {
  success: 'ag:bg-success',
  warning: 'ag:bg-warning',
  error: 'ag:bg-danger',
  info: 'ag:bg-info',
};

const icons: Record<NoticeTone, string> = {
  success: 'check-circle',
  warning: 'alert-triangle',
  error: 'alert-circle',
  info: 'info-circle',
};
</script>

<template>
  <!-- Fixed below the admin bar, outside the container element (which would contain it). -->
  <div
    class="ag:pointer-events-none ag:fixed ag:right-3 ag:top-12 ag:z-[100001] ag:w-[350px] ag:max-w-[calc(100vw-1.5rem)]"
    aria-live="polite"
    aria-atomic="false"
    data-ag-component="admin-toast-stack"
  >
    <TransitionGroup
      tag="div"
      class="ag:flex ag:flex-col ag:gap-3"
      enter-active-class="ag:transition ag:duration-200 ag:ease-out"
      enter-from-class="ag:-translate-y-2 ag:opacity-0"
      leave-active-class="ag:transition ag:duration-200 ag:ease-in"
      leave-to-class="ag:translate-y-1 ag:opacity-0"
    >
      <article
        v-for="toast in toasts"
        :key="toast.id"
        class="ag:pointer-events-auto ag:relative ag:overflow-hidden ag:rounded-lg ag:bg-white ag:shadow-toast"
        :role="toast.tone === 'error' ? 'alert' : 'status'"
      >
        <header :class="['ag:flex ag:items-center ag:gap-2 ag:px-4 ag:py-2 ag:font-bold', headers[toast.tone]]">
          <AgIcon :icon="icons[toast.tone]" :size="20" />
          <span class="ag:mr-auto ag:min-w-0 ag:truncate ag:text-sm">{{ toast.title || __('Account Genius', 'wc-account-genius') }}</span>
          <button
            type="button"
            class="ag:flex ag:size-6 ag:shrink-0 ag:items-center ag:justify-center ag:rounded ag:opacity-60 ag:transition-opacity ag:hover:opacity-90 ag:focus-visible:opacity-100 ag:focus-visible:outline-2 ag:focus-visible:outline-current"
            :aria-label="__('Close', 'wc-account-genius')"
            @click="dismiss(toast.id)"
          >
            <AgIcon icon="x" :size="18" />
          </button>
        </header>

        <div class="ag:px-4 ag:py-4 ag:text-[15px] ag:leading-6 ag:text-slate-600">{{ toast.message }}</div>

        <div
          v-if="toast.timeout > 0"
          :class="['ag:h-[3px] ag:w-full ag:origin-left ag:animate-ag-toast-progress', bars[toast.tone]]"
          :style="{ animationDuration: `${toast.timeout}ms` }"
        />
      </article>
    </TransitionGroup>
  </div>
</template>
