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
}

export interface OrderAction {
  id: string;
  label: string;
  url: string;
}

export interface OrderSummary {
  id: number;
  number: string;
  date: DateValue | null;
  status: OrderStatus;
  total: Money;
  item_count: number;
  actions: OrderAction[];
}

export interface Download {
  id: string;
  product: { id: number; name: string; url: string };
  name: string;
  url: string;
  order_id: number;
  remaining: number | null;
  expires: DateValue | null;
}

export interface Order extends OrderSummary {
  items: { id: number; name: string; quantity: number; total: Money; image: string; permalink: string; meta: { label: string; value: string }[] }[];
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
  type: string;
  gateway: string;
  label: string;
  brand: string;
  last4: string;
  expires: string;
  is_default: boolean;
}

/** WooCommerce Subscriptions (Subscriptions module). */
export interface SubscriptionSummary {
  id: number;
  number: string;
  status: OrderStatus;
  total: Money;
  /** Price with the billing period, e.g. "R$ 49,90 / month". */
  recurring: string;
  start: DateValue | null;
  next_payment: DateValue | null;
  end: DateValue | null;
  item_count: number;
  actions: OrderAction[];
}

export interface Subscription extends SubscriptionSummary {
  items: Order['items'];
  totals: Order['totals'];
  payment_method: string;
  billing_address: string[];
  shipping_address: string[];
  related_orders: OrderSummary[];
}
