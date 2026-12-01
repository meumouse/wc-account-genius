<script setup lang="ts">
import { ref, useId } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgTooltip from './AgTooltip.vue';
import { __, sprintf } from '@/shared/i18n';

const props = withDefaults(
  defineProps<{
    accept?: string;
    /** Largest file in bytes; bigger files are refused before upload. */
    maxBytes?: number;
    disabled?: boolean;
    hint?: string;
    /** "bare": only the slot (e.g. an icon), styled by the parent; the default is a drop zone. */
    variant?: 'dropzone' | 'bare';
    /** Accessible name of a bare trigger. */
    label?: string;
  }>(),
  { accept: undefined, maxBytes: 0, disabled: false, hint: '', variant: 'dropzone', label: undefined },
);

const emit = defineEmits<{ select: [file: File]; error: [message: string] }>();

const id = `ag-upload-${useId()}`;
const dragging = ref(false);

function take(files: FileList | null | undefined): void {
  const file = files?.[0];

  if (!file) {
    return;
  }

  if (props.maxBytes > 0 && file.size > props.maxBytes) {
    emit('error', sprintf(__('The file is larger than %s KB.'), Math.round(props.maxBytes / 1024)));

    return;
  }

  emit('select', file);
}

function onDrop(event: DragEvent): void {
  dragging.value = false;

  if (!props.disabled) {
    take(event.dataTransfer?.files);
  }
}
</script>

<template>
  <!-- The tooltip repeats the hidden label, so it isn't wired as a description. -->
  <AgTooltip v-if="variant === 'bare'" :text="label" :describe="false">
    <label
      :for="id"
      :class="['ag:cursor-pointer', disabled ? 'ag:pointer-events-none ag:opacity-60' : '']"
      data-ag-component="file-upload"
    >
      <slot />
      <span v-if="label" class="ag:sr-only">{{ label }}</span>
      <input :id="id" type="file" class="ag:sr-only" :accept="accept" :disabled="disabled" @change="take(($event.target as HTMLInputElement).files); ($event.target as HTMLInputElement).value = ''" />
    </label>
  </AgTooltip>
  <label
    v-else
    :for="id"
    :class="[
      'ag:flex ag:cursor-pointer ag:flex-col ag:items-center ag:justify-center ag:gap-2 ag:rounded-card ag:border-2 ag:border-dashed ag:p-6 ag:text-center ag:transition-colors',
      dragging ? 'ag:border-primary ag:bg-primary/5' : 'ag:border-border ag:hover:border-primary',
      disabled ? 'ag:pointer-events-none ag:opacity-60' : '',
    ]"
    data-ag-component="file-upload"
    @dragover.prevent="dragging = true"
    @dragleave.prevent="dragging = false"
    @drop.prevent="onDrop"
  >
    <AgIcon icon="arrow-out-up-square-half" :size="28" class="ag:text-muted" />
    <span class="ag:text-sm ag:font-medium ag:text-text"><slot>{{ __('Choose a file or drag it here') }}</slot></span>
    <span v-if="hint" class="ag:text-xs ag:text-muted">{{ hint }}</span>
    <input :id="id" type="file" class="ag:sr-only" :accept="accept" :disabled="disabled" @change="take(($event.target as HTMLInputElement).files); ($event.target as HTMLInputElement).value = ''" />
  </label>
</template>
