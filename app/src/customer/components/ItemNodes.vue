<script setup lang="ts">
import { provide, watch } from 'vue';
import AgNode from '@/shared/nodes/AgNode.vue';
import { nodeHostKey } from '@/shared/nodes/context';
import type { UiPayload } from '@/shared/nodes/types';
import { registerIconData } from '@/shared/icons/registry';

/**
 * Nodes a plugin added to one item of a list (an order row, a download, a saved card), inline with
 * the item's own controls: no wrapper, unlike `AgNodeRenderer`. `reload` asks the view to fetch again.
 */
const props = defineProps<{ payload?: UiPayload | null }>();
const emit = defineEmits<{ reload: [] }>();

provide(nodeHostKey, { reload: () => emit('reload'), replace: () => emit('reload') });

watch(
  () => props.payload?.icons,
  (icons) => icons && !Array.isArray(icons) && registerIconData(icons),
  { immediate: true },
);
</script>

<template>
  <AgNode v-for="(node, index) in payload?.nodes ?? []" :key="node.key ?? index" :node="node" />
</template>
