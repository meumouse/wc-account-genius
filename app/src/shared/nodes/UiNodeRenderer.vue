<script setup lang="ts">
import { provide, shallowRef, watch } from 'vue';
import UiNode from './UiNode.vue';
import { nodeHostKey } from './context';
import type { UiNode as UiNodeData, UiPayload } from './types';
import { registerIconData } from '@/shared/icons/registry';

/**
 * Renders nodes the server described with `Ui` (PHP) through the panel's own components, so add-ons
 * and modules change the panel by changing the API. Takes a `payload` (`Ui::payload()`: nodes plus
 * icon data) or plain `nodes`. Request actions with `then: 'reload'` emit `reload` (the host fetches
 * again); `then: 'replace'` swaps the tree for the nodes the route answers.
 */
const props = defineProps<{ payload?: UiPayload | null; nodes?: UiNodeData[] }>();
const emit = defineEmits<{ reload: [] }>();

const tree = shallowRef<UiNodeData[]>([]);

function load(next: UiPayload | UiNodeData[] | null | undefined): void {
  const payload = Array.isArray(next) ? { nodes: next } : next;

  if (payload?.icons && typeof payload.icons === 'object') {
    registerIconData(payload.icons);
  }

  tree.value = Array.isArray(payload?.nodes) ? payload.nodes : [];
}

watch(() => [props.payload, props.nodes] as const, () => load(props.payload ?? props.nodes), { immediate: true });

provide(nodeHostKey, { reload: () => emit('reload'), replace: load });
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-4" data-ag-component="nodes">
    <UiNode v-for="(node, index) in tree" :key="node.key ?? index" :node="node" />
  </div>
</template>
