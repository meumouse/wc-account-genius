<script setup lang="ts">
import { computed } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgDrawer from '@/shared/ui/AgDrawer.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgNavMenu from '@/shared/ui/AgNavMenu.vue';
import AgUserCard from '@/shared/ui/AgUserCard.vue';
import ColorSchemeToggle from './ColorSchemeToggle.vue';
import { __, sprintf } from '@/shared/i18n';
import { useNavigation } from '../../composables/useNavigation';
import { useSession } from '../../stores/session';

/**
 * "More" of the phone tab bar: a bottom sheet with who is signed in, the store shortcuts the top bar
 * leaves out on phones (store, cart, light/dark switch) and the whole navigation, "Log out" included.
 */
const open = defineModel<boolean>('open', { default: false });

const session = useSession();
const { tree, activeId } = useNavigation();
const cartCount = computed(() => session.boot.cart?.count ?? 0);
const showCart = computed(() => session.layout.topbar_cart !== false && Boolean(session.boot.urls.cart));
</script>

<template>
  <AgDrawer v-model:open="open" side="bottom" :title="__('More')" hide-header>
    <template #default="{ close }">
      <div class="ag:flex ag:flex-col ag:gap-4 ag:p-4 ag:pt-2" data-ag-component="more-sheet">
        <div class="ag:flex ag:items-center ag:justify-between ag:gap-3">
          <AgUserCard v-if="session.user" :name="session.user.display_name" :email="session.user.email" :avatar="session.user.avatar" />
          <AgIconButton icon="x" :label="__('Close')" size="sm" class="ag:shrink-0" @click="close" />
        </div>

        <div v-if="session.layout.show_store_link || showCart || session.layout.topbar_theme_toggle" class="ag:flex ag:items-center ag:gap-2">
          <AgButton v-if="session.layout.show_store_link" :href="session.boot.urls.shop" variant="outline" icon="store" class="ag:min-w-0 ag:flex-1">
            {{ __('Back to store') }}
          </AgButton>
          <AgButton v-if="showCart" :href="session.boot.urls.cart" variant="outline" icon="cart" class="ag:min-w-0 ag:flex-1">
            {{ cartCount ? sprintf(__('Cart (%d)'), cartCount) : __('Cart') }}
          </AgButton>
          <ColorSchemeToggle v-if="session.layout.topbar_theme_toggle" class="ag:shrink-0" />
        </div>

        <AgNavMenu :items="tree" :active-id="activeId" :label="__('Account')" />
      </div>
    </template>
  </AgDrawer>
</template>
