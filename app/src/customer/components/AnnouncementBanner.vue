<script setup lang="ts">
import { computed, ref } from 'vue';
import AgBanner from '@/shared/ui/AgBanner.vue';
import { useSession } from '../stores/session';
import ViewSections from './ViewSections.vue';

/**
 * The store announcement (Dashboard settings) at the top of every page. Dismissing hides that text in
 * this browser; a new text shows again. Plugins add their own notices from PHP (region
 * `shell.announcements`), shown below it on every page.
 */
const session = useSession();
const settings = computed(() => session.settings('dashboard') as { announcement_text?: string; announcement_tone?: 'info' | 'success' | 'warning'; announcement_label?: string; announcement_url?: string });
const text = computed(() => (settings.value.announcement_text ?? '').trim());

/** Short hash of the text: the key of the dismissal. */
const key = computed(() => {
  let hash = 0;

  for (const char of text.value) {
    hash = (hash * 31 + char.charCodeAt(0)) | 0;
  }

  return `ag-announcement-${hash}`;
});

function readDismissed(): boolean {
  try {
    return window.localStorage.getItem(key.value) === '1';
  } catch {
    return false;
  }
}

const dismissed = ref(readDismissed());

function dismiss(): void {
  dismissed.value = true;

  try {
    window.localStorage.setItem(key.value, '1');
  } catch {
    // Storage blocked: hidden for this page only.
  }
}
</script>

<template>
  <ViewSections view="shell" :manifest="session.boot.ui?.views.shell">
    <template #layout="{ area }">
      <AgBanner
        v-if="text && !dismissed"
        :text="text"
        :tone="settings.announcement_tone ?? 'info'"
        :action-label="settings.announcement_label"
        :action-url="settings.announcement_url"
        @dismiss="dismiss"
      />
      <component :is="area('announcements')" />
    </template>
  </ViewSections>
</template>
