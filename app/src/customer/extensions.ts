import type * as VueModule from 'vue';
import type { App, Component } from 'vue';
import type { Router } from 'vue-router';
import { reactive } from 'vue';
import { client } from './api';
import { registerIconComponent } from '@/shared/icons/registry';
import { __, _n, sprintf } from '@/shared/i18n';

/** Dashboard widgets added by add-ons, keyed by widget id. */
export const extraWidgets = reactive<Record<string, Component>>({});

/** Global API the customer panel exposes to add-ons (`window.accountGenius`). */
export interface CustomerExtensionApi {
  version: string;
  vue: typeof VueModule;
  app: App;
  router: Router;
  /** Panel view for a content path: `registerRoute('/rewards/', Component)`. */
  registerRoute: (path: string, component: Component, nav?: string) => void;
  /** Dashboard widget; enable its id in the appearance layout (`dashboard_widgets`). */
  registerWidget: (id: string, component: Component) => void;
  registerIconComponent: typeof registerIconComponent;
  request: typeof client.request;
  i18n: { __: typeof __; _n: typeof _n; sprintf: typeof sprintf };
}

type AddonCallback = (api: CustomerExtensionApi) => void;

declare global {
  interface Window {
    accountGenius?: CustomerExtensionApi;
    accountGeniusAddons?: AddonCallback[] | { push: (callback: AddonCallback) => void };
  }
}

/**
 * Expose the extension API and run the add-on callbacks queued before the panel loaded:
 * `(window.accountGeniusAddons = window.accountGeniusAddons || []).push( api => … )`.
 */
export function setupCustomerExtensions(app: App, router: Router, vue: typeof VueModule): void {
  const api: CustomerExtensionApi = {
    version: window.accountGeniusCustomer?.version ?? '',
    vue,
    app,
    router,
    registerRoute: (path, component, nav) => {
      // Before the catch-all server route, so the add-on view wins.
      router.addRoute({ path: `/${path.replace(/^\/|\/$/g, '')}/`, component, meta: { nav: nav ?? path.replace(/\//g, '') } });
    },
    registerWidget: (id, component) => {
      extraWidgets[id] = component;
    },
    registerIconComponent,
    request: client.request,
    i18n: { __, _n, sprintf },
  };

  window.accountGenius = api;

  const queued = Array.isArray(window.accountGeniusAddons) ? window.accountGeniusAddons : [];

  window.accountGeniusAddons = { push: (callback: AddonCallback) => callback(api) };
  queued.forEach((callback) => callback(api));
}
