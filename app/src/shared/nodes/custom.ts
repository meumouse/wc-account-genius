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

/** Components gateways register to add a payment method inside the panel, keyed by gateway id. */
export const paymentAddComponents = reactive<Record<string, Component>>({});

/**
 * Register the component that adds a payment method of a gateway in a dialog (`mode: component` of
 * `Account_Genius/Payment_Methods/Add`). It gets `gateway` and emits `added` (the list reloads) or
 * `cancel`.
 */
export function registerPaymentAddComponent(gateway: string, component: Component): void {
  paymentAddComponents[gateway] = markRaw(component);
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
