<script setup lang="ts">
import { reactive, watch } from 'vue';
import { RouterLink } from 'vue-router';
import AgAccordion from '@/shared/ui/AgAccordion.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgNodeRenderer from '@/shared/nodes/AgNodeRenderer.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { registerIconData } from '@/shared/icons/registry';
import { useResource } from '@/shared/composables/useResource';
import { useSession } from '../stores/session';

/**
 * A tab of the merchant: HTML content (`content` tabs) or blocks (`sections` tabs: text, cards, FAQ,
 * call to action, links). Links inside the panel stay in the app.
 */
const props = defineProps<{ id: string }>();

const session = useSession();
const { data, loading, error, reload } = useResource(() => customerApi.tabContent(props.id), [() => props.id]);
const openFaq = reactive<Record<string, boolean>>({});

watch(data, (value) => value?.icons && registerIconData(value.icons));

/** Panel path of a URL that points inside the My Account page (the router handles it). */
function panelPath(url = ''): string | undefined {
  const base = session.boot.urls.account.replace(/\/$/, '');

  return url.startsWith(base) ? `/${url.slice(base.length).replace(/^\/+/, '')}` : undefined;
}

const icon = (value: unknown) => (Array.isArray(value) || !value ? null : (value as never));
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" :data-ag-view="`tab-${id}`">
    <AgPageHeader v-if="data" :title="data.label" />
    <ViewState :loading="loading" :error="error" :lines="3" @retry="reload">
      <AgCard v-if="data && data.type !== 'sections'">
        <!-- Merchant content (sanitized on save) with shortcodes rendered by the server; `.ag-raw`
             keeps the theme typography instead of the panel reset. -->
        <div class="ag-raw entry-content" v-html="data.html" />
      </AgCard>

      <template v-else-if="data">
        <section v-for="block in data.sections" :key="block.id" :data-ag-section="block.type" class="ag:flex ag:flex-col ag:gap-3">
          <h2 v-if="block.title && block.type !== 'cta'" class="ag:text-lg ag:text-(--ag-heading-color) ag:font-(--ag-heading-weight)">{{ block.title }}</h2>

          <AgCard v-if="block.type === 'text'">
            <div class="ag-raw entry-content" v-html="block.html" />
          </AgCard>

          <div v-else-if="block.type === 'cards'" class="ag:grid ag:gap-4 ag:@xl:grid-cols-2 ag:@4xl:grid-cols-3">
            <component
              :is="item.url ? (panelPath(item.url) ? RouterLink : 'a') : 'div'"
              v-for="(item, index) in block.items"
              :key="index"
              v-bind="item.url ? (panelPath(item.url) ? { to: panelPath(item.url) } : { href: item.url }) : {}"
              :class="[
                'ag:flex ag:flex-col ag:gap-3 ag:rounded-(--ag-card-radius) ag:border ag:border-(--ag-card-border) ag:bg-(--ag-card-bg) ag:p-5 ag:shadow-(--ag-card-shadow)',
                item.url ? 'ag:transition-colors ag:hover:border-(--ag-metric-hover-border) ag:focus-visible:outline-2 ag:focus-visible:outline-primary' : '',
              ]"
              data-ag-component="section-card"
            >
              <span v-if="icon(item.icon)" class="ag:flex ag:size-11 ag:items-center ag:justify-center ag:rounded-(--ag-metric-icon-radius) ag:bg-(--ag-metric-icon-bg) ag:text-(--ag-metric-icon-color)">
                <AgIcon :icon="icon(item.icon)!" :size="22" />
              </span>
              <span class="ag:text-base ag:font-semibold ag:text-text">{{ item.title }}</span>
              <span v-if="item.text" class="ag:whitespace-pre-line ag:text-sm ag:text-muted">{{ item.text }}</span>
            </component>
          </div>

          <AgCard v-else-if="block.type === 'faq'">
            <AgAccordion v-for="(item, index) in block.items" :key="index" v-model:open="openFaq[`${block.id}-${index}`]" :title="item.question ?? ''">
              <p class="ag:whitespace-pre-line ag:text-sm ag:text-muted">{{ item.answer }}</p>
            </AgAccordion>
          </AgCard>

          <div
            v-else-if="block.type === 'cta'"
            class="ag:flex ag:flex-col ag:items-start ag:gap-4 ag:rounded-(--ag-card-radius) ag:bg-(--ag-auth-panel-bg) ag:p-6 ag:text-(--ag-auth-panel-text) ag:@xl:flex-row ag:@xl:items-center ag:@xl:justify-between ag:@xl:p-8"
            data-ag-component="section-cta"
          >
            <div class="ag:min-w-0">
              <p class="ag:text-xl ag:font-semibold">{{ block.title }}</p>
              <p v-if="block.text" class="ag:mt-1 ag:whitespace-pre-line ag:text-sm ag:opacity-85">{{ block.text }}</p>
            </div>
            <AgButton v-if="block.label && block.url" :href="block.url" variant="secondary">{{ block.label }}</AgButton>
          </div>

          <AgCard v-else-if="block.type === 'links'">
            <ul class="ag:flex ag:flex-col ag:divide-y ag:divide-border">
              <li v-for="(item, index) in block.items" :key="index">
                <component
                  :is="panelPath(item.url) ? RouterLink : 'a'"
                  v-bind="panelPath(item.url) ? { to: panelPath(item.url) } : { href: item.url }"
                  class="ag:flex ag:min-h-11 ag:items-center ag:gap-3 ag:py-3 ag:text-sm ag:text-text ag:hover:text-primary"
                >
                  <AgIcon :icon="icon(item.icon) ?? 'arrow-up-right'" :size="20" class="ag:shrink-0 ag:text-muted" />
                  <span class="ag:flex-1">{{ item.label }}</span>
                  <AgIcon icon="chevron-right" :size="18" class="ag:text-muted" />
                </component>
              </li>
            </ul>
          </AgCard>

          <!-- A block an add-on offers (Account_Genius/Tabs/Section_Types), built as nodes on the server. -->
          <AgNodeRenderer v-else-if="block.ui" :payload="block.ui" />
        </section>
      </template>
    </ViewState>
  </div>
</template>
