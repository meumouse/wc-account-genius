<script setup lang="ts">
import { RouterView } from 'vue-router';
import NoticeArea from '../components/NoticeArea.vue';
import { useSession } from '../stores/session';

/** Login, registration and password recovery: a centered card (full screen in Canvas mode). */
const session = useSession();
</script>

<template>
  <div
    :class="['ag:flex ag:w-full ag:justify-center ag:px-4', session.mode === 'canvas' ? 'ag:min-h-screen ag:items-center ag:bg-background ag:py-10' : 'ag:py-6']"
    data-ag-layout="guest"
  >
    <div class="ag:flex ag:w-full ag:max-w-md ag:flex-col ag:gap-4">
      <a v-if="session.mode === 'canvas'" :href="session.boot.urls.home" class="ag:flex ag:justify-center">
        <img v-if="session.boot.store.logo" :src="session.boot.store.logo" :alt="session.boot.store.name" class="ag:h-12 ag:w-auto ag:object-contain" />
        <span v-else class="ag:text-xl ag:font-semibold ag:text-text">{{ session.boot.store.name }}</span>
      </a>
      <NoticeArea />
      <RouterView />
    </div>
  </div>
</template>
