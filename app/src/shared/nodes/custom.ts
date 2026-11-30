import { markRaw, reactive } from 'vue';
import type { Component } from 'vue';

/**
 * Components add-ons register for nodes (`window.accountGenius.registerNodeComponent()`), declared on
 * the server through `Account_Genius/Ui/Catalog`. Kept apart from `registry.ts` so registering one
 * doesn't pull the whole node renderer into the first screen.
 */
export const customNodeComponents = reactive<Record<string, Component>>({});

/**
 * Register the component of a node name. It receives the node's props in camelCase, its child nodes
 * in the default slot and, when the node has a click action, an `onClick` listener.
 */
export function registerNodeComponent(name: string, component: Component): void {
  customNodeComponents[name] = markRaw(component);
}

/** Components add-ons register for view sections, keyed `view:id`. */
export const customSectionComponents = reactive<Record<string, Component>>({});

/**
 * Register the component of a view section: a section a plugin added on the server
 * (`View_Manifest::add_section()`), or a native one it replaces. It receives `data` (what the view
 * loaded) and the section's props.
 */
export function registerSectionComponent(view: string, id: string, component: Component): void {
  customSectionComponents[`${view}:${id}`] = markRaw(component);
}
