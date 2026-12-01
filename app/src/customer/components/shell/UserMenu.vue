<script setup lang="ts">
import { computed } from 'vue';
import AgAvatar from '@/shared/ui/AgAvatar.vue';
import AgDropdown, { type DropdownItem } from '@/shared/ui/AgDropdown.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import { __, sprintf } from '@/shared/i18n';
import { useNavigation } from '../../composables/useNavigation';
import { useSession } from '../../stores/session';

/** Avatar button of the top bar: who is signed in, the account menu items and "Log out". */
const session = useSession();
const { items } = useNavigation();

const LOGOUT = 'customer-logout';
/** Layout_Schema::USER_MENU, for a boot payload without the option. */
const DEFAULT_ITEMS = ['edit-account', 'edit-address', 'payment-methods', LOGOUT];

/**
 * Items of the `user_menu` layout option (Navigation screen → Account menu) the customer can reach
 * (only those in their navigation), in that order, then "Log out" after a separator.
 */
const menu = computed<DropdownItem[]>(() => {
  const ids = session.layout.user_menu ?? DEFAULT_ITEMS;
  const entry = (id: string): DropdownItem | null => {
    const item = items.value.find((candidate) => candidate.id === id);

    if (!item) {
      return null;
    }

    return { id: item.id, label: item.label, icon: item.icon ?? 'extension', to: item.to, href: item.to ? undefined : item.href, newTab: item.newTab, count: item.count };
  };
  const links = ids.filter((id) => id !== LOGOUT).map(entry).filter((item): item is DropdownItem => item !== null);
  const logout = ids.includes(LOGOUT) ? entry(LOGOUT) : null;

  if (!logout) {
    return links;
  }

  const last = { ...logout, danger: true };

  return links.length ? [...links, { id: 'separator', label: '', separator: true }, last] : [last];
});
</script>

<template>
  <AgDropdown v-if="session.user" :items="menu" :label="__('Account menu')" width="16rem" sheet data-ag-component="user-menu">
    <template #trigger="{ toggle, attrs }">
      <button
        type="button"
        v-bind="attrs"
        class="ag:flex ag:min-h-11 ag:items-center ag:gap-3 ag:rounded-full ag:text-sm ag:text-text ag:transition-colors ag:hover:text-primary ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-primary ag:sm:pr-1"
        :aria-label="sprintf(__('%s, account menu'), session.user.first_name || session.user.display_name)"
        @click="toggle"
      >
        <AgAvatar :src="session.user.avatar" :name="session.user.display_name" :size="44" />
        <span class="ag:hidden ag:max-w-36 ag:truncate ag:font-medium ag:md:inline">{{ session.user.first_name || session.user.display_name }}</span>
        <AgIcon icon="chevron-down" :size="16" class="ag:hidden ag:text-muted ag:md:block" />
      </button>
    </template>
    <template #header>
      <div class="ag:border-b ag:border-(--ag-dropdown-border) ag:px-4 ag:py-3">
        <p class="ag:truncate ag:text-sm ag:font-semibold ag:text-text">{{ session.user.display_name }}</p>
        <p class="ag:truncate ag:text-xs ag:text-muted">{{ session.user.email }}</p>
      </div>
    </template>
  </AgDropdown>
</template>
