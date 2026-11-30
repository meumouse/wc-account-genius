<script setup lang="ts">
import { computed, inject, ref } from 'vue';
import { nodeContextKey, nodeHostKey } from './context';
import { camelProps, nodeEntry } from './registry';
import type { NodeLink, UiNode, UiPayload } from './types';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgModal from '@/shared/ui/AgModal.vue';

/**
 * One node of a tree the server described (`Ui\Node`): the panel component of its catalog name, with
 * its props, child nodes, slot nodes and action. Layout and text nodes (`stack`, `grid`, `heading`,
 * `text`, `image`, `html`) are drawn here. Unknown names render nothing. The default slot goes after
 * the child nodes (a view section a plugin wrapped in this node).
 */
const props = defineProps<{ node: UiNode }>();

const context = inject(nodeContextKey, null);
const host = inject(nodeHostKey, null);
const toasts = useToasts();

const raw = computed<Record<string, unknown>>(() => (props.node.props && !Array.isArray(props.node.props) ? props.node.props : {}));
const entry = computed(() => nodeEntry(props.node.component));
const action = computed(() => props.node.action);
const children = computed(() => props.node.children ?? []);

const busy = ref(false);
const confirming = ref(false);
const modalOpen = ref(false);

const str = (key: string): string => (typeof raw.value[key] === 'string' ? (raw.value[key] as string) : '');

function linkProps(link: NodeLink): { to?: string; href?: string } {
  if ('url' in link) {
    return { href: link.url };
  }

  const to = context?.endpointPath(link.endpoint, link.value ?? '') ?? '';

  return to ? { to } : {};
}

/** Props of the action: a link or a route for link-like components, a click handler otherwise. */
const actionProps = computed<Record<string, unknown>>(() => {
  const current = action.value;

  if (!current) {
    return {};
  }

  const linkable = Boolean(entry.value?.links);

  if (current.type === 'link') {
    if (!linkable) {
      return {};
    }

    return { href: current.url, ...(current.new_tab && props.node.component !== 'metric' ? { target: '_blank' } : {}) };
  }

  if (current.type === 'navigate') {
    return linkable ? linkProps({ label: '', endpoint: current.endpoint, value: current.value }) : {};
  }

  return { onClick: run, ...(current.type === 'request' && props.node.component === 'button' ? { loading: busy.value } : {}) };
});

const componentProps = computed(() => {
  const current = entry.value;

  if (!current) {
    return {};
  }

  const own = Object.fromEntries(Object.entries(raw.value).filter(([key]) => key !== current.text && !(current.slots ?? []).includes(key)));
  const camel = camelProps(own);

  return { ...(current.props ? current.props(camel, linkProps) : camel), ...actionProps.value };
});

const text = computed(() => (entry.value?.text ? str(entry.value.text) : ''));
const slotNodes = computed(() =>
  (entry.value?.slots ?? []).map((name) => ({ name, nodes: Array.isArray(raw.value[name]) ? (raw.value[name] as UiNode[]) : [] })).filter((slot) => slot.nodes.length),
);

const gaps: Record<string, string> = { sm: 'ag:gap-2', md: 'ag:gap-4', lg: 'ag:gap-6' };
const aligns: Record<string, string> = { start: 'ag:items-start', center: 'ag:items-center', end: 'ag:items-end', stretch: 'ag:items-stretch' };
const justifies: Record<string, string> = { start: 'ag:justify-start', center: 'ag:justify-center', end: 'ag:justify-end', between: 'ag:justify-between' };
const columns: Record<number, string> = { 2: 'ag:@xl:grid-cols-2', 3: 'ag:@xl:grid-cols-2 ag:@4xl:grid-cols-3', 4: 'ag:@xl:grid-cols-2 ag:@4xl:grid-cols-4' };
const headings: Record<number, string> = { 2: 'ag:text-lg', 3: 'ag:text-base', 4: 'ag:text-sm' };

const layoutClasses = computed(() => {
  const gap = gaps[str('gap')] ?? gaps.md;

  if (props.node.component === 'grid') {
    return ['ag:grid ag:grid-cols-1', columns[Number(raw.value.columns)] ?? '', gap];
  }

  return [
    'ag:flex',
    str('direction') === 'row' ? 'ag:flex-row' : 'ag:flex-col',
    aligns[str('align')] ?? '',
    justifies[str('justify')] ?? '',
    raw.value.wrap ? 'ag:flex-wrap' : '',
    gap,
  ];
});

