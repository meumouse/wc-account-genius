<script setup lang="ts">
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import Icon from '@/shared/icons/Icon.vue';
import type { NavMenuItem } from '@/shared/ui/NavMenu.vue';
import { useTypingFocus } from '@/shared/composables/useTypingFocus';
import { __, _n, sprintf } from '@/shared/i18n';
import { useNavigation } from '../../composables/useNavigation';
import { useSession } from '../../stores/session';

/**
 * Tab bar of phones: up to four screens and "More", which opens the sheet with everything else. The
 * screens are the ones the merchant chose (layout option `tab_bar`, Navigation screen → Bottom bar on
 * phones) or, without a choice (or none this customer can open), the first screens of the navigation:
 * entries with a submenu, external links and "Log out" stay in the sheet. Tapping the current tab
 * scrolls its screen back to the top; the bar hides while a field has the keyboard.
 *
 * - Canvas dashboard: fixed to the bottom edge (4rem, its 1px border and the home indicator; the
 *   layout pads its column by as much).
 * - `floating` (Classic, simple Canvas): a rounded bar at the end of the panel that sticks to the
 *   bottom of the screen while the panel scrolls (sticky, not fixed), so it rests above the theme's
 *   footer instead of covering it.
 */
const MAX_TABS = 4;

defineProps<{ moreOpen: boolean; floating?: boolean }>();

defineEmits<{ more: [] }>();

const session = useSession();
const { tree, items, activeId } = useNavigation();
const typing = useTypingFocus();

const tabs = computed<NavMenuItem[]>(() => {
  const links = new Set(session.navigation.filter((item) => item.renderer === 'link').map((item) => item.id));
  const screen = (item: NavMenuItem) => !links.has(item.id) && item.id !== 'customer-logout' && Boolean(item.to || item.href);
  // The merchant's buttons (layout option `tab_bar`), among the screens this customer can open.
  const chosen = (session.layout.tab_bar ?? [])
    .map((id) => items.value.find((item) => item.id === id))
    .filter((item): item is NavMenuItem => Boolean(item && screen(item)));

  return (chosen.length ? chosen : tree.value.filter((item) => !item.children?.length && screen(item))).slice(0, MAX_TABS);
});

/** The current screen lives in the sheet: "More" is the active tab. */
const moreActive = computed(() => Boolean(activeId.value) && !tabs.value.some((tab) => tab.id === activeId.value));

/** The current tab again: back to the top of its screen (native tab bars do the same). */
function onTab(item: NavMenuItem): void {
  if (item.id === activeId.value) {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
}

function countLabel(item: NavMenuItem): string {
  return item.count ? sprintf(_n('%1$s, %2$d new', '%1$s, %2$d new', item.count), item.label, item.count) : item.label;
}

const tabClass =
  'ag:flex ag:h-16 ag:w-full ag:flex-col ag:items-center ag:justify-center ag:gap-1 ag:px-1 ag:text-xs ag:font-medium ag:select-none ' +
  'ag:focus-visible:outline-2 ag:focus-visible:-outline-offset-2 ag:focus-visible:outline-primary';
const pillClass = 'ag:relative ag:flex ag:h-8 ag:w-14 ag:items-center ag:justify-center ag:rounded-full ag:transition-[background-color,scale] ag:duration-(--ag-duration)';
</script>

<template>
  <!-- Fixed: in the portal of the mount point, outside the container that would trap it. Floating:
       in place, at the end of the panel. -->
  <Teleport defer to="[data-ag-portal]" :disabled="floating">
    <nav
      :aria-label="__('Account')"
      :class="
        floating
          ? [
              'ag:sticky ag:bottom-[calc(0.5rem+env(safe-area-inset-bottom))] ag:z-[9990] ag:mt-4 ag:overflow-hidden ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-nav-bg) ag:shadow-(--ag-dropdown-shadow)',
              'ag:transition-opacity ag:duration-(--ag-duration)',
              typing ? 'ag:invisible ag:opacity-0' : '',
            ]
          : [
              'ag:fixed ag:inset-x-0 ag:bottom-0 ag:z-[9990] ag:border-t ag:border-(--ag-topbar-border) ag:bg-(--ag-nav-bg) ag:pb-[env(safe-area-inset-bottom)] ag:pl-[env(safe-area-inset-left)] ag:pr-[env(safe-area-inset-right)]',
              'ag:transition-transform ag:duration-(--ag-duration)',
              typing ? 'ag:pointer-events-none ag:translate-y-full' : '',
            ]
      "
      :aria-hidden="typing ? 'true' : undefined"
      :inert="typing || undefined"
      data-ag-component="tab-bar"
      :data-ag-variant="floating ? 'floating' : undefined"
    >
      <ul class="ag:flex">
        <li v-for="item in tabs" :key="item.id" class="ag:min-w-0 ag:flex-1">
          <component
            :is="item.to ? RouterLink : 'a'"
            v-bind="item.to ? { to: item.to } : { href: item.href }"
            :class="[tabClass, 'ag:group', item.id === activeId ? 'ag:text-(--ag-nav-item-active-text)' : 'ag:text-(--ag-nav-item-text)']"
            :aria-current="item.id === activeId ? 'page' : undefined"
            :aria-label="item.count ? countLabel(item) : undefined"
            :data-ag-tab="item.id"
            @click="onTab(item)"
          >
            <span :class="[pillClass, item.id === activeId ? 'ag:bg-(--ag-nav-item-active-bg)' : 'ag:group-active:scale-95 ag:group-active:bg-(--ag-nav-item-hover-bg)']">
              <Icon :icon="item.icon ?? 'extension'" :size="22" />
              <span
                v-if="item.count"
                aria-hidden="true"
                class="ag:absolute ag:-top-1 ag:right-1.5 ag:flex ag:h-4.5 ag:min-w-4.5 ag:items-center ag:justify-center ag:rounded-full ag:bg-primary ag:px-1 ag:text-[10px] ag:font-semibold ag:leading-none ag:text-primary-contrast"
              >
                {{ item.count > 99 ? '99+' : item.count }}
              </span>
            </span>
            <span class="ag:max-w-full ag:truncate">{{ item.label }}</span>
          </component>
        </li>
        <li class="ag:min-w-0 ag:flex-1">
          <button
            type="button"
            :class="[tabClass, 'ag:group', moreActive || moreOpen ? 'ag:text-(--ag-nav-item-active-text)' : 'ag:text-(--ag-nav-item-text)']"
            :aria-expanded="moreOpen"
            aria-haspopup="dialog"
            data-ag-action="open-more"
            @click="$emit('more')"
          >
            <span :class="[pillClass, moreActive ? 'ag:bg-(--ag-nav-item-active-bg)' : 'ag:group-active:scale-95 ag:group-active:bg-(--ag-nav-item-hover-bg)']">
              <Icon icon="menu" :size="22" />
            </span>
            <span class="ag:max-w-full ag:truncate">{{ __('More') }}</span>
          </button>
        </li>
      </ul>
    </nav>
  </Teleport>
</template>
