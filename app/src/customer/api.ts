import { createApiClient } from '@/shared/api/client';
import { __ } from '@/shared/i18n';
import { isPreview, previewTransport } from './preview';
import type { WhatsappState } from './types';
import type { AccountDetails, AccountSession, NotificationItem, TabContent, Address, AddressOverview, BootPayload, DashboardData, Download, Order, OrderSummary, PaymentMethods, ReviewsData, Subscription, SubscriptionSummary, WhatsappCodeSent } from './types';

const config = window.accountGeniusCustomer;

export const client = createApiClient({ restUrl: config?.restUrl ?? '/wp-json/account-genius/v1/', nonce: config?.nonce ?? '', transport: previewTransport });

/** One typed function per customer and auth route of account-genius/v1. */
export const customerApi = {
  bootstrap: () => client.request<BootPayload>('GET', 'customer/bootstrap'),
  dashboard: () => client.request<DashboardData>('GET', 'customer/dashboard'),

  /** Loaded after the first render for the menu counters: low priority, behind the screen's own data. */
  navigationCounts: () => client.request<{ counts: Record<string, number> }>('GET', 'customer/navigation/counts', undefined, { priority: 'low' }),

  orders: (page = 1, status = '', perPage = 10, filters: { search?: string; period?: string; order?: string } = {}) => {
    const query = new URLSearchParams({ page: String(page), per_page: String(perPage) });

    for (const [key, value] of Object.entries({ status, ...filters })) {
      if (value) {
        query.set(key, value);
      }
    }

    return client.requestPage<OrderSummary>(`customer/orders?${query.toString()}`);
  },
  orderStatuses: () => client.request<{ statuses: (OrderSummary['status'] & { count: number })[]; total: number }>('GET', 'customer/orders/statuses'),
  order: (id: number) => client.request<Order>('GET', `customer/orders/${id}`),
  downloads: () => client.request<Download[]>('GET', 'customer/downloads'),

  addresses: () => client.request<Partial<Record<'billing' | 'shipping', AddressOverview>>>('GET', 'customer/addresses'),
  /** `context`: the query of the page the form was opened on (e.g. `subscription`), for modules. */
  address: (type: string, country = '', context: Record<string, string> = {}) => {
    const query = new URLSearchParams(country ? { country } : {});

    for (const [key, value] of Object.entries(context)) {
      query.set(`context[${key}]`, value);
    }

    const search = query.toString();

    return client.request<Address>('GET', `customer/addresses/${type}${search ? `?${search}` : ''}`);
  },
  saveAddress: (type: string, values: Record<string, string>, context: Record<string, string> = {}, options: Record<string, boolean> = {}) =>
    client.request<Address>('PUT', `customer/addresses/${type}`, { ...values, context, options }),

  account: () => client.request<AccountDetails>('GET', 'customer/account'),
  saveAccount: (values: Record<string, string>) => client.request<AccountDetails>('PUT', 'customer/account', values),
  sessions: () => client.request<{ sessions: AccountSession[] }>('GET', 'customer/sessions'),
  signOutOthers: () => client.request<{ closed: number; sessions: AccountSession[] }>('DELETE', 'customer/sessions'),
  privacyRequest: (type: 'export' | 'erase') => client.request<{ sent: boolean; type: string }>('POST', `customer/privacy/${type}`),
  deleteAvatar: () => client.request<{ url: string }>('DELETE', 'customer/avatar'),

  paymentMethods: () => client.request<PaymentMethods>('GET', 'customer/payment-methods'),
  deletePaymentMethod: (id: number) => client.request<PaymentMethods>('DELETE', `customer/payment-methods/${id}`),
  defaultPaymentMethod: (id: number) => client.request<PaymentMethods>('POST', `customer/payment-methods/${id}/default`),
  /** Subscriptions module: renew with this method the subscriptions on the customer's other methods of its gateway. */
  paymentMethodSubscriptions: (id: number) => client.request<PaymentMethods>('POST', `customer/payment-methods/${id}/subscriptions`),

  subscriptions: () => client.request<SubscriptionSummary[]>('GET', 'customer/subscriptions'),
  subscription: (id: number) => client.request<Subscription>('GET', `customer/subscriptions/${id}`),
  subscriptionAutoRenew: (id: number, enabled: boolean) => client.request<Subscription>('POST', `customer/subscriptions/${id}/auto-renew`, { enabled }),

  /** Reviews module. */
  reviews: () => client.request<ReviewsData>('GET', 'customer/reviews'),
  createReview: (productId: number, rating: number, content: string) => client.request<ReviewsData>('POST', 'customer/reviews', { product_id: productId, rating, content }),
  skipReview: (productId: number) => client.request<ReviewsData>('POST', 'customer/reviews/skip', { product_id: productId }),

  tabContent: (id: string) => client.request<TabContent>('GET', `customer/tabs/${id}`),

  /** `background`: only the unread dot needs it (low priority); opening the bell asks at normal priority. */
  notifications: (background = false) =>
    client.request<{ items: NotificationItem[]; unread: number }>('GET', 'customer/notifications', undefined, background ? { priority: 'low' } : undefined),
  readNotifications: (id = '') => client.request<{ items: NotificationItem[]; unread: number }>('POST', 'customer/notifications/read', { id }),
  search: (q: string) => client.request<{ orders: OrderSummary[]; downloads: Download[]; subscriptions?: SubscriptionSummary[] }>('GET', `customer/search?q=${encodeURIComponent(q)}`),

  login: (login: string, password: string, remember: boolean) => client.request<{ user_id: number }>('POST', 'auth/login', { login, password, remember }),
  register: (values: { email: string; username?: string; password?: string; phone?: string; phone_code?: string; marketing_consent?: boolean }) => client.request<{ user_id: number }>('POST', 'auth/register', values),
  lostPassword: (login: string) => client.request<{ sent: boolean }>('POST', 'auth/lost-password', { login }),
  resetPassword: (login: string, key: string, password: string) => client.request<{ reset: boolean }>('POST', 'auth/reset-password', { login, key, password }),
  logout: () => client.request<{ redirect: string }>('POST', 'auth/logout'),
  googleStart: (remember: boolean) => client.request<{ url: string }>('POST', 'auth/google/start', { remember }),
  googleLink: () => client.request<{ url: string }>('POST', 'customer/google/link'),
  googleUnlink: () => client.request<{ google: null }>('DELETE', 'customer/google/link'),

  whatsappRequestCode: (phone: string) => client.request<WhatsappCodeSent>('POST', 'auth/whatsapp/request', { phone }),
  whatsappRegisterCode: (phone: string) => client.request<WhatsappCodeSent>('POST', 'auth/whatsapp/register-code', { phone }),
  whatsappAccountCode: (phone: string) => client.request<WhatsappCodeSent>('POST', 'customer/whatsapp/code', { phone }),
  whatsappConfirm: (phone: string, code: string) => client.request<WhatsappState>('POST', 'customer/whatsapp/confirm', { phone, code }),
  whatsappVerifyCode: (phone: string, code: string, remember: boolean) => client.request<{ user_id: number }>('POST', 'auth/whatsapp/verify', { phone, code, remember }),
};

/**
 * Upload a profile picture (multipart: the JSON client sends JSON bodies only).
 *
 * @param file Image file.
 */
export async function uploadAvatar(file: File): Promise<{ url: string }> {
  if (isPreview) {
    throw new Error(__('Changes are disabled in the preview.'));
  }

  const body = new FormData();

  body.append('file', file);

  const response = await fetch(`${(config?.restUrl ?? '').replace(/\/?$/, '/')}customer/avatar`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'X-WP-Nonce': config?.nonce ?? '' },
    body,
  });
  const data = await response.json().catch(() => null);

  if (!response.ok) {
    throw new Error(data?.message ?? 'Upload failed.');
  }

  return data as { url: string };
}
