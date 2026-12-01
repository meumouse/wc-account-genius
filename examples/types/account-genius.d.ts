/**
 * Types of the Account Genius customer panel API for add-ons written in TypeScript.
 *
 * Copy this file into your add-on (or reference it with `/// <reference path="…" />`). It describes
 * `window.accountGenius` (docs/extending.md, "JavaScript API — customer panel") and the shapes the
 * PHP side sends: nodes (`Ui\Ui`), view manifests (`Ui\Views`) and sign-in providers (`Auth\Providers`).
 * The panel ships its own Vue: take `vue` from the API instead of importing it.
 */

import type * as VueModule from 'vue';
import type { App, Component } from 'vue';
import type { Router } from 'vue-router';

export type IconRef = { source: 'boxicons'; name: string; pack?: 'basic' | 'filled' | 'brands' } | { source: 'custom'; id: number };
export type IconData = [viewBox: string, content: string] | { url: string };

/** What pressing a node does (PHP `Ui::open()`, `navigate()`, `request()`, `modal()`, `copy()`). */
export type NodeAction =
  | { type: 'link'; url: string; new_tab?: boolean }
  | { type: 'navigate'; endpoint: string; value?: string }
  | {
      type: 'request';
      method: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
      url: string;
      body?: unknown;
      confirm?: { title: string; message?: string; confirm_label?: string; danger?: boolean };
      then?: 'none' | 'reload' | 'replace' | 'redirect';
      success?: string;
    }
  | { type: 'modal'; title: string; description?: string; size?: 'sm' | 'md' | 'lg'; nodes: UiNode[] }
  | { type: 'copy'; value: string; message?: string };

/** A component described by the server (snake_case props). */
export interface UiNode {
  component: string;
  props?: Record<string, unknown>;
  children?: UiNode[];
  action?: NodeAction;
  key?: string;
}

/** `Ui::payload()`: nodes plus the data of their icons. */
export interface UiPayload {
  nodes: UiNode[];
  icons?: Record<string, IconData>;
}

/** A section of a view manifest (`View_Manifest`). */
export interface ViewSection {
  id: string;
  area: string;
  props?: Record<string, unknown>;
  node?: UiNode;
  wrap?: UiNode;
  component?: boolean;
  size?: string;
  wide?: boolean;
}

export interface ViewManifest {
  sections: ViewSection[];
  columns?: { key: string; label?: string; align?: 'right'; custom?: boolean }[];
  icons?: Record<string, IconData>;
}

/** A navigation item added from JavaScript. */
export interface ExtensionNavItem {
  id: string;
  label: string;
  path?: string;
  url?: string;
  icon?: IconRef | string;
  position?: number;
  group?: string;
  parent?: string;
  badge?: string;
  count?: string;
  highlight?: boolean;
}

/** Error of a failed request: `fields` holds the messages of a 422 answer. */
export interface ApiError extends Error {
  code: string;
  status: number;
  fields: Record<string, string>;
  data: Record<string, unknown>;
}

export interface CustomerExtensionApi {
  version: string;
  vue: typeof VueModule;
  app: App;
  router: Router;
  /** Session store: `user`, `navigation`, `layout`, `boot`, `settings(module)`, `endpointPath(key, value)`, `url(path)`. */
  session: {
    user: Record<string, unknown> | null;
    layout: Record<string, unknown>;
    boot: Record<string, unknown>;
    settings: (module: string) => Record<string, unknown>;
    endpointPath: (key: string, value?: string | number) => string;
    url: (path: string) => string;
  };
  registerRoute: (path: string, component: Component, nav?: string) => void;
  registerWidget: (id: string, component: Component) => void;
  registerNavItem: (item: ExtensionNavItem) => void;
  registerIconComponent: (name: string, component: Component) => void;
  /** Component of a node name declared in `Account_Genius/Ui/Catalog`. */
  registerNodeComponent: (name: string, component: Component) => void;
  /** Component of a view section (`View_Manifest::add_section()`, or a native one it replaces). */
  registerSectionComponent: (view: string, id: string, component: Component) => void;
  /** Component adding a payment method of a gateway in a dialog (`mode: component`). */
  registerPaymentAddComponent: (gateway: string, component: Component) => void;
  /** JSON request to `account-genius/v1` (nonce included); rejects with an `ApiError`. */
  request: <T = unknown>(method: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE', path: string, body?: unknown) => Promise<T>;
  useResource: <T>(loader: () => Promise<T>, sources?: VueModule.WatchSource[]) => {
    data: VueModule.Ref<T | null>;
    loading: VueModule.Ref<boolean>;
    /** Message of the failure, empty when none. */
    error: VueModule.Ref<string>;
    reload: () => Promise<void>;
  };
  toasts: Record<'success' | 'error' | 'info' | 'warning', (message: string, options?: { title?: string; timeout?: number }) => number>;
  i18n: {
    __: (text: string) => string;
    _n: (single: string, plural: string, count: number) => string;
    sprintf: (format: string, ...args: unknown[]) => string;
  };
  /** Panel components; `UiNodeRenderer` draws a `UiPayload` (`payload`, `nodes`, event `reload`). */
  ui: Record<string, Component>;
}

declare global {
  interface Window {
    accountGenius?: CustomerExtensionApi;
    accountGeniusAddons?: ((api: CustomerExtensionApi) => void)[] | { push: (callback: (api: CustomerExtensionApi) => void) => void };
  }
}
