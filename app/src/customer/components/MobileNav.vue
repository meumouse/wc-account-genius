<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgNavMenu from '@/shared/ui/AgNavMenu.vue';
import AgUserCard from '@/shared/ui/AgUserCard.vue';
import { __ } from '@/shared/i18n';
import { useNavigation } from '../composables/useNavigation';
import { useSession } from '../stores/session';

/** Navigation on phones: a menu button with a drawer, a bottom bar, or scrolling tabs. */
const session = useSession();
const route = useRoute();
const { items, activeId, showIcons } = useNavigation();
const open = ref(false);

/**
 * The bottom bar is for phones (viewport); a narrow panel on a wide screen (a theme column) gets the
 * menu button instead.
 */
const phoneQuery = window.matchMedia('(max-width: 767px)');
const isPhone = ref(phoneQuery.matches);
const onQuery = (event: MediaQueryListEvent) => (isPhone.value = event.matches);

phoneQuery.addEventListener('change', onQuery);
onBeforeUnmount(() => phoneQuery.removeEventListener('change', onQuery));

const style = computed(() => (session.layout.mobile_nav === 'bottom_bar' && !isPhone.value ? 'drawer' : session.layout.mobile_nav));
const active = computed(() => items.value.find((item) => item.id === activeId.value));

/** The bottom bar shows four items; the others live in the drawer behind "More". */
const barItems = computed(() => items.value.slice(0, 4));

watch(() => route.fullPath, () => (open.value = false));
</script>

<template>
  <div class="ag:@3xl:hidden" data-ag-component="mobile-nav">
    <AgNavMenu v-if="style === 'scroll'" :items="items" :active-id="activeId" orientation="horizontal" variant="pills" :show-icons="showIcons" :label="__('Account', 'wc-account-genius')" />

    <template v-else>
      <div v-if="style === 'drawer'" class="ag:flex ag:items-center ag:justify-between ag:gap-3 ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-nav-bg) ag:px-3 ag:py-2">
        <span class="ag:flex ag:min-w-0 ag:items-center ag:gap-2 ag:text-sm ag:font-medium ag:text-text">
          <AgIcon v-if="active?.icon" :icon="active.icon" :size="20" />
          <span class="ag:truncate">{{ active?.label ?? __('My account', 'wc-account-genius') }}</span>
        </span>
        <AgIconButton icon="menu" :label="__('Open the account menu', 'wc-account-genius')" @click="open = true" />
      </div>

      <!-- Bottom bar: fixed, in the portal of the mount point so tokens and the reset apply. -->
      <Teleport v-else defer to="[data-ag-portal]">
      <nav :aria-label="__('Account', 'wc-account-genius')" class="ag:fixed ag:inset-x-0 ag:bottom-0 ag:z-[9990] ag:border-t ag:border-(--ag-card-border) ag:bg-(--ag-nav-bg) ag:pb-[env(safe-area-inset-bottom)]">
        <ul class="ag:grid ag:grid-cols-5">
          <li v-for="item in barItems" :key="item.id">
            <component
              :is="item.to ? RouterLink : 'a'"
              v-bind="item.to ? { to: item.to } : { href: item.href }"
              :class="['ag:flex ag:flex-col ag:items-center ag:gap-0.5 ag:px-1 ag:py-2 ag:text-[11px]', item.id === activeId ? 'ag:text-(--ag-nav-item-active-text)' : 'ag:text-(--ag-nav-item-text)']"
              :aria-current="item.id === activeId ? 'page' : undefined"
            >
              <AgIcon :icon="item.icon ?? 'extension'" :size="22" />
              <span class="ag:max-w-full ag:truncate">{{ item.label }}</span>
            </component>
          </li>
          <li>
            <button type="button" class="ag:flex ag:w-full ag:flex-col ag:items-center ag:gap-0.5 ag:px-1 ag:py-2 ag:text-[11px] ag:text-(--ag-nav-item-text)" @click="open = true">
              <AgIcon icon="menu" :size="22" />
              {{ __('More', 'wc-account-genius') }}
            </button>
          </li>
        </ul>
      </nav>
      </Teleport>
    </template>

    <!-- Drawer, in the portal of the mount point (outside the container-query wrapper). -->
    <Teleport defer to="[data-ag-portal]">
    <div v-if="open" class="ag:fixed ag:inset-0 ag:z-[99999]" role="dialog" aria-modal="true" :aria-label="__('Account menu', 'wc-account-genius')" @keydown.escape="open = false">
      <div class="ag:absolute ag:inset-0 ag:bg-(--ag-modal-overlay) ag:animate-ag-fade-in" @click="open = false" />
      <div class="ag:absolute ag:inset-y-0 ag:left-0 ag:flex ag:w-[min(20rem,85vw)] ag:flex-col ag:gap-4 ag:overflow-y-auto ag:bg-(--ag-nav-bg) ag:p-4 ag:shadow-xl ag:animate-ag-slide-up">
        <div class="ag:flex ag:items-center ag:justify-between ag:gap-2">
          <AgUserCard v-if="session.user" :name="session.user.display_name" :email="session.user.email" :avatar="session.user.avatar" />
          <AgIconButton icon="x" :label="__('Close', 'wc-account-genius')" @click="open = false" />
        </div>
        <AgNavMenu :items="items" :active-id="activeId" :show-icons="showIcons" :label="__('Account', 'wc-account-genius')" />
      </div>
    </div>
    </Teleport>
  </div>
</template>
