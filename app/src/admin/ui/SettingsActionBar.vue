<script setup lang="ts">
import AgButton from '@/shared/ui/AgButton.vue';
import { __ } from '@/shared/i18n';

/**
 * Sticky save bar of the MeuMouse admin design system, pinned to the bottom of the viewport while the
 * screen scrolls. Save is enabled only with unsaved changes; discard appears with them.
 */
withDefaults(
  defineProps<{
    dirty?: boolean;
    saving?: boolean;
    saveLabel?: string;
  }>(),
  { dirty: false, saving: false, saveLabel: undefined },
);

defineEmits<{ save: []; discard: [] }>();
</script>

<template>
  <div
    class="ag:sticky ag:bottom-0 ag:z-10 ag:-mx-5 ag:-mb-6 ag:mt-6 ag:rounded-b-lg ag:flex ag:flex-wrap ag:items-center ag:gap-3 ag:border-t ag:border-black/10 ag:bg-white/80 ag:px-5 ag:py-4 ag:backdrop-blur-[5px] ag:@3xl:-mx-10 ag:@3xl:-mb-10 ag:@3xl:px-10"
    data-ag-component="admin-action-bar"
  >
    <AgButton size="lg" icon="save" :loading="saving" :disabled="!dirty" @click="$emit('save')">
      {{ saveLabel ?? __('Save changes', 'wc-account-genius') }}
    </AgButton>
    <AgButton v-if="dirty && !saving" variant="ghost" size="lg" @click="$emit('discard')">{{ __('Discard changes', 'wc-account-genius') }}</AgButton>
    <span v-if="dirty" class="ag:text-sm ag:text-slate-500" role="status">{{ __('You have unsaved changes.', 'wc-account-genius') }}</span>
  </div>
</template>
