import type { IconData, IconRef } from '@/shared/icons/types';
import type { DateValue, Money, OrderSummary, PaymentMethod } from '@/shared/commerce';
import type { ToastPosition, ToastStyle } from '@/shared/composables/useToasts';
import type { UiPayload, ViewManifest } from '@/shared/nodes/types';

export * from '@/shared/commerce';

export interface AddressField {
  key: string;
  label: string;
  type: 'text' | 'email' | 'tel' | 'select' | 'radio' | 'textarea' | 'checkbox' | 'hidden' | 'number' | 'date';
  required: boolean;
  placeholder: string;
  autocomplete: string;
  width: 'full' | 'half';
  options: { value: string; label: string }[];
  value: string;
  reload: boolean;
}

export interface Address {
  type: 'billing' | 'shipping';
  country: string;
  fields: AddressField[];
  /** What saving does (e.g. it updates a subscription too). */
  notice?: string;
  /** Checkboxes shown under the fields; their state goes back with the save. */
  options?: { key: string; label: string; default: boolean }[];
  /** After a save: where to go instead of the addresses page. */
  return_to?: { endpoint: string; value: string } | null;
}

export interface AccountDetails {
  ui?: ViewManifest | null;
  /** Providers of plugins the customer can link (`Auth\Providers`). */
  connections?: AccountConnection[];
  first_name: string;
  last_name: string;
  display_name: string;
  email: string;
  /** The account phone, international (`+5511987654321`; user meta `user_phone`). */
  phone?: string;
  /** WhatsApp number and whether the customer confirmed it (module whatsapp_login). */
  whatsapp?: WhatsappState;
  /** Module google_login: the linked Google account, null when none. */
  google?: GoogleAccount | null;
  registered?: DateValue | null;
  password_changed?: boolean;
}

/** A block of a "sections" tab. */
export interface SectionBlock {
  id: string;
  /** A core block, or one an add-on offers (drawn from `ui`). */
  type: 'text' | 'cards' | 'faq' | 'cta' | 'links' | (string & {});
  /** Add-on blocks: their nodes. */
  ui?: UiPayload;
  title: string;
  /** Text blocks: rendered HTML. */
  html?: string;
  /** Call to action. */
  text?: string;
  label?: string;
  url?: string;
  items?: { icon?: IconRef | []; title?: string; text?: string; url?: string; question?: string; answer?: string; label?: string }[];
}

/** GET /customer/tabs/{id}. */
export interface TabContent {
  id: string;
  label: string;
  html: string;
  type: 'content' | 'sections';
  sections: SectionBlock[];
  icons: Record<string, IconData>;
}

/** A notification of the bell (GET /customer/notifications). */
export interface NotificationItem {
  id: string;
  type: string;
  title: string;
  text: string;
  url: string;
  icon: string;
  tone: 'neutral' | 'info' | 'success' | 'warning' | 'danger';
  read: boolean;
  date: DateValue & { relative: string };
}

/** A product of the "Buy again" widget. */
export interface BuyAgainProduct {
  id: number;
  name: string;
  url: string;
  image: string;
  price: string;
  add_to_cart_url: string;
}

/** A device the account is signed in on (GET /customer/sessions). */
export interface AccountSession {
  id: string;
  current: boolean;
  login: DateValue | null;
  expires: DateValue | null;
  ip: string;
  browser: string;
  os: string;
  device: 'desktop' | 'mobile' | 'tablet';
}

export interface PaymentMethods {
  methods: PaymentMethod[];
  ui?: ViewManifest | null;
  can_add: boolean;
  add_url: string;
  /** Ways to add a method, one per gateway (Payments\Method_Types::add_options()). */
  add_options?: { gateway: string; label: string; mode: 'server' | 'redirect' | 'component'; url: string }[];
  /** After a change: what else changed (e.g. the subscriptions now renew with another card). */
  notices?: { tone: 'success' | 'info' | 'error'; message: string }[];
}

/** Change between the last 30 days and the 30 before (percent, null without a base). */
export interface Trend {
  current: number;
  previous: number;
  change: number | null;
}

/** Something the customer should act on (an unpaid order, an expiring card…). */
export interface AttentionItem {
  id: string;
  type: string;
  tone: 'info' | 'success' | 'warning' | 'danger' | 'neutral';
  title: string;
  text: string;
  action: { label: string; url: string } | null;
}

export interface DashboardData {
  /** Nodes of the dashboard widgets described in PHP, by id. */
  widgets?: Record<string, UiPayload>;
  stats: {
    orders: number;
    total_spent: Money;
    downloads: number;
    pending_payment: number;
    subscriptions?: number;
    trends: { orders: Trend; spent: Trend };
  };
  spending: { month: string; label: string; total: number; formatted: string; orders: number }[];
  /** Spending of the whole chart period. */
  spending_total: Money;
  status_breakdown: (OrderSummary['status'] & { count: number })[];
  attention: AttentionItem[];
  next_renewal: { id: number; number: string; name: string; date: DateValue; days: number; total: Money; url: string } | null;
  recent_orders: OrderSummary[];
  buy_again?: BuyAgainProduct[];
}

