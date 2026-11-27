import type { Router } from 'vue-router';
import { ApiError, type Transport } from '@/shared/api/client';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { isAgMessage, type EditorMessage, type PreviewMessage, type PreviewView } from '@/shared/preview/protocol';
import type { useSession } from './stores/session';
import type { OrderSummary } from './types';

/**
 * Preview mode (Frontend\Preview): the panel inside the appearance editor. Sample data answers the
 * customer routes, changes and page loads are blocked, and the editor drives the panel over
 * postMessage (live stylesheet, layout, screens, click-to-edit, sample toasts).
 */
const preview = window.accountGeniusCustomer?.preview ?? null;

export const isPreview = preview !== null;

/** Screens a route name stands for. */
const VIEWS: PreviewView[] = ['dashboard', 'orders', 'order', 'downloads', 'addresses', 'address', 'account', 'payment-methods', 'login', 'lost-password'];

/**
 * API transport of the preview: GET requests are answered from the sample data (content tabs come
 * from the server), everything else fails with a message.
 */
export const previewTransport: Transport | undefined = preview
  ? async (method, path) => {
      const [route, search = ''] = path.replace(/^\/+/, '').split('?');

      if (method !== 'GET') {
        throw new ApiError(__('Changes are disabled in the preview.', 'wc-account-genius'), 'account_genius_preview', 403);
      }

      if (route.startsWith('customer/tabs/')) {
        return undefined;
      }

      if (!(route in preview.data.routes)) {
        throw new ApiError(__('This screen has no sample data in the preview.', 'wc-account-genius'), 'account_genius_not_found', 404);
      }

      const data = preview.data.routes[route];

      if (route === 'customer/orders' && Array.isArray(data)) {
        const params = new URLSearchParams(search);
        const statuses = (params.get('status') ?? '').split(',').map((key) => key.replace(/^wc-/, '')).filter(Boolean);
        const term = (params.get('search') ?? '').replace(/^#/, '').toLowerCase();
        const perPage = Number(params.get('per_page') ?? 10);
        const page = Number(params.get('page') ?? 1);
        let items = (data as OrderSummary[]).filter((order) => (!statuses.length || statuses.includes(order.status.key)) && (!term || order.number.toLowerCase().includes(term)));

        if (params.get('order') === 'asc') {
          items = [...items].reverse();
        }

        return { data: items.slice((page - 1) * perPage, page * perPage), total: items.length, totalPages: Math.max(1, Math.ceil(items.length / perPage)) };
      }

      return { data };
    }
  : undefined;

/**
 * Connect the panel to the editor.
 *
 * @param router Panel router.
 * @param session Session store.
 */
export function setupPreview(router: Router, session: ReturnType<typeof useSession>): void {
  const mount = document.getElementById('ag-customer');

  if (!preview || !mount) {
    return;
  }

  const sampleUser = preview.data.user;
  const firstOrder = (preview.data.routes['customer/orders'] as OrderSummary[] | undefined)?.[0]?.id ?? 0;
  let theme: 'light' | 'dark' | null = null;
  let inspecting = false;
  let hovered: HTMLElement | null = null;
  const toasts = useToasts();
  let samples: number[] = [];
  // The editor sends the whole layout once connected: only later changes show samples.
  let ready = false;

  /**
   * Sample toasts, one per tone the panel uses: they stay open while the toast component is being
   * edited, and follow the layout duration after a toast layout option changes.
   */
  const showSamples = (keepOpen: boolean) => {
    hideSamples();

    const options = keepOpen ? { timeout: 0 } : {};

    samples = [
      toasts.success(__('Account details changed successfully.', 'wc-account-genius'), options),
      toasts.info(__('Changes are disabled in the preview.', 'wc-account-genius'), options),
      toasts.error(__('Passwords do not match.', 'wc-account-genius'), options),
    ];
  };

  const hideSamples = () => {
    samples.forEach((id) => toasts.dismiss(id));
    samples = [];
  };

  const post = (message: PreviewMessage) => window.parent.postMessage(message, window.location.origin);

  const style = (id: string) => {
    let element = document.getElementById(id) as HTMLStyleElement | null;

    if (!element) {
      element = document.createElement('style');
      element.id = id;
      document.head.appendChild(element);
    }

    return element;
  };

  const applyTheme = () => {
    mount.dataset.agTheme = theme ?? String(session.layout.color_scheme ?? 'light');
  };

  const paths: Record<string, () => string> = {
    dashboard: () => '/',
    orders: () => session.endpointPath('orders'),
    order: () => session.endpointPath('view-order', firstOrder),
    downloads: () => session.endpointPath('downloads'),
    addresses: () => session.endpointPath('edit-address'),
    address: () => session.endpointPath('edit-address', 'billing'),
    account: () => session.endpointPath('edit-account'),
    'payment-methods': () => session.endpointPath('payment-methods'),
  };

  function navigate(view: PreviewView): void {
    if (view === 'login' || view === 'lost-password') {
      session.boot.user = null;
      void router.push({ name: view });

      return;
    }

    session.boot.user = sampleUser;
    void router.push(paths[view]?.() ?? '/');
  }

  style('ag-preview-base').textContent =
    '.ag-inspecting #ag-customer,.ag-inspecting #ag-customer *{cursor:crosshair!important}' +
    '[data-ag-inspect-hover]{outline:2px solid #6366f1!important;outline-offset:2px!important}';

  window.addEventListener('message', (event: MessageEvent) => {
    if (event.origin !== window.location.origin || event.source !== window.parent || !isAgMessage<EditorMessage>(event.data)) {
      return;
    }

    const message = event.data;

    switch (message.type) {
      case 'ag:css':
        style('ag-preview-css').textContent = message.css;
        break;
      case 'ag:layout': {
        const layout = session.boot.layout as unknown as Record<string, unknown>;
        const toastChanged = Object.keys(message.layout).some((key) => key.startsWith('toast_') && message.layout[key] !== layout[key]);

        Object.assign(session.boot.layout, message.layout);
        applyTheme();

        if (toastChanged && ready) {
          showSamples(false);
        }
        break;
      }
      case 'ag:theme':
        theme = message.theme;
        applyTheme();
        break;
      case 'ag:highlight':
        if (message.targets.includes('toast')) {
          showSamples(true);
        } else if (samples.length) {
          hideSamples();
        }

        style('ag-preview-highlight').textContent = message.targets.length
          ? `${message.targets.map((name) => `#ag-customer [data-ag-component="${CSS.escape(name)}"]`).join(',')}{outline:2px dashed #f59e0b!important;outline-offset:2px!important}`
          : '';
        break;
      case 'ag:inspect':
        inspecting = message.enabled;
        document.documentElement.classList.toggle('ag-inspecting', inspecting);
        hovered?.removeAttribute('data-ag-inspect-hover');
        break;
      case 'ag:navigate':
        navigate(message.view);
        break;
    }
  });

  // Click-to-edit: the hovered component is outlined, a click selects it.
  document.addEventListener('mouseover', (event) => {
    if (!inspecting) {
      return;
    }

    const element = (event.target as Element | null)?.closest<HTMLElement>('[data-ag-component]') ?? null;

    if (element !== hovered) {
      hovered?.removeAttribute('data-ag-inspect-hover');
      element?.setAttribute('data-ag-inspect-hover', '');
      hovered = element;
    }
  });

  document.addEventListener(
    'click',
    (event) => {
      if (!inspecting) {
        return;
      }

      event.preventDefault();
      event.stopPropagation();

      const components: string[] = [];
      let element = (event.target as Element | null)?.closest<HTMLElement>('[data-ag-component]') ?? null;

      while (element && mount.contains(element)) {
        components.push(element.dataset.agComponent ?? '');
        element = element.parentElement?.closest<HTMLElement>('[data-ag-component]') ?? null;
      }

      post({ type: 'ag:select', components: components.filter(Boolean) });
    },
    true,
  );

  // The preview never leaves the page: links the router does not handle and forms do nothing.
  window.addEventListener('click', (event) => {
    if (!event.defaultPrevented && (event.target as Element | null)?.closest?.('a[href]')) {
      event.preventDefault();
    }
  });
  document.addEventListener('submit', (event) => event.preventDefault(), true);

  // The guest screens exist only while the sample customer is logged out.
  router.beforeEach((to) => {
    const guest = to.name === 'login' || to.name === 'lost-password';

    if (!session.user && !guest) {
      return { name: 'login' };
    }

    return true;
  });

  router.afterEach((to) => {
    const name = String(to.name ?? '');

    post({ type: 'ag:route', view: (VIEWS as string[]).includes(name) ? (name as PreviewView) : null });
  });

  applyTheme();
  void router.isReady().then(() => {
    ready = true;
    post({ type: 'ag:ready' });
  });
}
