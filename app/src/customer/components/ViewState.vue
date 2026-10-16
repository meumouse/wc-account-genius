<script setup lang="ts">
import AgButton from '@/shared/ui/AgButton.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import { __ } from '@/shared/i18n';

/** Loading skeleton and error state shared by the views; the slot renders once data is there. */
withDefaults(defineProps<{ loading: boolean; error: string; lines?: number }>(), { lines: 4 });

defineEmits<{ retry: [] }>();
</script>

<template>
  <div v-if="loading" class="ag:flex ag:flex-col ag:gap-3" aria-busy="true">
    <AgSkeleton v-for="line in lines" :key="line" height="3.5rem" rounded="card" />
  </div>
  <AgNotice v-else-if="error" tone="error" :title="__('Something went wrong', 'wc-account-genius')">
    {{ error }}
    <div class="ag:mt-3"><AgButton size="sm" variant="outline" icon="refresh-cw" @click="$emit('retry')">{{ __('Try again', 'wc-account-genius') }}</AgButton></div>
  </AgNotice>
  <slot v-else />
</template>
