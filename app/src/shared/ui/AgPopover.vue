<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';

/**
 * Floating panel anchored to a trigger (menus, the notifications list, filters): opens below or above
 * the trigger, closes on a click outside, on Escape (the focus goes back to the trigger) and when the
 * slot calls `close`. Absolutely positioned next to the trigger, so it scrolls with it and stays inside
 * the mount point; on narrow screens its width is capped to the viewport.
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
  }>(),
  { align: 'end', placement: 'bottom', width: undefined, role: 'dialog', label: undefined },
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

function onDocumentClick(event: MouseEvent): void {
  if (root.value && !root.value.contains(event.target as Node)) {
    close();
  }
}

watch(open, async (value) => {
  if (value) {
    document.addEventListener('click', onDocumentClick, true);
    await nextTick();

    if (props.role === 'dialog') {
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
  'aria-haspopup': props.role === 'dialog' ? 'dialog' : props.role,
}));
</script>

<template>
  <div ref="root" class="ag:relative ag:inline-flex" @keydown.escape.stop="open && close(true)">
    <slot name="trigger" :open="open" :toggle="toggle" :close="close" :attrs="triggerAttrs" />
    <div
      v-if="open"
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
  </div>
</template>
