<script setup lang="ts">
import { __ } from '@/shared/i18n';
import { useAppearanceStore } from '../stores/appearance';

/** Ready-made looks: applying one replaces the overrides (undoable, saved with Save). */
const store = useAppearanceStore();
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-3" data-ag-panel="presets">
    <p class="ag:text-xs ag:text-muted">{{ __('Start from a look, then adjust colors, shapes and components. Applying a preset replaces your current style changes.', 'wc-account-genius') }}</p>
    <button
      v-for="preset in store.payload?.presets ?? []"
      :key="preset.id"
      type="button"
      :aria-pressed="store.values?.preset === preset.id"
      :class="[
        'ag:flex ag:flex-col ag:gap-2 ag:rounded-card ag:border ag:p-3 ag:text-left ag:transition-colors ag:duration-(--ag-duration)',
        store.values?.preset === preset.id ? 'ag:border-primary ag:bg-surface-muted' : 'ag:border-border ag:hover:border-primary',
      ]"
      @click="store.applyPreset(preset)"
    >
      <span class="ag:flex ag:items-center ag:justify-between ag:gap-2">
        <span class="ag:text-sm ag:font-semibold ag:text-text">{{ preset.label }}</span>
        <span class="ag:flex ag:-space-x-1">
          <span v-for="color in preset.swatches" :key="color" class="ag:size-5 ag:rounded-full ag:border-2 ag:border-surface" :style="{ background: color }" />
        </span>
      </span>
      <span class="ag:text-xs ag:text-muted">{{ preset.description }}</span>
    </button>
  </div>
</template>
