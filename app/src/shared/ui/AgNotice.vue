<script setup lang="ts">
import { computed } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from './AgIconButton.vue';
import { __ } from '@/shared/i18n';

export type NoticeTone = 'success' | 'error' | 'info' | 'warning';

const props = withDefaults(defineProps<{ tone?: NoticeTone; title?: string; dismissible?: boolean }>(), { tone: 'info', title: '', dismissible: false });

defineEmits<{ dismiss: [] }>();

const tones: Record<NoticeTone, { classes: string; icon: string; text: string }> = {
  success: { classes: 'ag:bg-(--ag-notice-success-bg) ag:border-(--ag-notice-success-border)', icon: 'check-circle', text: 'ag:text-success' },
  error: { classes: 'ag:bg-(--ag-notice-error-bg) ag:border-(--ag-notice-error-border)', icon: 'x-circle', text: 'ag:text-danger' },
  info: { classes: 'ag:bg-(--ag-notice-info-bg) ag:border-(--ag-notice-info-border)', icon: 'info-circle', text: 'ag:text-info' },
  warning: { classes: 'ag:bg-(--ag-notice-warning-bg) ag:border-(--ag-notice-warning-border)', icon: 'alert-triangle', text: 'ag:text-warning' },
};

const tone = computed(() => tones[props.tone]);
</script>

<template>
  <div
    :class="['ag:flex ag:items-start ag:gap-3 ag:rounded-(--ag-notice-radius) ag:border ag:border-l-4 ag:p-4', tone.classes]"
    :role="props.tone === 'error' ? 'alert' : 'status'"
    data-ag-component="notice"
    :data-ag-variant="props.tone"
  >
    <AgIcon :icon="tone.icon" :size="20" :class="['ag:mt-0.5', tone.text]" />
    <div class="ag:min-w-0 ag:flex-1 ag:text-sm ag:text-text">
      <p v-if="title" class="ag:font-medium">{{ title }}</p>
      <div :class="title ? 'ag:mt-1 ag:text-muted' : ''"><slot /></div>
    </div>
    <AgIconButton v-if="dismissible" icon="x" :label="__('Dismiss', 'wc-account-genius')" size="sm" class="ag:-m-1" @click="$emit('dismiss')" />
  </div>
</template>