export interface NavItem {
  id: string;
  label: string;
  icon: IconRef | [];
  css_class: string;
  path: string;
  url: string;
  new_tab: boolean;
  renderer: 'vue' | 'server' | 'link';
  endpoint?: string;
  /** Title of the navigation group (heading tab above it); empty for none. */
  group: string;
  /** Id of the item this one nests under (submenu); empty at the top level. */
  parent: string;
  /** Short text next to the label ("New"). */
  badge: string;
  /** Counter source (GET /customer/navigation/counts); empty for none. */
  count: string;
  highlight: boolean;
}

export interface CustomerUser {
  id: number;
  display_name: string;
  first_name: string;
  last_name: string;
  email: string;
  avatar: string;
  has_avatar: boolean;
}

export interface Layout {
  color_scheme: 'light' | 'dark' | 'auto';
  nav_position: 'left' | 'right' | 'top';
  nav_style: 'list' | 'pills' | 'icons' | 'divided';
  mobile_nav: 'drawer' | 'bottom_bar' | 'scroll';
  canvas_background: 'plain' | 'slanted' | 'gradient';
  orders_layout: 'rows' | 'table' | 'cards';
  list_pagination: 'load_more' | 'pages';
  toast_position: ToastPosition;
  toast_style: ToastStyle;
  /** Milliseconds before success and information toasts close ("0": only when closed). */
  toast_duration: string;
  container_width: string;
  show_user_card: boolean;
  /** Navigation item ids of the account menu (avatar menu of the top bar, site menu widget), in order. */
  user_menu: string[];
  /** Navigation item ids of the phone tab bar, in order ("More" comes after them); empty: the first screens of the navigation. */
  tab_bar: string[];
  canvas_logo: number;
  show_store_link: boolean;
  dashboard_widgets: string[];
  /** Width of each dashboard widget in the grid. */
  dashboard_sizes: Record<string, 'full' | 'two_thirds' | 'half' | 'third'>;
  show_breadcrumb: boolean;
  /** Canvas mode: "app" (sidebar + top bar) or "simple" (header + centered panel). */
  canvas_shell: 'app' | 'simple';
  /** Canvas dashboard on phones: "app" (tab bar and a "More" sheet) or "drawer" (menu button). */
  canvas_mobile_nav: 'app' | 'drawer';
  /** Canvas dashboard on phones: the top bar stays at the top while the page scrolls (default) or scrolls away. */
  topbar_sticky_mobile: boolean;
  sidebar_default: 'expanded' | 'collapsed';
  sidebar_hover_expand: boolean;
  topbar_theme_toggle: boolean;
  sidebar_card_title: string;
  sidebar_card_text: string;
  sidebar_card_label: string;
  sidebar_card_url: string;
  canvas_footer_text: string;
  /** Classic mode: "cards" (customer card + page card) or "flat" (straight on the theme page). */
  classic_shell: 'cards' | 'flat';
  classic_band: 'none' | 'slanted' | 'gradient' | 'solid';
  classic_band_height: string;
  auth_layout: 'split' | 'centered';
  topbar_cart: boolean;
  auth_title: string;
  auth_text: string;
}

/** `boot.modules.whatsapp_login` (Modules\Whatsapp_Login): sign in with a code sent by Joinotify. */
export interface WhatsappLoginConfig {
  /** Joinotify is active and can deliver codes. */
  ready: boolean;
  default_method?: 'whatsapp' | 'password';
  default_country?: string;
  /** Joinotify's marketing consent text, when the store asks for it; empty otherwise. */
  consent?: string;
  /** Registration confirms the number with a code. */
  verify_signup?: boolean;
  /** Signed in: the customer's number state. */
  account?: WhatsappState;
  code_length?: number;
  resend_after?: number;
}

/** `boot.modules.reviews` (Modules\Reviews): review requests. */
export interface ReviewsConfig {
  /** Show the dashboard notice. */
  dashboard_notice: boolean;
  /** Products waiting for a review (0 when the notice is off). */
  pending: number;
  /** Newest order they come from: a new order shows a dismissed notice again. */
  latest: number;
}

/** A product the customer can review (GET /customer/reviews). */
export interface PendingReview {
  product_id: number;
  name: string;
  image: string;
  url: string;
  order: { id: number; number: string };
  /** When the order reached the status that asks for reviews. */
  date: DateValue | null;
}

/** A review the customer wrote. */
export interface CustomerReview {
  id: number;
  product: { id: number; name: string; image: string; url: string };
  /** 1 to 5; 0 without stars. */
  rating: number;
  content: string;
  date: DateValue | null;
  /** "pending" while the store hasn't approved it. */
  status: 'approved' | 'pending';
  verified: boolean;
  reply: { author: string; content: string; date: DateValue | null } | null;
}