const level = computed(() => ([2, 3, 4].includes(Number(raw.value.level)) ? Number(raw.value.level) : 3));

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

async function run(): Promise<void> {
  const current = action.value;

  if (!current) {
    return;
  }

  if (current.type === 'modal') {
    modalOpen.value = true;
  } else if (current.type === 'copy') {
    try {
      await navigator.clipboard.writeText(current.value);
      toasts.success(current.message || __('Copied'));
    } catch {
      // No clipboard (insecure context, denied): show the value so it can be copied by hand.
      toasts.info(current.value);
    }
  } else if (current.type === 'request') {
    if (current.confirm) {
      confirming.value = true;
    } else {
      await send();
    }
  }
}

async function send(): Promise<void> {
  const current = action.value;

  if (current?.type !== 'request' || busy.value || !context) {
    return;
  }

  busy.value = true;

  try {
    const result = await context.request(current.method, current.url, current.body);
    const message = current.success || (isRecord(result) && typeof result.message === 'string' ? result.message : '');

    confirming.value = false;

    if (message) {
      toasts.success(message);
    }

    if (current.then === 'reload') {
      host?.reload();
    } else if (current.then === 'replace' && (Array.isArray(result) || (isRecord(result) && Array.isArray(result.nodes)))) {
      host?.replace(result as UiPayload | UiNode[]);
    } else if (current.then === 'redirect' && isRecord(result) && typeof result.redirect === 'string') {
      const target = new URL(result.redirect, window.location.href);

      if (target.protocol === 'https:' || target.protocol === 'http:') {
        window.location.assign(target.href);
      }
    }
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : __('The request failed.'));
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <div v-if="node.component === 'stack' || node.component === 'grid'" :class="layoutClasses" :data-ag-node="node.component">
    <AgNode v-for="(child, index) in children" :key="child.key ?? index" :node="child" />
    <slot />
  </div>
  <component
    :is="`h${level}`"
    v-else-if="node.component === 'heading'"
    :class="['ag:text-(--ag-heading-color) ag:font-(--ag-heading-weight)', headings[level]]"
    data-ag-node="heading"
  >
    {{ str('text') }}
  </component>
  <p
    v-else-if="node.component === 'text'"
    :class="['ag:whitespace-pre-line', str('size') === 'md' ? 'ag:text-base' : 'ag:text-sm', raw.muted ? 'ag:text-muted' : 'ag:text-text']"
    data-ag-node="text"
  >
    {{ str('text') }}
  </p>
  <img
    v-else-if="node.component === 'image'"
    :src="str('src')"
    :alt="str('alt')"
    :width="(raw.width as number | undefined)"
    :height="(raw.height as number | undefined)"
    loading="lazy"
    decoding="async"
    :class="['ag:block ag:h-auto ag:max-w-full', raw.rounded ? 'ag:rounded-(--ag-card-radius)' : '']"
    data-ag-node="image"
  />
  <!-- Markup filtered by wp_kses_post() on the server, shown with the theme's styles. -->
  <div v-else-if="node.component === 'html'" class="ag-raw" data-ag-node="html" v-html="str('html')" />
  <component :is="entry.component" v-else-if="entry" v-bind="componentProps" :data-ag-node="node.component">
    <!-- No whitespace around the text: a button's label sits right next to its icons. -->
    <template v-if="text || children.length || $slots.default" #default><template v-if="text">{{ text }}</template><AgNode v-for="(child, index) in children" :key="child.key ?? index" :node="child" /><slot /></template>
    <template v-for="slot in slotNodes" :key="slot.name" #[slot.name]>
      <AgNode v-for="(child, index) in slot.nodes" :key="child.key ?? index" :node="child" />
    </template>
  </component>

  <AgConfirmDialog
    v-if="action?.type === 'request' && action.confirm"
    v-model:open="confirming"
    :title="action.confirm.title"
    :message="action.confirm.message"
    :confirm-label="action.confirm.confirm_label"
    :danger="action.confirm.danger"
    :loading="busy"
    @confirm="send"
  />
  <AgModal v-if="action?.type === 'modal'" v-model:open="modalOpen" :title="action.title" :description="action.description" :size="action.size">
    <div class="ag:flex ag:flex-col ag:gap-4">
      <AgNode v-for="(child, index) in action.nodes" :key="child.key ?? index" :node="child" />
    </div>
  </AgModal>
</template>
