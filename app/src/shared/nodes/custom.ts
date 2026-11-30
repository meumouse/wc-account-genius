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
