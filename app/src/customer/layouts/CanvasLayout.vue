<script setup lang="ts">
import { computed } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgUserCard from '@/shared/ui/AgUserCard.vue';
import PanelShell from '../components/PanelShell.vue';
import { __ } from '@/shared/i18n';
import { useSession } from '../stores/session';

const session = useSession();

/** Decorative band behind the top of the panel (version 2's slanted background lives on here). */
const background = computed(() => session.layout.canvas_background);
</script>

<template>
  <div class="ag:relative ag:min-h-dvh ag:bg-background ag:pl-[env(safe-area-inset-left)] ag:pr-[env(safe-area-inset-right)]" data-ag-layout="canvas">
    <div
      v-if="background !== 'plain'"
      aria-hidden="true"
      :class="[
        'ag:pointer-events-none ag:absolute ag:inset-x-0 ag:top-0 ag:h-72',
        background === 'slanted' ? 'ag:bg-primary ag:[clip-path:polygon(0_0,100%_0,100%_70%,0_100%)]' : 'ag:bg-linear-to-b ag:from-primary/25 ag:to-transparent',
      ]"
    />

    <header class="ag:relative ag:z-10 ag:border-b ag:border-(--ag-header-border) ag:bg-(--ag-header-bg) ag:text-(--ag-header-text)" data-ag-component="header" data-ag-theme-color>
      <div class="ag:mx-auto ag:flex ag:items-center ag:justify-between ag:gap-4 ag:px-4 ag:py-3" :style="{ maxWidth: session.layout.container_width }">
        <a :href="session.boot.urls.home" class="ag:flex ag:min-w-0 ag:items-center ag:gap-3">
          <img v-if="session.boot.store.logo" :src="session.boot.store.logo" :alt="session.boot.store.name" class="ag:h-9 ag:w-auto ag:max-w-40 ag:object-contain" />
          <template v-else>
            <img v-if="session.boot.store.icon" :src="session.boot.store.icon" alt="" class="ag:size-8 ag:shrink-0 ag:rounded-control ag:object-contain" />
            <span class="ag:truncate ag:text-lg ag:font-semibold">{{ session.boot.store.name }}</span>
          </template>
        </a>
        <div class="ag:flex ag:items-center ag:gap-3">
          <span v-if="session.layout.show_store_link" class="ag:hidden ag:@2xl:contents">
            <AgButton :href="session.boot.urls.shop" variant="ghost" size="sm" icon="store">
              {{ __('Back to store') }}
            </AgButton>
          </span>
          <AgUserCard v-if="session.user" :name="session.user.display_name" :avatar="session.user.avatar" compact />
        </div>
      </div>
    </header>

    <div class="ag:relative ag:z-10 ag:mx-auto ag:px-4 ag:py-6 ag:@3xl:py-8" :style="{ maxWidth: session.layout.container_width }">
      <PanelShell />
    </div>
  </div>
</template>
