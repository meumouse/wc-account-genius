<script setup lang="ts">
import { computed, ref } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgCarousel from '@/shared/ui/AgCarousel.vue';
import AgChartArea from '@/shared/ui/AgChartArea.vue';
import AgChartBar from '@/shared/ui/AgChartBar.vue';
import AgChartDonut from '@/shared/ui/AgChartDonut.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgList, { type ListItem } from '@/shared/ui/AgList.vue';
import AgMetricCard from '@/shared/ui/AgMetricCard.vue';
import AgOrderCard from '@/shared/ui/AgOrderCard.vue';
import AgProgress from '@/shared/ui/AgProgress.vue';
import AgSegmented from '@/shared/ui/AgSegmented.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import { TONE_COLORS } from '@/shared/charts/scale';
import ViewSections from '../components/ViewSections.vue';
import ReviewRequestBanner from '../components/ReviewRequestBanner.vue';
import WhatsappVerifyBanner from '../components/WhatsappVerifyBanner.vue';
import { sectionTitle } from '../components/viewSections';
import { isPreview } from '../preview';
import AgNode from '@/shared/nodes/AgNode.vue';
import AgNodeRenderer from '@/shared/nodes/AgNodeRenderer.vue';
import { customSectionComponents } from '@/shared/nodes/custom';
import type { ViewSection } from '@/shared/nodes/types';
import { customerApi } from '../api';
import { extraWidgets } from '../extensions';
import { useNavigation } from '../composables/useNavigation';
import { useResource } from '@/shared/composables/useResource';
import type { IconRef } from '@/shared/icons/types';
import { __, sprintf } from '@/shared/i18n';
import { useSession } from '../stores/session';

/**
 * Dashboard: the widgets the merchant enabled, in their order, on a 12-column grid (6 columns on
 * medium widths, one column on phones). Each widget takes the width set on the Dashboard screen.
 */
const session = useSession();
const { items } = useNavigation();
const { data, loading, reload } = useResource(() => customerApi.dashboard());

const settings = computed(() => session.settings('dashboard') as { welcome_title?: string; welcome_text?: string; shortcuts?: { label: string; url: string; icon: IconRef | [] }[] });
/** Sections of the dashboard after the plugins' changes (`Account_Genius/Ui/View/dashboard`). */
const manifest = computed(() => session.boot.ui?.views.dashboard ?? null);

/**
 * Widgets in order: the merchant's (layout `dashboard_widgets`) after plugins hid, moved or renamed
 * them, plus the nodes and sections they added. In the appearance preview the layout being edited
 * decides the order of the merchant's widgets; the plugins' additions follow them.
 */
const widgetSections = computed<ViewSection[]>(() => {
  const own = session.layout.dashboard_widgets.map((id) => ({ id, area: 'widgets' }));

  if (!manifest.value) {
    return own;
  }

  const sections = manifest.value.sections.filter((section) => section.area === 'widgets');

  return isPreview ? [...own, ...sections.filter((section) => section.node || section.component)] : sections;
});

const widgets = computed(() => widgetSections.value.map((section) => section.id));

/** A widget described in PHP (Ui\Widgets): its nodes come with the dashboard data. */
const phpWidget = (widget: string) => Boolean(session.boot.ui?.widgets?.[widget]);
const sectionOf = (widget: string) => widgetSections.value.find((section) => section.id === widget);
const added = (widget: string) => {
  const section = sectionOf(widget);

  return Boolean(section?.node || customSectionComponents[`dashboard:${widget}`] || phpWidget(widget));
};
const name = computed(() => session.user?.first_name || session.user?.display_name || '');
const title = computed(() => (settings.value.welcome_title || __('Hello, {name}')).replace('{name}', name.value));

/**
 * Grid classes per number of columns (of 12). Static class names only: Tailwind scans the source and
 * can't see classes built at runtime.
 */
const spans: Record<number, string> = {
  12: 'ag:@2xl:col-span-6 ag:@4xl:col-span-12',
  8: 'ag:@2xl:col-span-6 ag:@4xl:col-span-8',
  6: 'ag:@2xl:col-span-3 ag:@4xl:col-span-6',
  4: 'ag:@2xl:col-span-3 ag:@4xl:col-span-4',
};
const columns: Record<string, number> = { full: 12, two_thirds: 8, half: 6, third: 4 };

/** Path of a navigation item, when the customer has it. */
const pathOf = (id: string) => items.value.find((item) => item.id === id)?.to;

/** Configured shortcuts, or the first navigation tabs after the dashboard. */
const shortcuts = computed(() => {
  const configured = settings.value.shortcuts ?? [];

  if (configured.length) {
    return configured.map((shortcut, index) => ({ id: `shortcut-${index}`, label: shortcut.label, href: shortcut.url, to: undefined, icon: Array.isArray(shortcut.icon) ? null : shortcut.icon }));
  }

  return items.value.filter((item) => item.id !== 'dashboard' && item.id !== 'customer-logout').slice(0, 4);
});

