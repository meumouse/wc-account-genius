<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import Button from '@/shared/ui/Button.vue';
import Checkbox from '@/shared/ui/Checkbox.vue';
import FormField from '@/shared/ui/FormField.vue';
import Input from '@/shared/ui/Input.vue';
import Modal from '@/shared/ui/Modal.vue';
import Notice from '@/shared/ui/Notice.vue';
import RadioGroup from '@/shared/ui/RadioGroup.vue';
import Select from '@/shared/ui/Select.vue';
import Switch from '@/shared/ui/Switch.vue';
import Textarea from '@/shared/ui/Textarea.vue';
import IconField from '../schema/fields/IconField.vue';
import SectionsEditor from './SectionsEditor.vue';
import { __ } from '@/shared/i18n';
import { useAppStore } from '../stores/app';
import type { Endpoint, Tab } from '../types';

const open = defineModel<boolean>('open', { default: false });

const props = withDefaults(
  defineProps<{
    tab: Tab | null;
    /** Type of a new tab ("heading" from "Add group title"). */
    type?: Tab['type'];
    /** Every tab (ids in use, parent choices). */
    tabs: Tab[];
    endpoints: Endpoint[];
    countSources?: { value: string; label: string }[];
    conditions?: { value: string; label: string }[];
  }>(),
  { type: 'content', countSources: () => [], conditions: () => [] },
);

const emit = defineEmits<{ save: [tab: Tab] }>();

const store = useAppStore();
const draft = ref<Tab>(blank());
const errors = ref<Record<string, string>>({});
const isNew = computed(() => props.tab === null);

function blank(): Tab {
  return {
    id: '',
    type: props.type,
    label: '',
    icon: [],
    enabled: true,
    native: false,
    module: '',
    css_class: '',
    roles: [],
    endpoint: '',
    url: '',
    new_tab: false,
    content: '',
    sections: [],
    parent: '',
    badge: '',
    count: '',
    condition: '',
    highlight: false,
  };
}

const isHeading = computed(() => draft.value.type === 'heading');

/** WooCommerce tabs and module tabs (Subscriptions): their type and endpoint are fixed. */
const isManaged = computed(() => draft.value.native || !!draft.value.module);

/** Parents: top-level tabs (submenus are one level deep), never a group title, "Log out" or itself. */
const parentOptions = computed(() => [
  { value: '', label: __('None (top level)') },
  ...props.tabs
    .filter((tab) => tab.type !== 'heading' && !tab.parent && tab.id !== draft.value.id && tab.id !== 'customer-logout')
    .map((tab) => ({ value: tab.id, label: tab.label })),
]);

/** A tab that has its own submenu can't move inside another one. */
const hasChildren = computed(() => props.tabs.some((tab) => tab.parent === draft.value.id && draft.value.id !== ''));

const countOptions = computed(() => [{ value: '', label: __('No counter') }, ...props.countSources]);
const conditionOptions = computed(() => [{ value: '', label: __('Always (by role only)') }, ...props.conditions]);

watch(open, (value) => {
  if (value) {
    draft.value = props.tab ? { ...blank(), ...JSON.parse(JSON.stringify(props.tab)) } : blank();
    errors.value = {};
  }
});

/** Lowercase letters, numbers and hyphens, accents dropped. */
function slugify(text: string): string {
  return text
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '');
}

/** New tabs derive their id (URL slug) from the label until the id is edited. */
const idTouched = ref(false);

watch(
  () => draft.value.label,
  (label) => {
    if (isNew.value && !idTouched.value) {
      draft.value.id = slugify(label);
    }
  },
);

/** WooCommerce and module tabs with a slug edit it here; it is saved in the WooCommerce settings. */
const editsSlug = computed(() => isManaged.value && draft.value.slug !== undefined);

