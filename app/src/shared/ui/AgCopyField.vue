<script setup lang="ts">
import { computed, ref } from 'vue';
import AgIconButton from './AgIconButton.vue';
import { __, sprintf } from '@/shared/i18n';

/**
 * A value to copy (tracking number, license key, coupon): monospaced text and a copy button that
 * confirms for two seconds. Falls back to selecting the text when the clipboard is not available.
 */
const props = withDefaults(defineProps<{ value: string; label?: string }>(), { label: '' });

const copied = ref(false);
/** The clipboard refused (permission, insecure page): said on screen too, not only announced. */
const failed = ref(false);
const text = ref<HTMLElement | null>(null);
let timer = 0;

/** "Copy Tracking number": several bare "Copy" buttons on one page sound alike to screen readers. */
const copyLabel = computed(() =>
  props.label
    ? /* translators: %s: name of the value to copy (tracking number, license key) */
      sprintf(__('Copy %s'), props.label)
    : __('Copy'),
);

async function copy(): Promise<void> {
  failed.value = false;

  try {
    await navigator.clipboard.writeText(props.value);
    copied.value = true;
    window.clearTimeout(timer);
    timer = window.setTimeout(() => (copied.value = false), 2000);
  } catch {
    failed.value = true;

    const selection = window.getSelection();
    const range = document.createRange();

    if (text.value && selection) {
      range.selectNodeContents(text.value);
      selection.removeAllRanges();
      selection.addRange(range);
    }
  }
}
</script>

<template>
  <div class="ag:flex ag:min-w-0 ag:flex-col ag:gap-1" data-ag-component="copy-field">
    <div class="ag:flex ag:min-w-0 ag:items-center ag:gap-1 ag:rounded-control ag:border ag:border-(--ag-input-border) ag:bg-surface-muted ag:py-1 ag:pl-3 ag:pr-1">
      <span v-if="label" class="ag:shrink-0 ag:text-xs ag:text-muted">{{ label }}</span>
      <span ref="text" class="ag:min-w-0 ag:flex-1 ag:truncate ag:font-mono ag:text-sm ag:text-text">{{ value }}</span>
      <AgIconButton :icon="copied ? 'check' : 'copy'" size="sm" :label="copied ? __('Copied') : copyLabel" @click="copy" />
    </div>
    <!-- Outside the button, so its changing name isn't the only announcement. -->
    <p :class="failed ? 'ag:text-xs ag:text-danger' : 'ag:sr-only'" aria-live="polite">
      {{ failed ? __('Could not copy. The text is selected: copy it with your keyboard.') : copied ? __('Copied') : '' }}
    </p>
  </div>
</template>