const chartType = ref<'bar' | 'area'>('bar');
const spending = computed(() => (data.value?.spending ?? []).map((month) => ({ label: month.label, value: month.total, formatted: month.formatted })));
const statuses = computed(() => (data.value?.status_breakdown ?? []).map((status) => ({ label: status.label, value: status.count, color: TONE_COLORS[status.tone] })));

const attention = computed<ListItem[]>(() =>
  (data.value?.attention ?? []).map((item) => ({
    id: item.id,
    title: item.title,
    description: item.text,
    tone: item.tone,
    icon: { pay_order: 'credit-card', card_expiring: 'credit-card', address_missing: 'map', subscription_on_hold: 'repeat' }[item.type] ?? 'alert-circle',
    action: item.action ? { label: item.action.label, href: item.action.url } : undefined,
  })),
);

const trendLabel = __('vs. previous 30 days');

/** Whether a widget renders now (some only have something to show once the data arrives). */
function visible(widget: string): boolean {
  switch (widget) {
    case 'welcome':
    case 'stats':
    case 'spending':
    case 'status_breakdown':
    case 'recent_orders':
      return true;
    case 'attention':
      return Boolean(data.value?.attention.length);
    case 'next_renewal':
      return Boolean(data.value?.next_renewal);
    case 'buy_again':
      return Boolean(data.value?.buy_again?.length);
    case 'shortcuts':
      return shortcuts.value.length > 0;
    default:
      return Boolean(extraWidgets[widget]) || added(widget);
  }
}

/**
 * Grid class of each widget shown. Widgets fill rows of 12 columns in order; when the next one doesn't
 * fit (or a partner is hidden: no subscription, nothing needing attention), the last widget of the row
 * takes the space left, so the grid never shows holes.
 */
const layout = computed(() => {
  const rows: { widget: string; columns: number }[][] = [[]];

  for (const widget of widgets.value.filter(visible)) {
    const size = columns[sectionOf(widget)?.size || session.layout.dashboard_sizes?.[widget] || session.boot.ui?.widgets?.[widget] || 'full'] ?? 12;
    const row = rows[rows.length - 1];
    const used = row.reduce((total, entry) => total + entry.columns, 0);

    if (used + size > 12) {
      rows.push([{ widget, columns: size }]);
    } else {
      row.push({ widget, columns: size });
    }
  }

  const classes: Record<string, string> = {};

  for (const row of rows.filter((entry) => entry.length)) {
    const last = row[row.length - 1];

    last.columns += 12 - row.reduce((total, entry) => total + entry.columns, 0);
    row.forEach((entry) => (classes[entry.widget] = spans[entry.columns] ?? spans[12]));
  }

  return classes;
});

const span = (widget: string) => layout.value[widget] ?? spans[12];
</script>

