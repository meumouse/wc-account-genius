import type * as VueModule from 'vue';
import type { App, Component } from 'vue';
import type { Router } from 'vue-router';
import { defineAsyncComponent, reactive } from 'vue';
import { client } from './api';
import ViewState from './components/ViewState.vue';
import type { useSession } from './stores/session';
import type { NavItem } from './types';
import { useResource } from '@/shared/composables/useResource';
import { useToasts } from '@/shared/composables/useToasts';
import Icon from '@/shared/icons/Icon.vue';
import { registerIconComponent } from '@/shared/icons/registry';
import type { IconRef } from '@/shared/icons/types';
import { __, _n, sprintf } from '@/shared/i18n';
import { nodeContextKey } from '@/shared/nodes/context';
import { registerNodeComponent, registerPaymentAddComponent, registerSectionComponent } from '@/shared/nodes/custom';
import Badge from '@/shared/ui/Badge.vue';
import Button from '@/shared/ui/Button.vue';
import Card from '@/shared/ui/Card.vue';
import DescriptionList from '@/shared/ui/DescriptionList.vue';
import EmptyState from '@/shared/ui/EmptyState.vue';
import Notice from '@/shared/ui/Notice.vue';
import PageHeader from '@/shared/ui/PageHeader.vue';
import Skeleton from '@/shared/ui/Skeleton.vue';
import StatTile from '@/shared/ui/StatTile.vue';

/** Dashboard widgets added by add-ons, keyed by widget id. */
export const extraWidgets = reactive<Record<string, Component>>({});

/** A navigation item added from JavaScript (server-side items come from the Navigation screen). */
export interface ExtensionNavItem {
  id: string;
  label: string;
  /** Path inside the panel, e.g. "rewards" (a view registered with registerRoute). */
  path?: string;
  /** External or full-page URL instead of a panel path. */
  url?: string;
  icon?: IconRef | string;
  /** Position in the menu (default: before the logout item). */
  position?: number;
  /** Group title (default: the group of the item it lands after). */
  group?: string;
  /** Id of the item to nest under (submenu). */
  parent?: string;
  /** Short text next to the label ("New"). */
  badge?: string;
  /** Counter source of GET /customer/navigation/counts (Account_Genius/Navigation/Count_Sources). */
  count?: string;
  highlight?: boolean;
}

/** Global API the customer panel exposes to add-ons (`window.accountGenius`). */
export interface CustomerExtensionApi {
  version: string;
  vue: typeof VueModule;
  app: App;
  router: Router;
  /** Session store: user, navigation, layout, module settings, endpoint paths. */
  session: ReturnType<typeof useSession>;
  /** Panel view for a path: `registerRoute('rewards', Component)`. */
  registerRoute: (path: string, component: Component, nav?: string) => void;
  /** Dashboard widget; enable its id in the layout (`dashboard_widgets`). */
  registerWidget: (id: string, component: Component) => void;
  /** Navigation item; pair it with registerRoute for a panel view. */
  registerNavItem: (item: ExtensionNavItem) => void;
  registerIconComponent: typeof registerIconComponent;
  /**
   * Component for a node name the server declares in `Account_Genius/Ui/Catalog` (`Ui::component()`):
   * it gets the node's props in camelCase and its child nodes in the default slot.
   */
  registerNodeComponent: typeof registerNodeComponent;
  /**
   * Component of a view section (`order`, `account`…): one a plugin added on the server
   * (`View_Manifest::add_section()`), or a native one it replaces. It gets `data` (what the view
   * loaded) and the section's props.
   */
  registerSectionComponent: typeof registerSectionComponent;
  /** Component that adds a payment method of a gateway in a dialog (`mode: component` of Account_Genius/Payment_Methods/Add). */
  registerPaymentAddComponent: typeof registerPaymentAddComponent;
  /** JSON request to a route of the account-genius/v1 namespace (nonce included). */
  request: typeof client.request;
  /** Load data with loading and error state: `const { data, loading, error, reload } = useResource(loader)`. */
  useResource: typeof useResource;
  toasts: ReturnType<typeof useToasts>;
  i18n: { __: typeof __; _n: typeof _n; sprintf: typeof sprintf };
  /**
   * Components of the panel, so add-on views look native and follow the appearance. `UiNodeRenderer`
   * draws the nodes a route built with `Ui` (PHP): `h(ui.UiNodeRenderer, { payload, onReload })`.
   */
  ui: Record<string, Component>;
}

