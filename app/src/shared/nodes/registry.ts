import type { Component } from 'vue';
import { customNodeComponents } from './custom';
import type { NodeLink } from './types';
import Icon from '@/shared/icons/Icon.vue';
import Badge from '@/shared/ui/Badge.vue';
import Button from '@/shared/ui/Button.vue';
import Card from '@/shared/ui/Card.vue';
import CopyValue from '@/shared/ui/CopyValue.vue';
import DescriptionList from '@/shared/ui/DescriptionList.vue';
import Divider from '@/shared/ui/Divider.vue';
import EmptyState from '@/shared/ui/EmptyState.vue';
import Link from '@/shared/ui/Link.vue';
import List from '@/shared/ui/List.vue';
import MetricCard from '@/shared/ui/MetricCard.vue';
import Notice from '@/shared/ui/Notice.vue';
import Progress from '@/shared/ui/Progress.vue';
import Section from '@/shared/ui/Section.vue';
import StatTile from '@/shared/ui/StatTile.vue';
import Timeline from '@/shared/ui/Timeline.vue';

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
 * `image` and `html` are drawn by `UiNode` itself. Both lists must match (tests/ui-test.php covers the
 * server side, UiNodeRenderer.test.ts this one).
 */
export const nodeRegistry: Record<string, NodeEntry> = {
  card: { component: Card, slots: ['actions', 'footer'] },
  section: { component: Section, slots: ['actions'] },
  notice: { component: Notice, text: 'text' },
  badge: { component: Badge, text: 'text' },
  button: { component: Button, text: 'label', links: true },
  link: { component: Link, text: 'label', links: true },
  icon: { component: Icon },
  description_list: { component: DescriptionList },
  list: {
    component: List,
    props: (props, link) => ({
      ...props,
      items: ((props.items as Record<string, unknown>[] | undefined) ?? []).map((item, index) => {
        const { link: target, ...rest } = item as Record<string, unknown> & { link?: NodeLink };

        return { id: String(item.id ?? index), ...rest, ...(target ? { action: { label: target.label, ...link(target) } } : {}) };
      }),
    }),
  },
  metric: { component: MetricCard, links: true },
  stat_tile: { component: StatTile },
  progress: { component: Progress },
  timeline: {
    component: Timeline,
    props: (props) => ({ ...props, items: ((props.items as Record<string, unknown>[] | undefined) ?? []).map((item, index) => ({ id: index, ...item })) }),
  },
  copy_field: { component: CopyValue },
  empty_state: { component: EmptyState },
  divider: { component: Divider },
};

/** Names `UiNode` draws itself (`form` through `UiNodeForm`). */
export const primitiveNodes = ['stack', 'grid', 'heading', 'text', 'image', 'html', 'form'] as const;

/** Entry of a node name: a core component or one an add-on registered. */
export function nodeEntry(name: string): NodeEntry | null {
  return nodeRegistry[name] ?? (customNodeComponents[name] ? { component: customNodeComponents[name] } : null);
}

/** `trend_label` → `trendLabel`. */
export function camelProps(props: Record<string, unknown>): Record<string, unknown> {
  return Object.fromEntries(Object.entries(props).map(([key, value]) => [key.replace(/_([a-z0-9])/g, (_, char: string) => char.toUpperCase()), value]));
}
