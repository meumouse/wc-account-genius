<script setup lang="ts">
import { computed, ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgNavMenu from '@/shared/ui/AgNavMenu.vue';
import StoreBrand from './StoreBrand.vue';
import { __ } from '@/shared/i18n';
import { useNavigation } from '../../composables/useNavigation';
import { useSession } from '../../stores/session';

/**
 * Sidebar of the Canvas dashboard: brand, grouped navigation and an optional highlight card.
 *
 * - `collapsed`: a rail of icons; with `hoverExpand` it widens over the content while the pointer (or
 *   the keyboard focus) is inside, without moving the page.
 * - `inDrawer`: rendered inside the phone/tablet drawer (full labels, a close button).
 */
const props = withDefaults(defineProps<{ collapsed?: boolean; hoverExpand?: boolean; inDrawer?: boolean }>(), {
  collapsed: false,
  hoverExpand: true,
  inDrawer: false,
});

defineEmits<{ close: [] }>();

const session = useSession();
const { tree, activeId } = useNavigation();

/** The menu opens with a group title; without merchant groups, a generic one (dashboard convention). */
const ungrouped = computed(() => !tree.value[0]?.group);

const peeking = ref(false);
const compact = computed(() => props.collapsed && !props.inDrawer && !peeking.value);

function peek(value: boolean): void {
  if (props.collapsed && props.hoverExpand && !props.inDrawer) {
    peeking.value = value;
  }
}

function onFocusOut(event: FocusEvent): void {
  if (!(event.currentTarget as HTMLElement).contains(event.relatedTarget as Node | null)) {
    peek(false);
  }
}

const card = computed(() => ({
  title: session.layout.sidebar_card_title ?? '',
  text: session.layout.sidebar_card_text ?? '',
  label: session.layout.sidebar_card_label ?? '',
  url: session.layout.sidebar_card_url ?? '',
}));
</script>

<template>
  <div
    :class="[
      'ag:flex ag:h-full ag:flex-col ag:bg-(--ag-sidebar-bg) ag:text-text ag:transition-[width,box-shadow] ag:duration-(--ag-duration)',
      inDrawer ? 'ag:w-full' : 'ag:border-r ag:border-(--ag-sidebar-border)',
      !inDrawer && collapsed && peeking ? 'ag:w-(--ag-sidebar-width) ag:shadow-xl' : '',
      !inDrawer && collapsed && !peeking ? 'ag:w-(--ag-sidebar-collapsed-width)' : '',
      !inDrawer && !collapsed ? 'ag:w-(--ag-sidebar-width)' : '',
    ]"
    data-ag-component="sidebar"
    @mouseenter="peek(true)"
    @mouseleave="peek(false)"
    @focusin="peek(true)"
    @focusout="onFocusOut"
  >
    <div :class="['ag:flex ag:h-16 ag:shrink-0 ag:items-center ag:gap-3 ag:lg:h-[4.75rem]', compact ? 'ag:justify-center ag:px-2' : 'ag:px-6']">
      <StoreBrand :compact="compact" />
      <AgIconButton v-if="inDrawer" icon="x" :label="__('Close', 'wc-account-genius')" size="sm" class="ag:ml-auto" @click="$emit('close')" />
    </div>

    <div :class="['ag:min-h-0 ag:flex-1 ag:overflow-y-auto ag:overscroll-contain ag:pb-6 ag:pt-6', compact ? 'ag:px-2' : 'ag:px-4']">
      <p v-if="ungrouped && !compact" aria-hidden="true" class="ag:px-3 ag:pb-3 ag:text-xs ag:uppercase ag:tracking-wider ag:text-(--ag-nav-group-text)" data-ag-component="nav-group">
        {{ __('Menu', 'wc-account-genius') }}
      </p>
      <AgNavMenu :items="tree" :active-id="activeId" :variant="compact ? 'icons' : 'list'" :label="__('Account', 'wc-account-genius')" />
    </div>

    <div v-if="card.title && !compact" class="ag:m-4 ag:mt-0 ag:rounded-(--ag-card-radius) ag:bg-(--ag-sidebar-card-bg) ag:p-4 ag:text-sm" data-ag-component="sidebar-card">
      <p class="ag:font-semibold ag:text-(--ag-sidebar-card-title)">{{ card.title }}</p>
      <p v-if="card.text" class="ag:mt-1 ag:text-muted">{{ card.text }}</p>
      <AgButton v-if="card.label && card.url" :href="card.url" size="sm" block class="ag:mt-3">{{ card.label }}</AgButton>
    </div>
  </div>
</template>
