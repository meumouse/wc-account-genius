import { computed } from 'vue';
import { useRoute } from 'vue-router';
import type { NavMenuItem } from '@/shared/ui/AgNavMenu.vue';
import { customerApi } from '../api';
import { useSession } from '../stores/session';
import type { NavItem } from '../types';

/** The counters load once per page, whichever component asks first. */
let countsRequested = false;

/**
 * Navigation items as menu entries: panel views route inside the app, endpoints rendered by PHP and
 * links load their URL. The active item follows `meta.nav` of the current route.
 *
 * - `tree`: top-level entries with their submenu (`children`) and group title, for vertical menus;
 * - `items`: every entry in menu order (children after their parent), for flat menus (bottom bar,
 *   scrolling tabs) and lookups.
 */
export function useNavigation() {
  const session = useSession();
  const route = useRoute();

  function entry(item: NavItem): NavMenuItem {
    const path = item.path ? `/${item.path}/` : '/';
    const icon = Array.isArray(item.icon) ? null : item.icon;
    const extra = {
      icon,
      cssClass: item.css_class,
      group: item.group ?? '',
      badge: item.badge || undefined,
      count: item.count ? (session.counts[item.count] ?? null) : null,
      highlight: Boolean(item.highlight),
    };

    if (item.renderer === 'link') {
      return { id: item.id, label: item.label, href: item.url, newTab: item.new_tab, ...extra };
    }

    if (item.renderer === 'server') {
      return { id: item.id, label: item.label, href: session.url(path), ...extra };
    }

    return { id: item.id, label: item.label, to: path, ...extra };
  }

  const tree = computed<NavMenuItem[]>(() => {
    const ids = new Set(session.navigation.map((item) => item.id));
    const roots = session.navigation.filter((item) => !item.parent || !ids.has(item.parent));

    return roots.map((root) => {
      const children = session.navigation.filter((item) => item.parent === root.id).map(entry);

      return children.length ? { ...entry(root), children } : entry(root);
    });
  });

  const items = computed<NavMenuItem[]>(() => tree.value.flatMap((item) => [item, ...(item.children ?? []).map((child) => ({ ...child, group: item.group }))]));

  const activeId = computed(() => {
    const nav = String(route.meta.nav ?? '');
    const match = session.navigation.find((item) => item.id === nav || item.endpoint === nav);

    if (match) {
      return match.id;
    }

    // Server endpoints: the item whose path is the current path.
    const path = route.path.replace(/^\/|\/$/g, '');

    return session.navigation.find((item) => item.path && path.startsWith(item.path))?.id ?? '';
  });

  const active = computed(() => items.value.find((item) => item.id === activeId.value) ?? null);

  const showIcons = computed(() => session.settings('general').show_nav_icons !== false);

  if (!countsRequested && session.user && session.navigation.some((item) => item.count)) {
    countsRequested = true;
    customerApi
      .navigationCounts()
      .then((response) => session.setCounts(response.counts))
      .catch(() => {
        // Counters are a nicety: the menu works without them.
      });
  }

  return { items, tree, activeId, active, showIcons };
}
