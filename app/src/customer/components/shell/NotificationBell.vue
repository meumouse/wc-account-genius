<script setup lang="ts">
import { computed, ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgList, { type ListItem } from '@/shared/ui/AgList.vue';
import AgPopover from '@/shared/ui/AgPopover.vue';
import AgSpinner from '@/shared/ui/AgSpinner.vue';
import { iconButtonClasses } from '@/shared/ui/button';
import { customerApi } from '../../api';
import { __, _n, sprintf } from '@/shared/i18n';
import type { NotificationItem } from '../../types';

/**
 * The bell: a dot when something is unread; the panel lists the notifications (newest first), opens
 * the related page and marks them as read. Reloads each time it opens. `align` picks the edge of the
 * bell the panel lines up with, so it opens toward the room the shell has (into the page from a sidebar).
 */
withDefaults(defineProps<{ align?: 'start' | 'end' }>(), { align: 'end' });

const open = ref(false);
const items = ref<NotificationItem[]>([]);
const unread = ref(0);
const loading = ref(false);

/** `background`: the first load only feeds the unread dot, so it waits behind the screen's requests. */
async function load(background = false): Promise<void> {
  loading.value = true;

  try {
    const result = await customerApi.notifications(background);

    items.value = result.items;
    unread.value = result.unread;
  } catch {
    // The bell stays quiet when the list can't load.
  } finally {
    loading.value = false;
  }
}

async function markRead(id = ''): Promise<void> {
  try {
    const result = await customerApi.readNotifications(id);

    items.value = result.items;
    unread.value = result.unread;
  } catch {
    // Read state is a nicety.
  }
}

function toggle(base: () => void): void {
  base();

  if (!open.value) {
    return;
  }

  void load();
}

void load(true);

const list = computed<ListItem[]>(() =>
  items.value.slice(0, 20).map((item) => ({
    id: item.id,
    title: item.title,
    description: item.text,
    icon: item.icon || 'bell',
    tone: item.tone,
    meta: item.date.relative,
    highlight: !item.read,
    action: item.url ? { label: __('View'), href: item.url } : undefined,
  })),
);

function onListClick(event: MouseEvent): void {
  const row = (event.target as HTMLElement).closest('li');
  const index = row ? [...(row.parentElement?.children ?? [])].indexOf(row) : -1;
  const item = items.value[index];

  if (item && !item.read && (event.target as HTMLElement).closest('a')) {
    void markRead(item.id);
  }
}
</script>

<template>
  <AgPopover v-model:open="open" :align="align" :label="__('Notifications')" width="24rem" sheet data-ag-component="notifications">
    <template #trigger="{ toggle: base, attrs }">
      <button
        type="button"
        v-bind="attrs"
        :aria-label="unread ? sprintf(_n('Notifications: %d unread', 'Notifications: %d unread', unread), unread) : __('Notifications')"
        :class="[iconButtonClasses('outline', 'md', true), 'ag:relative ag:max-sm:size-10']"
        @click="toggle(base)"
      >
        <AgIcon icon="bell" :size="20" />
        <span v-if="unread" class="ag:absolute ag:right-0 ag:top-0.5 ag:flex ag:size-2.5 ag:rounded-full ag:bg-(--ag-notification-dot) ag:ring-2 ag:ring-(--ag-topbar-bg)" aria-hidden="true" />
      </button>
    </template>

    <div class="ag:flex ag:items-center ag:justify-between ag:gap-3 ag:border-b ag:border-(--ag-dropdown-border) ag:px-4 ag:py-3">
      <p class="ag:text-sm ag:font-semibold ag:text-text">{{ __('Notifications') }}</p>
      <div class="ag:flex ag:items-center ag:gap-1">
        <AgButton v-if="unread" variant="ghost" size="sm" @click="markRead()">{{ __('Mark all as read') }}</AgButton>
        <!-- A non-modal dialog shows its own way out, not only Escape and outside clicks. -->
        <AgIconButton icon="x" :label="__('Close')" size="sm" :tooltip="false" data-ag-action="notifications-close" @click="open = false" />
      </div>
    </div>
    <div class="ag:max-h-[min(26rem,60dvh)] ag:overflow-y-auto ag:px-4 ag:py-3" @click="onListClick">
      <div v-if="loading && !items.length" class="ag:flex ag:justify-center ag:py-6"><AgSpinner :size="20" /></div>
      <p v-else-if="!items.length" class="ag:py-6 ag:text-center ag:text-sm ag:text-muted">{{ __('No notifications yet.') }}</p>
      <AgList v-else :items="list" />
    </div>
  </AgPopover>
</template>
