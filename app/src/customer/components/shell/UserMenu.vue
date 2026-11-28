<script setup lang="ts">
import { computed } from 'vue';
import AgAvatar from '@/shared/ui/AgAvatar.vue';
import AgDropdown, { type DropdownItem } from '@/shared/ui/AgDropdown.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import { __, sprintf } from '@/shared/i18n';
import { useNavigation } from '../../composables/useNavigation';
import { useSession } from '../../stores/session';

/** Avatar button of the top bar: who is signed in, shortcuts to the account screens and "Log out". */
const session = useSession();
const { items } = useNavigation();

/** Account screens the customer can reach (only those in their navigation), then "Log out". */
const menu = computed<DropdownItem[]>(() => {
  const pick = (id: string, icon: string): DropdownItem[] => {
    const item = items.value.find((entry) => entry.id === id);

    return item ? [{ id: item.id, label: item.label, icon, to: item.to, href: item.to ? undefined : item.href }] : [];
  };
  const logout = pick('customer-logout', 'arrow-out-right-square-half').map((item) => ({ ...item, danger: true }));
  const links = [...pick('edit-account', 'user'), ...pick('edit-address', 'map'), ...pick('payment-methods', 'credit-card')];

  return logout.length && links.length ? [...links, { id: 'separator', label: '', separator: true }, ...logout] : [...links, ...logout];
});
</script>

<template>
  <AgDropdown v-if="session.user" :items="menu" :label="__('Account menu', 'wc-account-genius')" width="16rem" data-ag-component="user-menu">
    <template #trigger="{ toggle, attrs }">
      <button
        type="button"
        v-bind="attrs"
        class="ag:flex ag:min-h-11 ag:items-center ag:gap-3 ag:rounded-full ag:text-sm ag:text-text ag:transition-colors ag:hover:text-primary ag:focus-visible:outline-2 ag:focus-visible:outline-offset-2 ag:focus-visible:outline-primary ag:sm:pr-1"
        :aria-label="sprintf(__('%s, account menu', 'wc-account-genius'), session.user.first_name || session.user.display_name)"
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
