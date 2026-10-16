<script setup lang="ts">
import AgAvatar from './AgAvatar.vue';

withDefaults(defineProps<{ name: string; email?: string; avatar?: string; compact?: boolean }>(), { email: '', avatar: '', compact: false });
</script>

<template>
  <div class="ag:flex ag:min-w-0 ag:items-center ag:gap-3" data-ag-component="user-card">
    <AgAvatar :src="avatar" :name="name" :size="compact ? 32 : 44" />
    <div v-if="!compact" class="ag:min-w-0">
      <p class="ag:truncate ag:text-sm ag:font-semibold ag:text-text">{{ name }}</p>
      <p v-if="email" class="ag:truncate ag:text-xs ag:text-muted">{{ email }}</p>
    </div>
  </div>
</template>
