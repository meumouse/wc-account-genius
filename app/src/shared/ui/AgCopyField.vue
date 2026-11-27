<script setup lang="ts">
import { ref } from 'vue';
import AgIconButton from './AgIconButton.vue';
import { __ } from '@/shared/i18n';

/**
 * A value to copy (tracking number, license key, coupon): monospaced text and a copy button that
 * confirms for two seconds. Falls back to selecting the text when the clipboard is not available.
 */
const props = withDefaults(defineProps<{ value: string; label?: string }>(), { label: '' });

const copied = ref(false);
const text = ref<HTMLElement | null>(null);
let timer = 0;

async function copy(): Promise<void> {
  try {
    await navigator.clipboard.writeText(props.value);
    copied.value = true;
    window.clearTimeout(timer);
    timer = window.setTimeout(() => (copied.value = false), 2000);
  } catch {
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
  <div class="ag:flex ag:min-w-0 ag:items-center ag:gap-1 ag:rounded-control ag:border ag:border-(--ag-input-border) ag:bg-surface-muted ag:py-1 ag:pl-3 ag:pr-1" data-ag-component="copy-field">
    <span v-if="label" class="ag:shrink-0 ag:text-xs ag:text-muted">{{ label }}</span>
    <span ref="text" class="ag:min-w-0 ag:flex-1 ag:truncate ag:font-mono ag:text-sm ag:text-text">{{ value }}</span>
    <AgIconButton :icon="copied ? 'check' : 'copy'" size="sm" :label="copied ? __('Copied', 'wc-account-genius') : __('Copy', 'wc-account-genius')" @click="copy" />
    <span class="ag:sr-only" aria-live="polite">{{ copied ? __('Copied', 'wc-account-genius') : '' }}</span>
  </div>
</template>
