<script setup lang="ts">
import AgAvatar from './AgAvatar.vue';

/**
 * Who is signed in: avatar, name and e-mail. `stacked` centers a large avatar above the text (the
 * customer card of the Classic panel), with an `avatar-actions` slot laid over the avatar's corners.
 */
withDefaults(defineProps<{ name: string; email?: string; avatar?: string; compact?: boolean; stacked?: boolean; size?: number; avatarOnly?: boolean }>(), {
  email: '',
  avatar: '',
  compact: false,
  stacked: false,
  size: 0,
  avatarOnly: false,
});
</script>

<template>
  <div v-if="stacked" class="ag:flex ag:min-w-0 ag:flex-col ag:items-center ag:gap-3 ag:text-center" data-ag-component="user-card">
    <div class="ag:relative">
      <AgAvatar :src="avatar" :name="name" :size="size || 104" class="ag:ring-4 ag:ring-(--ag-card-bg)" />
      <slot name="avatar-actions" />
    </div>
    <div v-if="!avatarOnly" class="ag:w-full ag:min-w-0">
      <p class="ag:truncate ag:text-base ag:font-semibold ag:text-text">{{ name }}</p>
      <p v-if="email" class="ag:truncate ag:text-sm ag:text-muted">{{ email }}</p>
    </div>
  </div>
  <div v-else class="ag:flex ag:min-w-0 ag:items-center ag:gap-3" data-ag-component="user-card">
    <AgAvatar :src="avatar" :name="name" :size="size || (compact ? 32 : 44)" />
    <div v-if="!compact" class="ag:min-w-0">
      <p class="ag:truncate ag:text-sm ag:font-semibold ag:text-text">{{ name }}</p>
      <p v-if="email" class="ag:truncate ag:text-xs ag:text-muted">{{ email }}</p>
    </div>
  </div>
</template>