/** GET /customer/reviews (and the answers of POST /customer/reviews and /customer/reviews/skip). */
export interface ReviewsData {
  pending: PendingReview[];
  reviews: CustomerReview[];
  /** WooCommerce's star rating options. */
  rating: { enabled: boolean; required: boolean };
  /** POST /customer/reviews: the new review. */
  created?: CustomerReview | null;
}

/** Module google_login. */
export interface GoogleLoginConfig {
  /** Client id and secret set, over HTTPS. */
  ready: boolean;
  button_position?: 'top' | 'bottom';
  /** Signed in: the linked Google account, null when none. */
  account?: GoogleAccount | null;
  /** Signed in: whether this account may use Google (site managers may not). */
  allowed?: boolean;
}

/** The Google account linked to a customer. */
/** A way to sign in other than the password (PHP `Auth\Providers`). */
export interface AuthProvider {
  id: string;
  label: string;
  /** Label per screen (`register`). */
  labels?: Partial<Record<'login' | 'register', string>>;
  /** An icon reference (brand logo), or a mark the panel bundles. */
  mark: IconRef | 'google' | 'whatsapp' | '';
  /** `component`: drawn by the panel itself (WhatsApp's code form). */
  type: 'redirect' | 'component';
  position: 'above' | 'below';
  contexts: ('login' | 'register')[];
  /** REST URL the panel POSTs `context` to; the answer has the `url` to open. */
  start?: string;
  /** Or the URL to open per screen. */
  urls?: Partial<Record<'login' | 'register', string>>;
}

/** A provider the customer can link (the "Connected accounts" card). */
export interface AccountConnection {
  id: string;
  label: string;
  mark: IconRef | 'google' | 'whatsapp' | '';
  linked: boolean;
  /** What is linked (an e-mail, a name). */
  detail: string;
  link_url: string;
  can_unlink: boolean;
}

export interface GoogleAccount {
  email: string;
  linked_at: DateValue | null;
}

/** A customer's WhatsApp number and whether they confirmed it with a code. */
export interface WhatsappState {
  number: string;
  verified: boolean;
  verified_at: string | null;
}

/** Answer of POST /auth/whatsapp/request. */
export interface WhatsappCodeSent {
  /** Masked number the code went to. */
  phone: string;
  expires_in: number;
  resend_in: number;
  code_length: number;
}

/** Sample data of the appearance preview (Frontend\Preview_Data). */
export interface PreviewData {
  user: CustomerUser;
  /** Answer of each customer route, keyed by path relative to the namespace. */
  routes: Record<string, unknown>;
}

export interface BootPayload {
  user: CustomerUser | null;
  navigation: NavItem[];
  endpoints: Record<string, string>;
  modules: Record<string, Record<string, unknown>>;
  layout: Layout;
  icons: Record<string, IconData>;
  auth: {
    registration_enabled: boolean;
    generate_username: boolean;
    generate_password: boolean;
    /** WooCommerce's registration privacy text, with its [privacy_policy] and [terms] placeholders. */
    privacy_text: string;
    privacy_url: string;
    terms_url?: string;
    /** The phone on registration (General setting; the WhatsApp number with module whatsapp_login). */
    register_phone?: 'required' | 'optional' | 'hidden';
  } | null;
  reset: { login: string; key: string; valid: boolean } | null;
  notices: { tone: 'success' | 'info' | 'error'; message: string }[];
  /**
   * The store's brand, from the site settings unless the layout overrides it (Appearance\Site_Brand):
   * `name` and `tagline` (Settings → General), `logo` (Canvas logo, else the site logo), `icon` (site
   * icon, square). `country`: the store's country (ISO code), first in phone fields.
   */
  store: { name: string; tagline?: string; logo: string; icon?: string; auth_image?: string; country?: string };
  cart?: { count: number };
  urls: { home: string; shop: string; cart: string; account: string };
  /** Tabs of the order list after "All" (Customer\Order_Statuses::groups()); core tabs have no label. */
  order_groups?: { id: string; label: string; statuses: string[] }[];
  /** Ways to sign in other than the password, in order (sign-in screens only). */
  auth_providers?: AuthProvider[];
  /** Manifests of the views drawn from the boot payload (shell, dashboard, orders, downloads, addresses, login). */
  ui?: {
    version: number;
    views: Partial<Record<string, ViewManifest>>;
    /** Screens add-ons describe in PHP (Ui\Screens): routed to ScreenView. */
    screens?: { id: string; endpoint: string }[];
    /** Dashboard widgets described in PHP (Ui\Widgets): id => default size; nodes come with the dashboard data. */
    widgets?: Record<string, string>;
  };
}
