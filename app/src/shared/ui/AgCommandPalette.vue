<script setup lang="ts">
import { computed, nextTick, ref, useId, watch } from 'vue';
import { useRouter } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgSpinner from './AgSpinner.vue';
import { useFocusTrap } from '@/shared/composables/useFocusTrap';
import { isCommitEnter } from './form';
import type { IconRef } from '@/shared/icons/types';
import { __ } from '@/shared/i18n';

export interface CommandItem {
  id: string;
  label: string;
  description?: string;
  icon?: IconRef | string | null;
  /** Router path inside the panel. */
  to?: string;
  /** Full URL. */
  href?: string;
}

export interface CommandGroup {
  label: string;
  items: CommandItem[];
}

/**
 * Search dialog (Ctrl K / ⌘K): a text field over grouped results. Arrow keys move through the results,
 * Enter opens the active one, Escape closes. The parent filters the results from `query`.
 */
const open = defineModel<boolean>('open', { default: false });
const query = defineModel<string>('query', { default: '' });

const props = withDefaults(defineProps<{ groups: CommandGroup[]; loading?: boolean; placeholder?: string }>(), { loading: false, placeholder: '' });

const id = `ag-command-${useId()}`;
const router = useRouter();
const panel = ref<HTMLElement | null>(null);
const input = ref<HTMLInputElement | null>(null);
const active = ref(0);

const flat = computed(() => props.groups.flatMap((group) => group.items));

const { onKeydown: trapKeydown } = useFocusTrap(open, panel, () => (open.value = false), () => input.value);

watch(query, () => (active.value = 0));
watch(open, async (value) => {
  if (value) {
    active.value = 0;
    await nextTick();
    input.value?.focus();
  }
});

function choose(item: CommandItem | undefined): void {
  if (!item) {
    return;
  }

  open.value = false;

  if (item.to) {
    void router.push(item.to);
  } else if (item.href) {
    window.location.href = item.href;
  }
}

function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
    event.preventDefault();

    const count = flat.value.length;

    if (count) {
      active.value = (active.value + (event.key === 'ArrowDown' ? 1 : -1) + count) % count;
      document.getElementById(`${id}-option-${active.value}`)?.scrollIntoView({ block: 'nearest' });
    }

    return;
  }

  if (event.key === 'Enter') {
    event.preventDefault();

    // An Enter that confirms an IME composition only finishes the text being typed.
    if (isCommitEnter(event)) {
      choose(flat.value[active.value]);
    }

    return;
  }

  trapKeydown(event);
}

/** Index of an item in the flat list (for ids and the active state). */
const indexOf = (item: CommandItem) => flat.value.indexOf(item);
</script>

<template>
  <Teleport defer to="[data-ag-portal]">
  <div v-if="open" class="ag:fixed ag:inset-0 ag:z-[99999] ag:flex ag:items-start ag:justify-center ag:p-3 ag:pt-[10vh] ag:sm:p-6 ag:sm:pt-[12vh]" data-ag-component="command-palette">
    <div class="ag:absolute ag:inset-0 ag:bg-(--ag-modal-overlay) ag:animate-ag-fade-in" @click="open = false" />
    <div
      ref="panel"
      role="dialog"
      aria-modal="true"
      :aria-label="__('Search')"
      class="ag:relative ag:flex ag:max-h-[75dvh] ag:w-full ag:max-w-xl ag:flex-col ag:overflow-hidden ag:rounded-(--ag-modal-radius) ag:bg-(--ag-modal-bg) ag:shadow-xl ag:animate-ag-slide-up"
      @keydown="onKeydown"
    >
      <div class="ag:flex ag:items-center ag:gap-3 ag:border-b ag:border-border ag:px-4">
        <AgIcon icon="search" :size="20" class="ag:shrink-0 ag:text-muted" />
        <input
          ref="input"
          v-model="query"
          type="text"
          role="combobox"
          aria-autocomplete="list"
          :aria-expanded="flat.length > 0"
          :aria-controls="`${id}-list`"
          :aria-activedescendant="flat.length ? `${id}-option-${active}` : undefined"
          :aria-label="__('Search')"
          enterkeyhint="search"
          :placeholder="placeholder || __('Search pages, orders and downloads…')"
          class="ag:h-14 ag:min-w-0 ag:flex-1 ag:bg-transparent ag:text-base ag:text-text ag:outline-none ag:placeholder:text-muted"
        />
        <AgSpinner v-if="loading" :size="18" />
        <kbd class="ag:hidden ag:rounded ag:border ag:border-border ag:px-1.5 ag:py-0.5 ag:text-[11px] ag:text-muted ag:sm:block">Esc</kbd>
      </div>
      <div :id="`${id}-list`" role="listbox" class="ag:min-h-0 ag:flex-1 ag:overflow-y-auto ag:p-2">
        <template v-for="group in groups" :key="group.label">
          <p v-if="group.items.length" class="ag:px-3 ag:pb-1 ag:pt-3 ag:text-xs ag:font-semibold ag:uppercase ag:tracking-wider ag:text-muted" role="presentation">{{ group.label }}</p>
          <div
            v-for="item in group.items"
            :id="`${id}-option-${indexOf(item)}`"
            :key="item.id"
            role="option"
            :aria-selected="indexOf(item) === active"
            :class="['ag:flex ag:cursor-pointer ag:items-center ag:gap-3 ag:rounded-control ag:px-3 ag:py-2.5', indexOf(item) === active ? 'ag:bg-(--ag-dropdown-item-hover-bg)' : '']"
            @mousemove="active = indexOf(item)"
            @click="choose(item)"
          >
            <AgIcon :icon="item.icon ?? 'arrow-right'" :size="18" class="ag:shrink-0 ag:text-muted" />
            <span class="ag:min-w-0 ag:flex-1">
              <span class="ag:block ag:truncate ag:text-sm ag:text-text">{{ item.label }}</span>
              <span v-if="item.description" class="ag:block ag:truncate ag:text-xs ag:text-muted">{{ item.description }}</span>
            </span>
            <AgIcon v-if="indexOf(item) === active" icon="chevron-right" :size="16" class="ag:text-muted" />
          </div>
        </template>
        <p v-if="!flat.length && !loading" class="ag:px-3 ag:py-8 ag:text-center ag:text-sm ag:text-muted">
          {{ query.trim().length ? __('Nothing found.') : __('Type to search.') }}
        </p>
      </div>
    </div>
  </div>
  </Teleport>
</template>
