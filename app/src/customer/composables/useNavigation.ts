import { computed } from 'vue';
import { useRoute } from 'vue-router';
import type { NavMenuItem } from '@/shared/ui/AgNavMenu.vue';
import { useSession } from '../stores/session';
import type { NavItem } from '../types';

/**
 * Navigation items as menu entries: panel views route inside the app, endpoints rendered by PHP and
 * links load their URL. The active item follows `meta.nav` of the current route.
 */
export function useNavigation() {
  const session = useSession();
  const route = useRoute();

  function entry(item: NavItem): NavMenuItem {
    const path = item.path ? `/${item.path}/` : '/';
    const icon = Array.isArray(item.icon) ? null : item.icon;

    if (item.renderer === 'link') {
      return { id: item.id, label: item.label, href: item.url, newTab: item.new_tab, icon, cssClass: item.css_class };
    }

    if (item.renderer === 'server') {
      return { id: item.id, label: item.label, href: session.url(path), icon, cssClass: item.css_class };
    }

    return { id: item.id, label: item.label, to: path, icon, cssClass: item.css_class };
  }

  const items = computed(() => session.navigation.map(entry));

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

  const showIcons = computed(() => session.settings('general').show_nav_icons !== false);

  return { items, activeId, showIcons };
}
