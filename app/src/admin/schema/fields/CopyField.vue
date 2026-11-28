<script setup lang="ts">
import { computed } from 'vue';
import AgCopyField from '@/shared/ui/AgCopyField.vue';
import type { FieldDefinition } from '../../types';

/** Read-only value to paste into another service (a callback URL): the server computes it. */
const model = defineModel<unknown>();
defineProps<{ field: FieldDefinition; label?: string }>();

const value = computed(() => (typeof model.value === 'string' ? model.value : ''));
</script>

<template>
  <AgCopyField :value="value" />
</template>
