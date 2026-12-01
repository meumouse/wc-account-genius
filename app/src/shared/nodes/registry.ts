import type { Component } from 'vue';
import { customNodeComponents } from './custom';
import type { NodeLink } from './types';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgCopyField from '@/shared/ui/AgCopyField.vue';
import AgDescriptionList from '@/shared/ui/AgDescriptionList.vue';
import AgDivider from '@/shared/ui/AgDivider.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgLink from '@/shared/ui/AgLink.vue';
import AgList from '@/shared/ui/AgList.vue';
import AgMetricCard from '@/shared/ui/AgMetricCard.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgProgress from '@/shared/ui/AgProgress.vue';
import AgSection from '@/shared/ui/AgSection.vue';
import AgStatTile from '@/shared/ui/AgStatTile.vue';
import AgTimeline from '@/shared/ui/AgTimeline.vue';

/** Turns a link field into router or plain link props. */
export type LinkResolver = (link: NodeLink) => { to?: string; href?: string };

/** How a catalog name renders with a panel component. */
export interface NodeEntry {
  component: Component;
  /** Prop rendered as the text of the default slot (a button's label). */
  text?: string;
  /** Props holding nodes, rendered in the slot of the same name (a card's `actions`). */
  slots?: string[];
  /** Adapt the props (already in camelCase) to the component. */
  props?: (props: Record<string, unknown>, link: LinkResolver) => Record<string, unknown>;
  /** The component takes `href`/`to` from a link or navigate action (otherwise actions are clicks). */
  links?: boolean;
}

/**
 * The panel components behind the catalog of `Ui\Catalog`; `stack`, `grid`, `heading`, `text`,
 * `image` and `html` are drawn by `AgNode` itself. Both lists must match (tests/ui-test.php covers the
 * server side, AgNodeRenderer.test.ts this one).
 */
export const nodeRegistry: Record<string, NodeEntry> = {
  card: { component: AgCard, slots: ['actions', 'footer'] },
  section: { component: AgSection, slots: ['actions'] },
  notice: { component: AgNotice, text: 'text' },
  badge: { component: AgBadge, text: 'text' },
  button: { component: AgButton, text: 'label', links: true },
  link: { component: AgLink, text: 'label', links: true },
  icon: { component: AgIcon },
  description_list: { component: AgDescriptionList },
  list: {
    component: AgList,
    props: (props, link) => ({
      ...props,
      items: ((props.items as Record<string, unknown>[] | undefined) ?? []).map((item, index) => {
        const { link: target, ...rest } = item as Record<string, unknown> & { link?: NodeLink };

        return { id: String(item.id ?? index), ...rest, ...(target ? { action: { label: target.label, ...link(target) } } : {}) };
      }),
    }),
  },
  metric: { component: AgMetricCard, links: true },
  stat_tile: { component: AgStatTile },
  progress: { component: AgProgress },
  timeline: {
    component: AgTimeline,
    props: (props) => ({ ...props, items: ((props.items as Record<string, unknown>[] | undefined) ?? []).map((item, index) => ({ id: index, ...item })) }),
  },
  copy_field: { component: AgCopyField },
  empty_state: { component: AgEmptyState },
  divider: { component: AgDivider },
};

/** Names `AgNode` draws itself (`form` through `AgNodeForm`). */
export const primitiveNodes = ['stack', 'grid', 'heading', 'text', 'image', 'html', 'form'] as const;

/** Entry of a node name: a core component or one an add-on registered. */
export function nodeEntry(name: string): NodeEntry | null {
  return nodeRegistry[name] ?? (customNodeComponents[name] ? { component: customNodeComponents[name] } : null);
}

/** `trend_label` → `trendLabel`. */
export function camelProps(props: Record<string, unknown>): Record<string, unknown> {
  return Object.fromEntries(Object.entries(props).map(([key, value]) => [key.replace(/_([a-z0-9])/g, (_, char: string) => char.toUpperCase()), value]));
}
