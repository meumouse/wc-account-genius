<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgDrawer from '@/shared/ui/AgDrawer.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgNavMenu from '@/shared/ui/AgNavMenu.vue';
import AgUserCard from '@/shared/ui/AgUserCard.vue';
import MoreSheet from './shell/MoreSheet.vue';
import NotificationBell from './shell/NotificationBell.vue';
import SearchPalette from './shell/SearchPalette.vue';
import { useMediaQuery } from '@/shared/composables/useMediaQuery';
import { __ } from '@/shared/i18n';
import { useNavigation } from '../composables/useNavigation';
import { PHONE_QUERY, useTabBar } from '../composables/useTabBar';
import { useSession } from '../stores/session';

/**
 * Top of a narrow panel (Classic and the simple Canvas layout), in one compact card instead of a
 * stack: on the left the menu button (the current screen; `mobile_nav: drawer`) or the customer, on
 * the right the search and the notifications (`tools`, Classic cards). Below it, the scrolling tabs
 * (`scroll`). The menu opens as a bottom sheet on phones and as a side drawer in a narrow theme column
 * on a wider screen. With `bottom_bar` on a phone the shell's tab bar (shell/AppTabBar) navigates;
 * wider, the menu button does.
 */
const props = withDefaults(defineProps<{ tools?: boolean }>(), { tools: false });

const session = useSession();
const route = useRoute();
const { tree, activeId, active } = useNavigation();
const { visible: tabBar } = useTabBar();
const phone = useMediaQuery(PHONE_QUERY);
const open = ref(false);

const general = computed(() => session.settings('general') as { search?: boolean; notifications?: boolean });
const search = computed(() => props.tools && general.value.search !== false);
const notifications = computed(() => props.tools && general.value.notifications !== false);
const user = computed(() => (session.layout.show_user_card ? session.user : null));

const style = computed(() => {
  const value = session.layout.mobile_nav;

  if (value === 'bottom_bar') {
    return tabBar.value ? 'bar' : 'drawer';
  }

  return value === 'scroll' ? 'scroll' : 'drawer';
});

const header = computed(() => style.value === 'drawer' || Boolean(user.value) || search.value || notifications.value);

watch(() => route.fullPath, () => (open.value = false));
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-3 ag:@3xl:hidden" data-ag-component="mobile-nav">
    <div v-if="header" class="ag:flex ag:min-h-14 ag:items-center ag:gap-2 ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-nav-bg) ag:px-2 ag:py-1.5">
      <button
        v-if="style === 'drawer'"
        type="button"
        class="ag:flex ag:min-h-11 ag:min-w-0 ag:flex-1 ag:items-center ag:gap-2 ag:rounded-(--ag-nav-item-radius) ag:px-2 ag:text-left ag:text-sm ag:font-medium ag:text-(--ag-nav-item-text) ag:transition-colors ag:active:bg-(--ag-nav-item-hover-bg) ag:focus-visible:outline-2 ag:focus-visible:outline-primary"
        :aria-expanded="open"
        aria-haspopup="dialog"
        data-ag-action="open-navigation"
        @click="open = true"
      >
        <AgIcon :icon="active?.icon ?? 'menu'" :size="20" class="ag:shrink-0" />
        <span class="ag:min-w-0 ag:truncate">
          <span class="ag:sr-only">{{ __('Account menu') }}: </span>{{ active?.label ?? __('My account') }}
        </span>
        <AgIcon icon="chevron-down" :size="16" class="ag:ml-auto ag:shrink-0 ag:text-muted" />
      </button>
      <div v-else class="ag:min-w-0 ag:flex-1 ag:px-1">
        <AgUserCard v-if="user" :name="user.display_name" :avatar="user.avatar" :size="36" />
      </div>

      <SearchPalette v-if="search" compact />
      <NotificationBell v-if="notifications" />
    </div>

    <AgNavMenu v-if="style === 'scroll'" :items="tree" :active-id="activeId" orientation="horizontal" variant="pills" :label="__('Account')" />

    <!-- In the portal of the mount point, outside the container-query wrapper. -->
    <template v-if="style === 'drawer'">
      <MoreSheet v-if="phone" v-model:open="open" :title="__('Account menu')" />
      <AgDrawer v-else v-model:open="open" :title="__('Account menu')" hide-header>
        <div class="ag:flex ag:flex-col ag:gap-4 ag:p-4">
          <div class="ag:flex ag:items-center ag:justify-between ag:gap-2">
            <AgUserCard v-if="session.user" :name="session.user.display_name" :email="session.user.email" :avatar="session.user.avatar" />
            <AgIconButton icon="x" :label="__('Close')" @click="open = false" />
          </div>
          <AgNavMenu :items="tree" :active-id="activeId" :label="__('Account')" />
        </div>
      </AgDrawer>
    </template>
  </div>
</template>
