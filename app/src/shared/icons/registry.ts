import { reactive, type Component } from 'vue';
import {
  ArrowInDownSquareHalf,
  ArrowOutRightSquareHalf,
  Bell,
  Calendar,
  Cart,
  Check,
  CheckCircle,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  Cog,
  CreditCard,
  Edit,
  Envelope,
  Extension,
  Eye,
  EyeSlash,
  Home,
  InfoCircle,
  Lock,
  MapIcon,
  Menu,
  Package,
  Plus,
  Search,
  Trash,
  User,
  X,
  XCircle,
  AlertTriangle,
  ArrowOutUpSquareHalf,
  DotsVertical,
  Copy,
  RefreshCw,
  Store,
  Palette,
  Desktop,
  Tablet,
  Mobile,
  Fullscreen,
  FullscreenExit,
  Sun,
  Moon,
  Undo,
  Redo,
  Grid,
  ArrowLeft,
  ArrowUpRight,
  Image as ImageIcon,
  Receipt,
  Minus,
  Shield,
  Key,
  Unlink,
  Clock,
  UserCircle,
  CursorClick,
  History,
  Swatch,
  Layout,
  Brush,
  Save,
  AlertCircle,
  Sidebar,
  Contrast,
  DotsHorizontal,
  ChevronUp,
  ArrowUp,
  ArrowDown,
  TrendingUp,
  TrendingDown,
  HelpCircle,
  Laptop,
  Devices,
  Globe,
  Truck,
  Wallet,
  BarChart,
  PieChart,
  Gift,
  Star,
  BellRing,
  Sparkles,
  Filter,
  List,
  Repeat,
  CalendarCheck,
  FileDetail,
  Phone,
  Message,
  Tag,
  ShoppingBag,
  Coin,
  Monitor,
  ArrowRight,
  Bolt,
} from '@boxicons/vue';
import type { IconData, IconPack, IconRef } from './types';

/**
 * Icons the plugin's own UI uses, imported statically so the bundle only carries these.
 * Keys are the kebab-case names of the Boxicons catalog (build/boxicons-catalog.ts).
 */
const components: Record<string, Component> = {
  'alert-triangle': AlertTriangle,
  'arrow-in-down-square-half': ArrowInDownSquareHalf,
  'arrow-out-right-square-half': ArrowOutRightSquareHalf,
  bell: Bell,
  calendar: Calendar,
  cart: Cart,
  check: Check,
  'check-circle': CheckCircle,
  'chevron-down': ChevronDown,
  'chevron-left': ChevronLeft,
  'chevron-right': ChevronRight,
  cog: Cog,
  'credit-card': CreditCard,
  edit: Edit,
  envelope: Envelope,
  extension: Extension,
  eye: Eye,
  'eye-slash': EyeSlash,
  home: Home,
  'info-circle': InfoCircle,
  lock: Lock,
  map: MapIcon,
  menu: Menu,
  package: Package,
  plus: Plus,
  search: Search,
  trash: Trash,
  'arrow-out-up-square-half': ArrowOutUpSquareHalf,
  user: User,
  x: X,
  'x-circle': XCircle,
  'dots-vertical': DotsVertical,
  'copy': Copy,
  'refresh-cw': RefreshCw,
  'store': Store,
  'palette': Palette,
  'desktop': Desktop,
  'tablet': Tablet,
  'mobile': Mobile,
  'fullscreen': Fullscreen,
  'fullscreen-exit': FullscreenExit,
  'sun': Sun,
  'moon': Moon,
  'undo': Undo,
  'redo': Redo,
  'grid': Grid,
  'arrow-left': ArrowLeft,
  'arrow-up-right': ArrowUpRight,
  image: ImageIcon,
  'receipt': Receipt,
  'minus': Minus,
  'shield': Shield,
  'key': Key,
  unlink: Unlink,
  'clock': Clock,
  'user-circle': UserCircle,
  'cursor-click': CursorClick,
  history: History,
  swatch: Swatch,
  layout: Layout,
  brush: Brush,
  save: Save,
  'alert-circle': AlertCircle,
  sidebar: Sidebar,
  contrast: Contrast,
  'dots-horizontal': DotsHorizontal,
  'chevron-up': ChevronUp,
  'arrow-up': ArrowUp,
  'arrow-down': ArrowDown,
  'trending-up': TrendingUp,
  'trending-down': TrendingDown,
  'help-circle': HelpCircle,
  laptop: Laptop,
  devices: Devices,
  globe: Globe,
  truck: Truck,
  wallet: Wallet,
  'bar-chart': BarChart,
  'pie-chart': PieChart,
  gift: Gift,
  star: Star,
  'bell-ring': BellRing,
  sparkles: Sparkles,
  filter: Filter,
  list: List,
  repeat: Repeat,
  'calendar-check': CalendarCheck,
  'file-detail': FileDetail,
  phone: Phone,
  message: Message,
  tag: Tag,
  'shopping-bag': ShoppingBag,
  coin: Coin,
  monitor: Monitor,
  'arrow-right': ArrowRight,
  bolt: Bolt,
};

/**
 * Icons chosen at runtime (merchant settings, uploads). PHP inlines their data in the boot payload;
 * the admin icon picker adds entries from the full catalog.
 */
const data = reactive(new Map<string, IconData>());

export function iconKey(ref: IconRef): string {
  return ref.source === 'custom' ? `custom:${ref.id}` : `boxicons:${ref.name}:${ref.pack ?? 'basic'}`;
}

/** Normalize a plain name ("cart") to a reference. */
export function toIconRef(icon: IconRef | string): IconRef {
  return typeof icon === 'string' ? { source: 'boxicons', name: icon } : icon;
}

/** Register a component for a Boxicons name (add-ons, or icons the plugin imports later). */
export function registerIconComponent(name: string, component: Component): void {
  components[name] = component;
}

/** Register resolved icon data, keyed like iconKey() ("boxicons:cart:basic", "custom:12"). */
export function registerIconData(entries: Record<string, IconData>): void {
  for (const [key, value] of Object.entries(entries)) {
    data.set(key, value);
  }
}

export type ResolvedIcon = { component: Component; pack: IconPack } | { svg: [string, string] } | { url: string } | null;

export function resolveIcon(ref: IconRef): ResolvedIcon {
  const found = data.get(iconKey(ref));

  if (Array.isArray(found)) {
    return { svg: found };
  }

  if (found && 'url' in found) {
    return { url: found.url };
  }

  if (ref.source === 'boxicons' && components[ref.name]) {
    return { component: components[ref.name], pack: ref.pack ?? 'basic' };
  }

  return null;
}

/** Shown when an icon can't be resolved (e.g. a deleted upload). */
export const fallbackIcon: Component = Extension;
