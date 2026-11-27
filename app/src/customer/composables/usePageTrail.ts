import { computed, provide } from 'vue';
import { useRoute } from 'vue-router';
import type { BreadcrumbItem } from '@/shared/ui/AgBreadcrumb.vue';
import { breadcrumbKey } from '@/shared/ui/breadcrumb';
import { __ } from '@/shared/i18n';
import { useNavigation } from './useNavigation';
import { useSession } from '../stores/session';

/**
 * Breadcrumb of the current page, from the navigation: the dashboard, the parent tab of a submenu item
 * and the active tab. Shells call it to provide the trail to `AgPageHeader` (layout option
 * `show_breadcrumb`); the page header adds its own title when the page is deeper than the tab.
 */
export function usePageTrail() {
  const session = useSession();
  const route = useRoute();
  const { tree, activeId } = useNavigation();

  const trail = computed<BreadcrumbItem[]>(() => {
    if (!session.layout.show_breadcrumb) {
      return [];
    }

    const home = tree.value.find((item) => item.id === 'dashboard');
    const items: BreadcrumbItem[] = [{ label: home?.label ?? __('Dashboard', 'wc-account-genius'), to: '/' }];
    const link = (item: { label: string; to?: string; href?: string }): BreadcrumbItem => ({ label: item.label, to: item.to, href: item.href, current: Boolean(item.to) && item.to === route.path });

    for (const item of tree.value) {
      if (item.id === activeId.value && item.id !== 'dashboard') {
        items.push(link(item));
      }

      const child = item.children?.find((entry) => entry.id === activeId.value);

      if (child) {
        items.push(link(item), link(child));
      }
    }

    return items;
  });

  provide(breadcrumbKey, trail);

  return trail;
}
