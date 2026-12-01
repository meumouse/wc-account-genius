import type * as VueModule from 'vue';
import type { Component } from 'vue';
import { client } from './api';
import { registerFieldComponent } from './schema/registry';
import { __, _n, sprintf } from '@/shared/i18n';

/** Global API the admin panel exposes to add-ons (`window.accountGeniusAdminApi`). */
export interface AdminExtensionApi {
  version: string;
  vue: typeof VueModule;
  /**
   * Component of a settings field type, for fields an add-on declares in PHP with its own `type`.
   * The component receives `field` and `v-model`.
   */
  registerFieldComponent: (type: string, component: Component) => void;
  /** JSON request to a route of the account-genius/v1 namespace (nonce included). */
  request: typeof client.request;
  i18n: { __: typeof __; _n: typeof _n; sprintf: typeof sprintf };
}

type AdminAddonCallback = (api: AdminExtensionApi) => void;

declare global {
  interface Window {
    accountGeniusAdminApi?: AdminExtensionApi;
    accountGeniusAdminAddons?: AdminAddonCallback[] | { push: (callback: AdminAddonCallback) => void };
  }
}

/**
 * Expose the admin extension API and run the callbacks queued before the panel loaded:
 * `(window.accountGeniusAdminAddons = window.accountGeniusAdminAddons || []).push( api => … )`.
 * Scripts are enqueued on the `Account_Genius/Admin/Enqueue_Scripts` action.
 */
export function setupAdminExtensions(vue: typeof VueModule): void {
  const api: AdminExtensionApi = {
    version: window.accountGeniusAdmin?.version ?? '',
    vue,
    registerFieldComponent,
    request: client.request,
    i18n: { __, _n, sprintf },
  };

  window.accountGeniusAdminApi = api;

  const queued = Array.isArray(window.accountGeniusAdminAddons) ? window.accountGeniusAdminAddons : [];

  window.accountGeniusAdminAddons = { push: (callback: AdminAddonCallback) => callback(api) };
  queued.forEach((callback) => callback(api));
}
