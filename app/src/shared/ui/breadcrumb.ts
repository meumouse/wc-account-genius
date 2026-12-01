import type { ComputedRef, InjectionKey } from 'vue';
import type { BreadcrumbItem } from './AgBreadcrumb.vue';

/**
 * Trail of the current page up to its navigation item, provided by the panel shell. `AgPageHeader`
 * shows it and adds its own title as the last step when the page is deeper than the item (an order
 * inside "Orders").
 */
export const breadcrumbKey: InjectionKey<ComputedRef<BreadcrumbItem[]>> = Symbol('ag-breadcrumb');
