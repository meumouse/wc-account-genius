<script setup lang="ts">
import { computed, ref, useId, watch } from 'vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgNavItem from './AgNavItem.vue';
import { __, sprintf } from '@/shared/i18n';
import type { IconRef } from '@/shared/icons/types';

export interface NavMenuItem {
  id: string;
  label: string;
  to?: string;
  href?: string;
  newTab?: boolean;
  icon?: IconRef | null;
  /** Short text next to the label ("New"). */
  badge?: string | number;
  /** Counter next to the label (hidden when zero). */
  count?: number | null;
  highlight?: boolean;
  cssClass?: string;
  /** Title of the group the item belongs to; consecutive items with the same title form a group. */
  group?: string;
  /** Submenu (one level). */
  children?: NavMenuItem[];
}

const props = withDefaults(
  defineProps<{
    items: NavMenuItem[];
    activeId?: string;
    orientation?: 'vertical' | 'horizontal';
    /**
     * "icons": a rail of icons; groups become dividers and submenus stay hidden. "divided": full-width
     * rows separated by lines, group titles on a tinted row (the Classic panel card).
     */
    variant?: 'list' | 'pills' | 'icons' | 'divided';
    showIcons?: boolean;
    /** Show the group titles (vertical menus). */
    groups?: boolean;
    label: string;
  }>(),
  { activeId: '', orientation: 'vertical', variant: 'list', showIcons: true, groups: true },
);

const uid = useId();

/** Consecutive items with the same group title. */
const sections = computed(() => {
  const list: { title: string; items: NavMenuItem[] }[] = [];

  for (const item of props.items) {
    const title = item.group ?? '';
    const last = list[list.length - 1];

    if (last && last.title === title) {
      last.items.push(item);
    } else {
      list.push({ title, items: [item] });
    }
  }

  return list;
});

/** Horizontal menus have no room for submenus: children follow their parent. */
const flat = computed(() => props.items.flatMap((item) => [item, ...(item.children ?? [])]));

const isBranchActive = (item: NavMenuItem) => (item.children ?? []).some((child) => child.id === props.activeId);

/** Open submenus: the one holding the current page opens by itself. */
const expanded = ref(new Set<string>());

watch(
  () => props.activeId,
  () => {
    for (const item of props.items) {
      if (isBranchActive(item) || (item.id === props.activeId && item.children?.length)) {
        expanded.value.add(item.id);
      }
    }
  },
  { immediate: true },
);

function toggle(id: string): void {
  const next = new Set(expanded.value);

  if (next.has(id)) {
    next.delete(id);
  } else {
    next.add(id);
  }

  expanded.value = next;
}

const iconFor = (item: NavMenuItem) => (props.showIcons || props.variant === 'icons' ? item.icon : null);
</script>

<template>
  <nav :aria-label="label" data-ag-component="nav-menu">
    <ul v-if="orientation === 'horizontal'" class="ag:flex ag:flex-row ag:gap-1 ag:overflow-x-auto ag:pb-1">
      <li v-for="item in flat" :key="item.id" class="ag:shrink-0">
        <AgNavItem
          :label="item.label"
          :to="item.to"
          :href="item.href"
          :new-tab="item.newTab"
          :icon="iconFor(item)"
          :badge="item.badge"
          :count="item.count"
          :highlight="item.highlight"
          :active="item.id === activeId"
          :variant="variant"
          :css-class="item.cssClass"
        />
      </li>
    </ul>

    <div v-else class="ag:flex ag:flex-col">
      <div
        v-for="(section, index) in sections"
        :key="`${index}-${section.title}`"
        :role="section.title ? 'group' : undefined"
        :aria-labelledby="section.title && variant !== 'icons' && groups ? `${uid}-group-${index}` : undefined"
        :aria-label="section.title && (variant === 'icons' || !groups) ? section.title : undefined"
        :class="
          variant === 'divided'
            ? index > 0 ? 'ag:border-t ag:border-(--ag-nav-group-divider)' : ''
            : index > 0 ? (variant === 'icons' ? 'ag:mt-2 ag:border-t ag:border-(--ag-nav-group-divider) ag:pt-2' : section.title && groups ? 'ag:mt-4' : 'ag:mt-1') : ''
        "
      >
        <p
          v-if="section.title && groups && variant !== 'icons'"
          :id="`${uid}-group-${index}`"
:class="[
            'ag:text-xs ag:font-semibold ag:uppercase ag:tracking-wider ag:text-(--ag-nav-group-text)',
            variant === 'divided' ? 'ag:border-b ag:border-(--ag-nav-group-divider) ag:bg-(--ag-nav-group-bg) ag:px-5 ag:py-3' : 'ag:px-3 ag:pb-2',
          ]"
          data-ag-component="nav-group"
        >
          {{ section.title }}
        </p>
        <ul :class="['ag:flex ag:flex-col', variant === 'divided' ? 'ag:divide-y ag:divide-(--ag-nav-group-divider)' : 'ag:gap-1', variant === 'icons' ? 'ag:items-center' : '']">
          <li v-for="item in section.items" :key="item.id">
            <div class="ag:relative">
              <AgNavItem
                :label="item.label"
                :to="item.to"
                :href="item.href"
                :new-tab="item.newTab"
                :icon="iconFor(item)"
                :badge="item.badge"
                :count="item.count"
                :highlight="item.highlight"
                :active="item.id === activeId"
                :branch-active="isBranchActive(item)"
                :variant="variant"
                :css-class="item.cssClass"
                :class="item.children?.length && variant !== 'icons' ? 'ag:pr-11' : ''"
              />
              <button
                v-if="item.children?.length && variant !== 'icons'"
                type="button"
                :aria-expanded="expanded.has(item.id)"
                :aria-controls="`${uid}-sub-${item.id}`"
                :aria-label="sprintf(expanded.has(item.id) ? __('Collapse %s', 'wc-account-genius') : __('Expand %s', 'wc-account-genius'), item.label)"
                class="ag:absolute ag:inset-y-0 ag:right-0 ag:flex ag:w-11 ag:items-center ag:justify-center ag:rounded-(--ag-nav-item-radius) ag:text-(--ag-nav-item-text) ag:transition-colors ag:hover:text-(--ag-nav-item-hover-text) ag:focus-visible:outline-2 ag:focus-visible:outline-offset-[-2px] ag:focus-visible:outline-primary"
                @click="toggle(item.id)"
              >
                <AgIcon icon="chevron-down" :size="18" :class="['ag:transition-transform ag:duration-(--ag-duration)', expanded.has(item.id) ? 'ag:rotate-180' : '']" />
              </button>
            </div>
            <ul v-if="item.children?.length && variant !== 'icons'" v-show="expanded.has(item.id)" :id="`${uid}-sub-${item.id}`" :class="['ag:flex ag:flex-col', variant === 'divided' ? 'ag:border-t ag:border-(--ag-nav-group-divider)' : 'ag:mt-1 ag:gap-0.5']">
              <li v-for="child in item.children" :key="child.id">
                <AgNavItem
                  :label="child.label"
                  :to="child.to"
                  :href="child.href"
                  :new-tab="child.newTab"
                  :badge="child.badge"
                  :count="child.count"
                  :highlight="child.highlight"
                  :active="child.id === activeId"
:variant="variant === 'pills' ? 'list' : variant"
                  :level="1"
                  :css-class="child.cssClass"
                />
              </li>
            </ul>
          </li>
        </ul>
      </div>
    </div>
  </nav>
</template>