/** Slugs in use by the other tabs and endpoints (the address of each one inside My Account). */
const usedSlugs = computed(() => {
  const used = new Set<string>();

  for (const tab of props.tabs) {
    if (tab.id === draft.value.id) {
      continue;
    }

    if (tab.slug !== undefined) {
      used.add(tab.slug);
    } else if (tab.type === 'content' || tab.type === 'sections') {
      used.add(tab.id);
    }
  }

  for (const endpoint of props.endpoints) {
    if (!endpoint.native && endpoint.key !== draft.value.endpoint && endpoint.slug) {
      used.add(endpoint.slug);
    }
  }

  return used;
});

const endpointOptions = computed(() =>
  props.endpoints.filter((endpoint) => (!endpoint.native && !endpoint.module) || endpoint.key === draft.value.endpoint).map((endpoint) => ({ value: endpoint.key, label: `${endpoint.label} (${endpoint.key})` })),
);

/** The placeholder chosen for an unmatched version 2 icon is fine: the tab no longer needs review. */
function keepIcon(): void {
  delete draft.value.legacy_icon;
}

function toggleRole(role: string, checked: boolean): void {
  draft.value.roles = checked ? [...draft.value.roles, role] : draft.value.roles.filter((item) => item !== role);
}

function submit(): void {
  errors.value = {};

  if (!draft.value.label.trim()) {
    errors.value.label = __('Enter a label for the tab.');
  }

  if (!draft.value.id.trim()) {
    errors.value.id = __('Enter an id for the tab.');
  } else if (isNew.value && props.tabs.some((tab) => tab.id === draft.value.id)) {
    errors.value.id = __('Another tab already uses this id.');
  }

  if (editsSlug.value) {
    draft.value.slug = slugify(draft.value.slug ?? '');

    if (!draft.value.slug) {
      errors.value.slug = __('Enter a URL slug.');
    } else if (usedSlugs.value.has(draft.value.slug)) {
      errors.value.slug = __('Another tab already uses this URL slug.');
    }
  }

  if (draft.value.type === 'link' && !/^https?:\/\//.test(draft.value.url)) {
    errors.value.url = __('Enter a valid URL, including https://.');
  }

  if (draft.value.type === 'endpoint' && !draft.value.endpoint) {
    errors.value.endpoint = __('Choose the endpoint the tab opens.');
  }

  // Choosing another icon settles the review of an icon version 2 could not match.
  if (draft.value.legacy_icon && props.tab && JSON.stringify(draft.value.icon) !== JSON.stringify(props.tab.icon)) {
    delete draft.value.legacy_icon;
  }

  if (Object.keys(errors.value).length === 0) {
    emit('save', { ...draft.value, label: draft.value.label.trim(), id: draft.value.id.trim() });
    open.value = false;
  }
}
</script>

