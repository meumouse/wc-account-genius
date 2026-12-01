<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';
import { useFocusTrap } from '@/shared/composables/useFocusTrap';
import { useMediaQuery } from '@/shared/composables/useMediaQuery';

/**
 * Floating panel anchored to a trigger (menus, the notifications list, filters): opens below or above
 * the trigger, closes on a click outside, on Escape (the focus goes back to the trigger) and when the
 * slot calls `close`. Absolutely positioned next to the trigger, so it scrolls with it and stays inside
 * the mount point; on narrow screens its width is capped to the viewport. With `sheet`, phones get a
 * bottom sheet instead (over an overlay, in the portal of the mount point, with the focus kept inside),
 * like the menus of a native app.
 */
const open = defineModel<boolean>('open', { default: false });

const props = withDefaults(
  defineProps<{
    /** Edge of the trigger the panel lines up with. */
    align?: 'start' | 'end';
    placement?: 'bottom' | 'top';
    /** Panel width (CSS length); the panel never gets wider than the viewport. */
    width?: string;
    /** Role of the panel: "dialog" for rich content, "menu" for AgDropdown. */
    role?: 'dialog' | 'menu' | 'listbox';
    /** Accessible name of a dialog panel. */
    label?: string;
    /** On phones (viewport below 640px), open as a bottom sheet. */
    sheet?: boolean;
  }>(),
  { align: 'end', placement: 'bottom', width: undefined, role: 'dialog', label: undefined, sheet: false },
);

const id = `ag-popover-${useId()}`;
const root = ref<HTMLElement | null>(null);
const panel = ref<HTMLElement | null>(null);

function close(restoreFocus = false): void {
  open.value = false;

  if (restoreFocus) {
    root.value?.querySelector<HTMLElement>('[aria-controls]')?.focus();
  }
}

function toggle(): void {
  open.value = !open.value;
}

const phone = useMediaQuery('(max-width: 639px)');
const asSheet = computed(() => props.sheet && phone.value);

// The sheet is modal: the focus stays inside and the page stops scrolling.
const { onKeydown } = useFocusTrap(
  computed(() => open.value && asSheet.value),
  panel,
  () => close(true),
);

function onDocumentClick(event: MouseEvent): void {
  const target = event.target as Node;

  // The sheet lives in the portal, outside the root.
  if (root.value && !root.value.contains(target) && !panel.value?.contains(target)) {
    close();
  }
}

watch(open, async (value) => {
  if (value) {
    document.addEventListener('click', onDocumentClick, true);
    await nextTick();

    if (props.role === 'dialog' && !asSheet.value) {
      panel.value?.focus();
    }
  } else {
    document.removeEventListener('click', onDocumentClick, true);
  }
});

onBeforeUnmount(() => document.removeEventListener('click', onDocumentClick, true));

/** Attributes for the trigger control. */
const triggerAttrs = computed(() => ({
  'aria-expanded': open.value,
  'aria-controls': id,
  'aria-haspopup': props.role as 'dialog' | 'menu' | 'listbox',
}));
</script>

<template>
  <div ref="root" class="ag:relative ag:inline-flex" @keydown.escape.stop="open && close(true)">
    <slot name="trigger" :open="open" :toggle="toggle" :close="close" :attrs="triggerAttrs" />
    <div
      v-if="open && !asSheet"
      :id="id"
      ref="panel"
      :role="role === 'dialog' ? 'dialog' : undefined"
      :aria-label="role === 'dialog' ? label : undefined"
      tabindex="-1"
      :class="[
        'ag:absolute ag:z-[60] ag:max-w-[calc(100vw-1.5rem)] ag:rounded-(--ag-dropdown-radius) ag:border ag:border-(--ag-dropdown-border) ag:bg-(--ag-dropdown-bg) ag:text-text ag:shadow-(--ag-dropdown-shadow) ag:animate-ag-fade-in ag:focus:outline-none',
        placement === 'bottom' ? 'ag:top-full ag:mt-2' : 'ag:bottom-full ag:mb-2',
        align === 'end' ? 'ag:right-0' : 'ag:left-0',
      ]"
      :style="width ? { width } : undefined"
      data-ag-component="popover"
    >
      <slot :close="close" />
    </div>

    <Teleport v-if="asSheet" defer to="[data-ag-portal]">
      <div v-if="open" class="ag:fixed ag:inset-0 ag:z-[99990]" data-ag-component="sheet">
        <div class="ag:absolute ag:inset-0 ag:bg-(--ag-modal-overlay) ag:animate-ag-fade-in" @click="close(true)" />
        <div
          :id="id"
          ref="panel"
          :role="role === 'dialog' ? 'dialog' : undefined"
          :aria-modal="role === 'dialog' ? 'true' : undefined"
          :aria-label="role === 'dialog' ? label : undefined"
          tabindex="-1"
          class="ag:absolute ag:inset-x-0 ag:bottom-0 ag:flex ag:max-h-[85dvh] ag:flex-col ag:overflow-y-auto ag:overscroll-contain ag:rounded-t-(--ag-drawer-radius) ag:bg-(--ag-dropdown-bg) ag:pb-[env(safe-area-inset-bottom)] ag:text-text ag:shadow-xl ag:animate-ag-slide-up ag:focus:outline-none"
          data-ag-component="popover"
          data-ag-variant="sheet"
          @keydown="onKeydown"
        >
          <span aria-hidden="true" class="ag:mx-auto ag:mt-2 ag:block ag:h-1 ag:w-10 ag:shrink-0 ag:rounded-full ag:bg-border" />
          <slot :close="close" />
        </div>
      </div>
    </Teleport>
  </div>
</template>
