<script setup lang="ts">
import { ref, watch } from 'vue';
import Badge from '@/shared/ui/Badge.vue';
import Button from '@/shared/ui/Button.vue';
import EmptyState from '@/shared/ui/EmptyState.vue';
import Modal from '@/shared/ui/Modal.vue';
import Notice from '@/shared/ui/Notice.vue';
import Skeleton from '@/shared/ui/Skeleton.vue';
import { adminApi } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { __, sprintf } from '@/shared/i18n';
import { useAppearanceStore } from '../stores/appearance';
import type { AppearanceVersion } from '../types';

/** Saved versions of the appearance; restoring one makes it current (and saved). */
const open = defineModel<boolean>('open', { default: false });

const store = useAppearanceStore();
const toasts = useToasts();
const versions = ref<AppearanceVersion[] | null>(null);
const busy = ref('');

watch(open, async (value) => {
  if (!value) {
    return;
  }

  versions.value = null;

  try {
    versions.value = await adminApi.appearanceHistory();
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
    versions.value = [];
  }
});

const presetLabel = (id: string) => store.payload?.presets.find((preset) => preset.id === id)?.label ?? id;

async function restore(id: string): Promise<void> {
  busy.value = id;

  try {
    await store.restore(id);
    toasts.success(__('Version restored.'));
    open.value = false;
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    busy.value = '';
  }
}
</script>

<template>
  <Modal v-model:open="open" :title="__('Saved versions')" :description="__('Every save is kept (the last 20). Restoring a version saves it as the current appearance.')">
    <Notice v-if="store.dirty" tone="warning" class="ag:mb-4">{{ __('Restoring a version discards your unsaved changes (you can still undo).') }}</Notice>
    <div v-if="versions === null" class="ag:grid ag:gap-2"><Skeleton v-for="n in 4" :key="n" height="3rem" /></div>
    <EmptyState v-else-if="versions.length === 0" icon="history" :title="__('No saved versions yet')" :description="__('Versions appear here after you save the appearance.')" />
    <ul v-else class="ag:divide-y ag:divide-border">
      <li v-for="version in versions" :key="version.id" class="ag:flex ag:items-center ag:justify-between ag:gap-3 ag:py-3">
        <div class="ag:min-w-0">
          <p class="ag:text-sm ag:font-medium ag:text-text">{{ version.date.formatted }}</p>
          <p class="ag:text-xs ag:text-muted">
            {{ presetLabel(version.preset) }} · {{ sprintf(__('%d changes'), version.changes) }}<template v-if="version.user"> · {{ version.user }}</template>
          </p>
        </div>
        <Badge v-if="version.current" tone="success" icon="check">{{ __('Current') }}</Badge>
        <Button v-else size="sm" variant="outline" :loading="busy === version.id" :disabled="busy !== '' && busy !== version.id" @click="restore(version.id)">{{ __('Restore') }}</Button>
      </li>
    </ul>
  </Modal>
</template>