<template>
  <Modal v-model:open="open" :title="isHeading ? (isNew ? __('Add group title') : __('Edit group title')) : isNew ? __('Add tab') : __('Edit tab')" size="lg">
    <form class="ag:grid ag:gap-5" @submit.prevent="submit">
      <Notice v-if="draft.legacy_icon" tone="info">
        {{ __('The version 2 icon of this tab had no match in the new library:') }} <code>{{ draft.legacy_icon }}</code>
        <div class="ag:mt-2">
          <Button size="sm" variant="outline" @click="keepIcon">{{ __('Keep the current icon') }}</Button>
        </div>
      </Notice>

      <Notice v-if="isHeading" tone="info">
        {{ __('A group title starts a section of the menu: the tabs below it, up to the next group title, are listed under it.') }}
      </Notice>

      <FormField v-if="!isManaged && !isHeading" :label="__('Type')" group>
        <RadioGroup
          v-model="draft.type"
          inline
          :options="[
            { value: 'content', label: __('Page content'), description: __('Text, HTML or shortcodes') },
            { value: 'sections', label: __('Page with blocks'), description: __('Cards, FAQ, links, call to action') },
            { value: 'link', label: __('Link'), description: __('Any address') },
            { value: 'endpoint', label: __('Endpoint'), description: __('Added by another plugin') },
          ]"
        />
      </FormField>

      <div class="ag:grid ag:gap-4 ag:@2xl:grid-cols-2">
        <FormField :label="__('Label')" :error="errors.label" required>
          <Input v-model="draft.label" />
        </FormField>
        <FormField
          v-if="editsSlug"
          :label="__('URL slug')"
          :hint="__('Saved in the WooCommerce settings (Advanced → Account endpoints). Links to the old address stop working.')"
          :error="errors.slug"
          required
        >
          <Input v-model="draft.slug" data-ag-action="tab-slug" />
        </FormField>
        <FormField v-else :label="__('Id (URL slug)')" :error="errors.id" required>
          <Input v-model="draft.id" :disabled="!isNew" @input="idTouched = true" />
        </FormField>
      </div>

      <FormField v-if="!isHeading" :label="__('Icon')">
        <IconField v-model="draft.icon" />
      </FormField>

      <div v-if="!isHeading" class="ag:grid ag:gap-4 ag:@2xl:grid-cols-2">
        <FormField
          :label="__('Show inside')"
          :hint="hasChildren ? __('This tab has its own submenu, so it stays at the top level.') : __('Nest the tab in the submenu of another tab.')"
        >
          <Select v-model="draft.parent" :options="parentOptions" :disabled="hasChildren" />
        </FormField>
        <FormField :label="__('Counter')" :hint="__('A number next to the label, such as the order count.')">
          <Select v-model="draft.count" :options="countOptions" />
        </FormField>
        <FormField :label="__('Badge text')" :hint="__('Optional short text next to the tab, such as “New”.')">
          <Input v-model="draft.badge" :maxlength="20" />
        </FormField>
        <FormField :label="__('Show only to')">
          <Select v-model="draft.condition" :options="conditionOptions" />
        </FormField>
      </div>

      <Checkbox v-if="!isHeading" v-model="draft.highlight" :label="__('Highlight this tab in the menu')" />

      <FormField v-if="draft.type === 'sections'" :label="__('Blocks')" group>
        <SectionsEditor v-model="draft.sections" />
      </FormField>

      <FormField v-if="draft.type === 'content'" :label="__('Content')" :hint="__('HTML and shortcodes are allowed.')">
        <Textarea v-model="draft.content" :rows="8" monospace />
      </FormField>

      <template v-if="draft.type === 'link'">
        <FormField :label="__('Address')" :error="errors.url" required>
          <Input v-model="draft.url" type="url" placeholder="https://" />
        </FormField>
        <Checkbox v-model="draft.new_tab" :label="__('Open in a new browser tab')" />
      </template>

      <FormField v-if="draft.type === 'endpoint' && !isManaged" :label="__('Endpoint')" :error="errors.endpoint" required>
        <Select v-model="draft.endpoint" :options="endpointOptions" :placeholder="__('Choose an endpoint')" />
      </FormField>

      <FormField v-if="!isHeading" :label="__('Visible to')" :hint="__('No role selected: every customer sees the tab.')" group>
        <div class="ag:grid ag:gap-2 ag:@2xl:grid-cols-3">
          <Checkbox
            v-for="role in store.bootstrap?.roles ?? []"
            :key="role.value"
            :model-value="draft.roles.includes(role.value)"
            :label="role.label"
            @update:model-value="toggleRole(role.value, $event)"
          />
        </div>
      </FormField>

      <div :class="['ag:grid ag:gap-4', isHeading ? '' : 'ag:@2xl:grid-cols-2']">
        <FormField v-if="!isHeading" :label="__('CSS class')">
          <Input v-model="draft.css_class" />
        </FormField>
        <FormField :label="__('Visible')" inline>
          <Switch v-model="draft.enabled" />
        </FormField>
      </div>
    </form>
    <template #footer>
      <Button variant="ghost" @click="open = false">{{ __('Cancel') }}</Button>
      <Button @click="submit">{{ !isNew ? __('Apply') : isHeading ? __('Add group title') : __('Add tab') }}</Button>
    </template>
  </Modal>
</template>
