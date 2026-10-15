import { reactive, type Component } from 'vue';
import { ArrowInDownSquareHalf, ArrowOutRightSquareHalf, Cart, CreditCard, Extension, Home, MapIcon, User } from '@boxicons/vue';
import type { IconPack, IconRef, IconSvg } from './types';

/**
 * Icons the plugin's own UI uses, imported statically so the bundle only carries these.
 * Keys are the kebab-case names of the Boxicons catalog (build/boxicons-catalog.ts).
 */
const components: Record<string, Component> = {
  'arrow-in-down-square-half': ArrowInDownSquareHalf,
  'arrow-out-right-square-half': ArrowOutRightSquareHalf,
  cart: Cart,
  'credit-card': CreditCard,
  extension: Extension,
  home: Home,
  map: MapIcon,
  user: User,
};

/**
 * Icons chosen at runtime (merchant settings, uploads). PHP inlines their SVG data in the boot payload;
 * the admin icon picker adds entries from the full catalog.
 */
const svgs = reactive(new Map<string, IconSvg>());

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

/** Register raw SVG data, keyed like iconKey() ("boxicons:cart:basic", "custom:12"). */
export function registerIconSvgs(data: Record<string, IconSvg>): void {
  for (const [key, svg] of Object.entries(data)) {
    svgs.set(key, svg);
  }
}

export function resolveIcon(ref: IconRef): { component: Component; pack: IconPack } | { svg: IconSvg } | null {
  const svg = svgs.get(iconKey(ref));

  if (svg) {
    return { svg };
  }

  if (ref.source === 'boxicons' && components[ref.name]) {
    return { component: components[ref.name], pack: ref.pack ?? 'basic' };
  }

  return null;
}

/** Shown when an icon can't be resolved (e.g. a deleted upload). */
export const fallbackIcon: Component = Extension;
