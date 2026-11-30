<script setup lang="ts">
import { computed, defineComponent, Fragment, h, provide, useSlots, watch } from 'vue';
import type { Component, VNode } from 'vue';
import defaults from '../views/sections.json';
import AgNode from '@/shared/nodes/AgNode.vue';
import { nodeHostKey } from '@/shared/nodes/context';
import { customSectionComponents } from '@/shared/nodes/custom';
import type { ViewManifest, ViewSection } from '@/shared/nodes/types';
import { registerIconData } from '@/shared/icons/registry';

/**
 * The sections of a view, in the order and areas the server sent (`ui` of the view's answer, or
 * `boot.ui.views`), after plugins hid, moved, renamed, wrapped or replaced them and added nodes.
 * Without a manifest the view's default sections (`views/sections.json`) apply.
 *
 * The view keeps its own markup: each native section is a slot named after its id, which receives
 * the section's `props` (public props a plugin changed, such as `title`); the `layout` slot places
 * the areas: `<template #layout="{ area }"><component :is="area('main')" /></template>`. A section
 * moved to another area renders there with the same slot. `has(area)` says whether an area has
 * sections, to skip its wrapper.
 */
const props = defineProps<{ view: keyof typeof defaults | string; manifest?: ViewManifest | null; data?: unknown }>();
const emit = defineEmits<{ reload: [] }>();
const slots = useSlots();

provide(nodeHostKey, { reload: () => emit('reload'), replace: () => emit('reload') });

watch(
  () => props.manifest?.icons,
  (icons) => icons && !Array.isArray(icons) && registerIconData(icons),
  { immediate: true },
);

const sections = computed<ViewSection[]>(() => {
  if (props.manifest?.sections) {
    return props.manifest.sections;
  }

  const view = (defaults as Record<string, { sections: Record<string, string> }>)[props.view];

  return Object.entries(view?.sections ?? {}).map(([id, area]) => ({ id, area }));
});

/** One section: the view's slot, a registered component or a node, inside its wrapper node. */
function render(section: ViewSection, wide: string): VNode | null {
  const custom = customSectionComponents[`${props.view}:${section.id}`];
  let content: VNode | VNode[] | null = null;

  if (custom) {
    content = h(custom, { data: props.data, ...(section.props ?? {}) });
  } else if (section.node) {
    content = h(AgNode, { node: section.node });
  } else if (!section.component && slots[section.id]) {
    content = slots[section.id]!({ props: section.props ?? {} });
  }

  if (!content) {
    return null;
  }

  if (section.wrap) {
    const inner = content;

    content = h(AgNode, { node: section.wrap }, { default: () => inner });
  }

  if (section.wide && wide) {
    content = h('div', { class: wide }, [content]);
  }

  return h(Fragment, { key: section.id }, Array.isArray(content) ? content : [content]);
}

const areas = new Map<string, Component>();

/**
 * Component drawing the sections of an area. `wide` is the class given to sections a plugin marked
 * wide (`ag:@4xl:col-span-2` in a two-column grid).
 */
function area(name: string, options: { wide?: string } = {}): Component {
  const key = `${name}|${options.wide ?? ''}`;

  if (!areas.has(key)) {
    areas.set(
      key,
      defineComponent({
        name: `ViewArea-${name}`,
        setup: () => () => sections.value.filter((section) => section.area === name).map((section) => render(section, options.wide ?? '')),
      }),
    );
  }

  return areas.get(key)!;
}

const has = (name: string) => sections.value.some((section) => section.area === name);
</script>

<template>
  <slot name="layout" :area="area" :has="has" />
</template>