/** Nodes render on demand: the renderer and the components it maps stay out of the first screen. */
const UiNodeRenderer = defineAsyncComponent(() => import('@/shared/nodes/UiNodeRenderer.vue'));

const ui = { Badge, Button, Card, DescriptionList, EmptyState, Icon, UiNodeRenderer, Notice, PageHeader, Skeleton, StatTile, ViewState };

/**
 * Names `ui` had up to 3.0.1, kept for the add-ons written for them.
 *
 * @deprecated 3.0.2 Use the names without the `Ag` prefix (`ui.Card`, `ui.UiNodeRenderer`).
 */
const legacyUi = {
  AgBadge: Badge,
  AgButton: Button,
  AgCard: Card,
  AgDescriptionList: DescriptionList,
  AgEmptyState: EmptyState,
  AgIcon: Icon,
  AgNodeRenderer: UiNodeRenderer,
  AgNotice: Notice,
  AgPageHeader: PageHeader,
  AgSkeleton: Skeleton,
  AgStatTile: StatTile,
};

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
export function setupCustomerExtensions(app: App, router: Router, vue: typeof VueModule, session: ReturnType<typeof useSession>): void {
  const api: CustomerExtensionApi = {
    version: window.accountGeniusCustomer?.version ?? '',
    vue,
    app,
    router,
    session,
    registerRoute: (path, component, nav) => {
      const clean = path.replace(/^\/|\/$/g, '');

      // Static paths outrank the catch-all server route, so the add-on view wins.
      router.addRoute({ path: `/${clean}/`, component, meta: { nav: nav ?? clean } });

      // Registered after the panel started on this path: show the view instead of the server one.
      if (router.currentRoute.value.name === 'server' && router.currentRoute.value.path === `/${clean}/`) {
        void router.replace(router.currentRoute.value.fullPath);
      }
    },
    registerWidget: (id, component) => {
      extraWidgets[id] = component;
    },
    registerNavItem: (item) => {
      if (session.navigation.some((entry) => entry.id === item.id)) {
        return;
      }

      const icon: IconRef | [] = typeof item.icon === 'string' ? { source: 'boxicons', name: item.icon } : (item.icon ?? []);
      const entry: NavItem = {
        id: item.id,
        label: item.label,
        icon,
        css_class: '',
        path: item.url ? '' : (item.path ?? item.id).replace(/^\/|\/$/g, ''),
        url: item.url ?? '',
        new_tab: false,
        renderer: item.url ? 'link' : 'vue',
        group: '',
        parent: item.parent ?? '',
        badge: item.badge ?? '',
        count: item.count ?? '',
        highlight: Boolean(item.highlight),
      };
      const logout = session.navigation.findIndex((nav) => nav.endpoint === 'customer-logout');
      const position = Math.max(0, Math.min(item.position ?? (logout === -1 ? session.navigation.length : logout), session.navigation.length));

      entry.group = item.group ?? session.navigation[position - 1]?.group ?? '';

      session.boot.navigation.splice(position, 0, entry);
    },
    registerIconComponent,
    registerNodeComponent,
    registerSectionComponent,
    registerPaymentAddComponent,
    request: client.request,
    useResource,
    toasts: useToasts(),
    i18n: { __, _n, sprintf },
    ui: { ...ui, ...legacyUi },
  };

  // Nodes reach REST routes of this site and panel screens by endpoint (Ui\Action).
  app.provide(nodeContextKey, {
    request: (method, url, body) => client.requestUrl(method, url, body),
    endpointPath: (endpoint, value = '') => session.endpointPath(endpoint, value),
  });

  window.accountGenius = api;

  const queued = Array.isArray(window.accountGeniusAddons) ? window.accountGeniusAddons : [];

  window.accountGeniusAddons = { push: (callback: AddonCallback) => callback(api) };
  queued.forEach((callback) => callback(api));
}
