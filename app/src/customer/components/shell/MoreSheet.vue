<script setup lang="ts">
import { computed } from 'vue';
import Button from '@/shared/ui/Button.vue';
import Drawer from '@/shared/ui/Drawer.vue';
import IconButton from '@/shared/ui/IconButton.vue';
import NavMenu from '@/shared/ui/NavMenu.vue';
import UserCard from '@/shared/ui/UserCard.vue';
import ColorSchemeToggle from './ColorSchemeToggle.vue';
import { __, sprintf } from '@/shared/i18n';
import { useNavigation } from '../../composables/useNavigation';
import { useSession } from '../../stores/session';

/**
 * "More" of the phone tab bar (and the navigation sheet of the Classic menu button): a bottom sheet with
 * who is signed in, the whole navigation ("Log out" included) and, on the Canvas dashboard, the store
 * shortcuts its top bar leaves out on phones (store, cart, light/dark switch). Inside a theme the
 * theme's header has those.
 */
const open = defineModel<boolean>('open', { default: false });

/** Accessible name of the sheet ("More" by default). */
const props = withDefaults(defineProps<{ title?: string }>(), { title: '' });

const session = useSession();
const { tree, activeId } = useNavigation();
const cartCount = computed(() => session.boot.cart?.count ?? 0);
const dashboard = computed(() => session.mode === 'canvas' && session.layout.canvas_shell !== 'simple');
const showStore = computed(() => dashboard.value && Boolean(session.layout.show_store_link));
const showCart = computed(() => dashboard.value && session.layout.topbar_cart !== false && Boolean(session.boot.urls.cart));
const showScheme = computed(() => dashboard.value && Boolean(session.layout.topbar_theme_toggle));
</script>

<template>
  <Drawer v-model:open="open" side="bottom" :title="props.title || __('More')" hide-header>
    <template #default="{ close }">
      <div class="ag:flex ag:flex-col ag:gap-4 ag:p-4 ag:pt-2" data-ag-component="more-sheet">
        <div class="ag:flex ag:items-center ag:justify-between ag:gap-3">
          <UserCard v-if="session.user" :name="session.user.display_name" :email="session.user.email" :avatar="session.user.avatar" />
          <IconButton icon="x" :label="__('Close')" size="sm" class="ag:shrink-0" @click="close" />
        </div>

        <div v-if="showStore || showCart || showScheme" class="ag:flex ag:items-center ag:gap-2">
          <Button v-if="showStore" :href="session.boot.urls.shop" variant="outline" icon="store" class="ag:min-w-0 ag:flex-1">
            {{ __('Back to store') }}
          </Button>
          <Button v-if="showCart" :href="session.boot.urls.cart" variant="outline" icon="cart" class="ag:min-w-0 ag:flex-1">
            {{ cartCount ? sprintf(__('Cart (%d)'), cartCount) : __('Cart') }}
          </Button>
          <ColorSchemeToggle v-if="showScheme" class="ag:shrink-0" />
        </div>

        <NavMenu :items="tree" :active-id="activeId" :label="__('Account')" />
      </div>
    </template>
  </Drawer>
</template>