<template>
  <ViewSections view="dashboard" :manifest="manifest" :data="data">
    <template #layout="{ area, has }">
      <div class="ag:grid ag:grid-cols-1 ag:gap-6 ag:@2xl:grid-cols-6 ag:@4xl:grid-cols-12" data-ag-view="dashboard">
        <WhatsappVerifyBanner class="ag:col-span-full" />
        <ReviewRequestBanner class="ag:col-span-full" />
        <div v-if="has('before')" class="ag:col-span-full ag:flex ag:flex-col ag:gap-6"><component :is="area('before')" /></div>
        <template v-for="widget in widgets" :key="widget">
          <AgCard v-if="widget === 'welcome'" :class="span(widget)" data-ag-widget="welcome">
            <h1 class="ag:text-xl ag:leading-tight ag:text-(--ag-heading-color) ag:font-(--ag-heading-weight) ag:@2xl:text-2xl">{{ title }}</h1>
            <p class="ag:mt-2 ag:whitespace-pre-line ag:text-muted">
              {{ settings.welcome_text || __('From your account dashboard you can view your recent orders, manage your addresses and edit your password and account details.') }}
            </p>
          </AgCard>

          <!--
            Narrow containers: a swipeable row where each card takes the width minus a 10% peek of the
            next one ((100% - gap) / 1.1), snapping card by card. The 0.25rem padding (cancelled by the
            negative margin) keeps the card shadows from being clipped by the scroll box. From @md on it
            is the regular grid.
          -->
          <div
            v-else-if="widget === 'stats'"
            :class="[
              'ag:-m-1 ag:flex ag:snap-x ag:snap-mandatory ag:scroll-px-1 ag:gap-4 ag:overflow-x-auto ag:overscroll-x-contain ag:p-1 ag:[scrollbar-width:none] ag:motion-safe:scroll-smooth',
              'ag:*:shrink-0 ag:*:basis-[calc((100%-1rem)/1.1)] ag:*:snap-start',
              'ag:@md:m-0 ag:@md:grid ag:@md:grid-cols-2 ag:@md:overflow-visible ag:@md:p-0 ag:@4xl:grid-cols-4',
              span(widget),
            ]"
            data-ag-widget="stats"
          >
            <template v-if="loading || !data"><AgSkeleton v-for="n in 4" :key="n" height="8.5rem" rounded="card" /></template>
            <template v-else>
              <AgMetricCard :label="__('Orders')" :value="data.stats.orders" icon="cart" :trend="data.stats.trends.orders.change" :trend-label="trendLabel" :to="pathOf('orders')" />
              <AgMetricCard :label="__('Total spent')" :value="data.stats.total_spent.formatted" icon="wallet" :trend="data.stats.trends.spent.change" :trend-label="trendLabel" />
              <AgMetricCard
                v-if="data.stats.subscriptions !== undefined"
                :label="__('Active subscriptions')"
                :value="data.stats.subscriptions"
                icon="repeat"
                :to="pathOf('subscriptions')"
              />
              <AgMetricCard v-else :label="__('Downloads')" :value="data.stats.downloads" icon="arrow-in-down-square-half" :to="pathOf('downloads')" />
              <AgMetricCard
                :label="__('Awaiting payment')"
                :value="data.stats.pending_payment"
                icon="clock"
                :hint="data.stats.pending_payment ? __('Orders you can still pay') : __('Nothing pending')"
              />
            </template>
          </div>

          <AgCard v-else-if="widget === 'attention' && data && data.attention.length" :class="span(widget)" :title="sectionTitle(sectionOf(widget)?.props ?? {}, __('Needs your attention'))" data-ag-widget="attention">
            <AgList :items="attention" />
          </AgCard>

          <AgCard v-else-if="widget === 'spending'" :class="span(widget)" :title="sectionTitle(sectionOf(widget)?.props ?? {}, __('Spending'))" :description="__('Paid orders in the last 12 months')" data-ag-widget="spending">
            <template #actions>
              <AgSegmented
                v-model="chartType"
                :label="__('Chart type')"
                :options="[
                  { value: 'bar', label: __('Bars') },
                  { value: 'area', label: __('Line') },
                ]"
              />
            </template>
            <AgSkeleton v-if="loading || !data" height="220px" rounded="card" />
            <template v-else>
              <p class="ag:mb-4 ag:text-2xl ag:font-semibold ag:text-text">{{ data.spending_total.formatted }}</p>
              <AgChartBar v-if="chartType === 'bar'" :data="spending" :label="__('Spending per month')" />
              <AgChartArea v-else :data="spending" :label="__('Spending per month')" />
            </template>
          </AgCard>

          <AgCard v-else-if="widget === 'status_breakdown'" :class="span(widget)" :title="sectionTitle(sectionOf(widget)?.props ?? {}, __('Orders by status'))" data-ag-widget="status-breakdown">
            <AgSkeleton v-if="loading || !data" height="168px" rounded="card" />
            <AgEmptyState v-else-if="statuses.length === 0" icon="pie-chart" :title="__('No orders yet')" />
            <AgChartDonut v-else :segments="statuses" :label="__('Orders by status')" :total-label="__('orders')" />
          </AgCard>

          <AgCard v-else-if="widget === 'recent_orders'" :class="span(widget)" :title="sectionTitle(sectionOf(widget)?.props ?? {}, __('Recent orders'))" data-ag-widget="recent-orders">
            <template #actions>
              <AgButton :to="session.endpointPath('orders')" variant="ghost" size="sm" icon-end="chevron-right">{{ __('View all') }}</AgButton>
            </template>
            <div v-if="loading || !data" class="ag:flex ag:flex-col ag:gap-3"><AgSkeleton v-for="n in 2" :key="n" height="4.5rem" rounded="card" /></div>
            <AgEmptyState v-else-if="data.recent_orders.length === 0" icon="cart" :title="__('No orders yet')">
              <AgButton :href="session.boot.urls.shop" size="sm">{{ __('Browse products') }}</AgButton>
            </AgEmptyState>
            <div v-else class="ag:flex ag:flex-col ag:gap-3">
              <AgOrderCard v-for="order in data.recent_orders" :key="order.id" :order="order" :to="session.endpointPath('view-order', order.id)" />
            </div>
          </AgCard>

          <AgCard v-else-if="widget === 'next_renewal' && data && data.next_renewal" :class="span(widget)" :title="sectionTitle(sectionOf(widget)?.props ?? {}, __('Next renewal'))" data-ag-widget="next-renewal">
            <div class="ag:flex ag:flex-col ag:items-center ag:gap-4 ag:text-center">
              <AgProgress
                variant="ring"
                :value="Math.max(0, 100 - (data.next_renewal.days / 30) * 100)"
                :display="sprintf(__('%d days'), data.next_renewal.days)"
                :label="__('Days until the next renewal')"
                :size="112"
              />
              <div>
                <p class="ag:font-medium ag:text-text">{{ data.next_renewal.name }}</p>
                <p class="ag:text-sm ag:text-muted">{{ data.next_renewal.date.formatted }} · {{ data.next_renewal.total.formatted }}</p>
              </div>
              <AgButton :href="data.next_renewal.url" variant="outline" size="sm" block>{{ __('View subscription') }}</AgButton>
            </div>
          </AgCard>

          <AgCard v-else-if="widget === 'buy_again' && data && data.buy_again?.length" :class="span(widget)" :title="sectionTitle(sectionOf(widget)?.props ?? {}, __('Buy again'))" data-ag-widget="buy-again">
            <AgCarousel :label="__('Products you bought before')">
              <!-- Slides past the first few start off screen: their images wait behind the visible ones. -->
              <article
                v-for="(product, index) in data.buy_again"
                :key="product.id"
                class="ag:flex ag:w-40 ag:shrink-0 ag:snap-start ag:flex-col ag:gap-2 ag:@xl:w-44"
                data-ag-component="product-tile"
              >
                <a :href="product.url" class="ag:block ag:aspect-square ag:overflow-hidden ag:rounded-control ag:border ag:border-border ag:bg-surface-muted">
                  <img
                    :src="product.image"
                    :alt="product.name"
                    loading="lazy"
                    decoding="async"
                    :fetchpriority="index >= 3 ? 'low' : undefined"
                    width="176"
                    height="176"
                    class="ag:size-full ag:object-cover ag:transition-transform ag:duration-300 ag:hover:scale-105" />
                </a>
                <a :href="product.url" class="ag:line-clamp-2 ag:text-sm ag:font-medium ag:text-text ag:hover:text-primary">{{ product.name }}</a>
                <p class="ag:text-sm ag:text-muted">{{ product.price }}</p>
                <AgButton :href="product.add_to_cart_url || product.url" size="sm" variant="outline" icon="cart">
                  {{ product.add_to_cart_url ? __('Add to cart') : __('View product') }}
                </AgButton>
              </article>
            </AgCarousel>
          </AgCard>

          <AgCard v-else-if="widget === 'shortcuts' && shortcuts.length" :class="span(widget)" :title="sectionTitle(sectionOf(widget)?.props ?? {}, __('Shortcuts'))" data-ag-widget="shortcuts">
            <div class="ag:grid ag:grid-cols-2 ag:gap-3 ag:@2xl:grid-cols-4">
              <component
                :is="shortcut.to ? 'router-link' : 'a'"
                v-for="shortcut in shortcuts"
                :key="shortcut.id"
                v-bind="shortcut.to ? { to: shortcut.to } : { href: shortcut.href }"
                class="ag:flex ag:min-h-11 ag:flex-col ag:items-center ag:gap-2 ag:rounded-control ag:border ag:border-border ag:p-4 ag:text-center ag:text-sm ag:text-text ag:transition-colors ag:hover:border-primary ag:hover:text-primary"
              >
                <AgIcon :icon="shortcut.icon ?? 'extension'" :size="26" />
                {{ shortcut.label }}
              </component>
            </div>
          </AgCard>

          <div v-else-if="extraWidgets[widget]" :class="span(widget)">
            <component :is="extraWidgets[widget]" :data-ag-widget="widget" />
          </div>

          <!-- Added from PHP: a node, or a section drawn by a component an add-on registered. -->
          <div v-else-if="customSectionComponents[`dashboard:${widget}`]" :class="span(widget)" :data-ag-widget="widget">
            <component :is="customSectionComponents[`dashboard:${widget}`]" :data="data" v-bind="sectionOf(widget)?.props ?? {}" />
          </div>
          <div v-else-if="phpWidget(widget)" :class="span(widget)" :data-ag-widget="widget">
            <AgNodeRenderer v-if="data?.widgets?.[widget]" :payload="data.widgets[widget]" @reload="reload" />
            <AgSkeleton v-else height="8.5rem" rounded="card" />
          </div>
          <div v-else-if="sectionOf(widget)?.node" :class="span(widget)" :data-ag-widget="widget">
            <AgNode :node="sectionOf(widget)!.node!" />
          </div>
        </template>
        <div v-if="has('after')" class="ag:col-span-full ag:flex ag:flex-col ag:gap-6"><component :is="area('after')" /></div>
      </div>
    </template>
  </ViewSections>
</template>
