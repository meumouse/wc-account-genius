<script setup lang="ts">
import { ref } from 'vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import { useSession } from '../stores/session';

/** WooCommerce notices queued for this page (after "order again", a payment, a redirect…). */
const session = useSession();
const notices = ref(session.boot.notices.map((notice, index) => ({ ...notice, id: index })));
</script>

<template>
  <div v-if="notices.length" class="ag:flex ag:flex-col ag:gap-2" data-ag-component="notice-area">
    <AgNotice v-for="notice in notices" :key="notice.id" :tone="notice.tone" dismissible @dismiss="notices = notices.filter((item) => item.id !== notice.id)">
      {{ notice.message }}
    </AgNotice>
  </div>
</template>
