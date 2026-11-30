import type { IconRef } from '@/shared/icons/types';
import type { ItemUi, UiPayload, ViewManifest } from '@/shared/nodes/types';
import type { ButtonVariant } from '@/shared/ui/button';
import type { BadgeTone } from '@/shared/ui/AgBadge.vue';

/**
 * Commerce shapes of the customer API (docs/api/customer.md), shared by the panel views and the
 * domain components of the library.
 */
export interface Money {
  amount: number;
  formatted: string;
}

export interface DateValue {
  iso: string;
  formatted: string;
}

export interface OrderStatus {
  key: string;
  label: string;
  tone: BadgeTone;
  /** Icon of the status (Features → Order statuses); empty when none. */
  icon?: IconRef | [];
}

/** Icon of an order status for AgBadge, or undefined. */
export function statusIcon(status: OrderStatus): IconRef | undefined {
  return status.icon && !Array.isArray(status.icon) ? status.icon : undefined;
}

export interface OrderAction {
  id: string;
  label: string;
  url: string;
  /** Set by plugins (`Account_Genius/Orders/Action_Meta`). */
  icon?: string;
  variant?: ButtonVariant;
  /** An action through the API: a button node with its request (reloads the order). */
  node?: UiPayload;
}

export interface OrderSummary {
  id: number;
  number: string;
  date: DateValue | null;
  status: OrderStatus;
  total: Money;
  item_count: number;
  actions: OrderAction[];
  /** Cells of columns plugins added to the orders table and nodes of `orders.row.meta`. */
  ui?: ItemUi;
}

export interface Download {
  id: string;
  /** Nodes of `downloads.item.actions`. */
  ui?: ItemUi;
  product: { id: number; name: string; url: string };
  name: string;
  url: string;
  order_id: number;
  remaining: number | null;
  expires: DateValue | null;
}

/** A line of an order or a subscription. */
export interface OrderItem {
  id: number;
  name: string;
  quantity: number;
  total: Money;
  image: string;
  permalink: string;
  meta: { label: string; value: string }[];
}

export interface Order extends Omit<OrderSummary, 'ui'> {
  /** Sections of the view after the plugins' changes. */
  ui?: ViewManifest | null;
  items: OrderItem[];
  totals: { key: string; label: string; value: string }[];
  payment_method: string;
  customer_note: string;
  billing_address: string[];
  shipping_address: string[];
  billing_email: string;
  billing_phone: string;
  notes: { id: number; date: DateValue; content: string }[];
  downloads: Download[];
  tracker: OrderTracker;
  /** Shipment tracking numbers (WooCommerce Shipment Tracking, Account_Genius/Orders/Tracking). */
  tracking: { carrier: string; number: string; url: string; date: DateValue | null }[];
  /** Invoices and other documents (Account_Genius/Orders/Documents). */
  documents: { label: string; url: string }[];
  /** Invoices from plugins, e.g. fiscal notes from an ERP (Account_Genius/Orders/Invoices). */
  invoices: OrderInvoice[];
  /** Subscriptions the order created, renewed or changed (Subscriptions module). */
  subscriptions?: SubscriptionSummary[];
}

/** An invoice of an order: number, date, a reference to copy (access key) and its files. */
export interface OrderInvoice {
  id: string;
  title: string;
  description: string;
  date: DateValue | null;
  reference: { label: string; value: string } | null;
  documents: { label: string; url: string }[];
}

/** Steps of an order and its state: active, completed, cancelled, refunded or failed. */
export interface OrderTracker {
  state: string;
  steps: { key: string; label: string; date: DateValue | null; done: boolean }[];
}

export interface AddressOverview {
  type: 'billing' | 'shipping';
  title: string;
  lines: string[];
}

export interface PaymentMethod {
  id: number;
  /** Nodes of `payment_methods.method.actions`. */
  ui?: ItemUi;
  type: string;
  gateway: string;
  label: string;
  brand: string;
  last4: string;
  expires: string;
  is_default: boolean;
  /** Drawn as a card face (brand and last digits) or with the icon of its type (Payments\Method_Types). */
  kind?: 'card' | 'other';
  /** Name of the token type ("Bank account", "PayPal"). */
  type_label?: string;
  icon?: IconRef | [];
  /** Lines describing the method (the PayPal e-mail, the bank). */
  details?: string[];
  /** Subscriptions module: subscriptions that renew with this method. */
  subscriptions?: number;
  /** Subscriptions module: subscriptions that renew with the customer's other methods of the gateway. */
  subscriptions_elsewhere?: number;
  /** Subscriptions module: false when it renews a subscription and there is no other method. */
  can_delete?: boolean;
  /** What deleting it changes, or why it can't be deleted. */
  delete_warning?: string;
}

/** WooCommerce Subscriptions (Subscriptions module). */

/** An action on a subscription or an item: a link Subscriptions processes, confirmed first when `confirm` is set. */
export interface SubscriptionAction extends OrderAction {
  confirm: string;
}

export interface SubscriptionSummary {
  id: number;
  number: string;
  /** First product, "and N more" when there are others. */
  name: string;
  status: OrderStatus;
  /** Still runs: active, pending, on hold or pending cancellation. */
  current: boolean;
  total: Money;
  /** Price with the billing period, e.g. "R$ 49,90 / month". */
  recurring: string;
  start: DateValue | null;
  next_payment: DateValue | null;
  end: DateValue | null;
  /** Set while a free trial runs. */
  trial_end: DateValue | null;
  /** Renews manually: the customer pays each renewal. */
  manual: boolean;
  item_count: number;
  /** A gift: the other side (the recipient for the purchaser, the purchaser for the recipient). */
  gift: { role: 'purchaser' | 'recipient'; name: string } | null;
  actions: SubscriptionAction[];
}

export interface SubscriptionItem extends OrderItem {
  /** Line total with the billing period. */
  line: string;
  /** Switch (upgrade or downgrade) and remove. */
  actions: SubscriptionAction[];
}

/** An order of a subscription and how it relates to it. */
export interface SubscriptionOrder extends OrderSummary {
  relation: { key: 'parent' | 'renewal' | 'early_renewal' | 'switch' | 'resubscribe'; label: string };
}

export interface Subscription extends SubscriptionSummary {
  ui?: ViewManifest | null;
  /** Start, last order, next payment, end, trial end: the ones that are set. */
  dates: { key: string; label: string; date: DateValue }[];
  /** The auto-renew toggle, when the store offers it for this subscription. */
  auto_renew: { enabled: boolean; can_toggle: boolean; staging: boolean } | null;
  items: SubscriptionItem[];
  totals: Order['totals'];
  /** Empty when there is no next payment. */
  payment_method: string;
  billing_address: string[];
  shipping_address: string[];
  billing_email: string;
  billing_phone: string;
  notes: Order['notes'];
  downloads: Download[];
  /** More downloads than listed (see the Downloads page). */
  downloads_more: boolean;
  related_orders: SubscriptionOrder[];
  related_orders_total: number;
  /** Renewing early in a dialog: what it charges and the links that do it. */
  early_renewal: {
    pay_url: string;
    checkout_url: string;
    totals: Order['totals'];
    next_payment: DateValue | null;
    payment: string;
  } | null;
}
