<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgRadioGroup from '@/shared/ui/AgRadioGroup.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import AgTextarea from '@/shared/ui/AgTextarea.vue';
import IconField from '../schema/fields/IconField.vue';
import { __ } from '@/shared/i18n';
import { useAppStore } from '../stores/app';
import type { Endpoint, Tab } from '../types';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{ tab: Tab | null; endpoints: Endpoint[]; usedIds: string[] }>();

const emit = defineEmits<{ save: [tab: Tab] }>();

const store = useAppStore();
const draft = ref<Tab>(blank());
const errors = ref<Record<string, string>>({});
const isNew = computed(() => props.tab === null);

function blank(): Tab {
  return { id: '', type: 'content', label: '', icon: [], enabled: true, native: false, css_class: '', roles: [], endpoint: '', url: '', new_tab: false, content: '' };
}

watch(open, (value) => {
  if (value) {
    draft.value = props.tab ? JSON.parse(JSON.stringify(props.tab)) : blank();
    errors.value = {};
  }
});

/** New tabs derive their id (URL slug) from the label until the id is edited. */
const idTouched = ref(false);

watch(
  () => draft.value.label,
  (label) => {
    if (isNew.value && !idTouched.value) {
      draft.value.id = label
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');
    }
  },
);

const endpointOptions = computed(() =>
  props.endpoints.filter((endpoint) => !endpoint.native || endpoint.key === draft.value.endpoint).map((endpoint) => ({ value: endpoint.key, label: `${endpoint.label} (${endpoint.key})` })),
);

function toggleRole(role: string, checked: boolean): void {
  draft.value.roles = checked ? [...draft.value.roles, role] : draft.value.roles.filter((item) => item !== role);
}

function submit(): void {
  errors.value = {};

  if (!draft.value.label.trim()) {
    errors.value.label = __('Enter a label for the tab.', 'wc-account-genius');
  }

  if (!draft.value.id.trim()) {
    errors.value.id = __('Enter an id for the tab.', 'wc-account-genius');
  } else if (isNew.value && props.usedIds.includes(draft.value.id)) {
    errors.value.id = __('Another tab already uses this id.', 'wc-account-genius');
  }

  if (draft.value.type === 'link' && !/^https?:\/\//.test(draft.value.url)) {
    errors.value.url = __('Enter a valid URL, including https://.', 'wc-account-genius');
  }

  if (draft.value.type === 'endpoint' && !draft.value.endpoint) {
    errors.value.endpoint = __('Choose the endpoint the tab opens.', 'wc-account-genius');
  }

  if (Object.keys(errors.value).length === 0) {
    emit('save', { ...draft.value, label: draft.value.label.trim(), id: draft.value.id.trim() });
    open.value = false;
  }
}
</script>

<template>
  <AgModal v-model:open="open" :title="isNew ? __('Add tab', 'wc-account-genius') : __('Edit tab', 'wc-account-genius')" size="lg">
    <form class="ag:grid ag:gap-5" @submit.prevent="submit">
      <AgNotice v-if="draft.legacy_icon" tone="info">
        {{ __('The version 2 icon of this tab had no match in the new library:', 'wc-account-genius') }} <code>{{ draft.legacy_icon }}</code>
      </AgNotice>

      <AgFormField v-if="!draft.native" :label="__('Type', 'wc-account-genius')" group>
        <AgRadioGroup
          v-model="draft.type"
          inline
          :options="[
            { value: 'content', label: __('Page content', 'wc-account-genius'), description: __('Text, HTML or shortcodes', 'wc-account-genius') },
            { value: 'link', label: __('Link', 'wc-account-genius'), description: __('Any address', 'wc-account-genius') },
            { value: 'endpoint', label: __('Endpoint', 'wc-account-genius'), description: __('Added by another plugin', 'wc-account-genius') },
          ]"
        />
      </AgFormField>

      <div class="ag:grid ag:gap-4 ag:@2xl:grid-cols-2">
        <AgFormField :label="__('Label', 'wc-account-genius')" :error="errors.label" required>
          <AgInput v-model="draft.label" />
        </AgFormField>
        <AgFormField :label="__('Id (URL slug)', 'wc-account-genius')" :hint="draft.native ? __('WooCommerce endpoints keep their slug from the WooCommerce settings.', 'wc-account-genius') : ''" :error="errors.id" required>
          <AgInput v-model="draft.id" :disabled="!isNew" @input="idTouched = true" />
        </AgFormField>
      </div>

      <AgFormField :label="__('Icon', 'wc-account-genius')">
        <IconField v-model="draft.icon" />
      </AgFormField>

      <AgFormField v-if="draft.type === 'content'" :label="__('Content', 'wc-account-genius')" :hint="__('HTML and shortcodes are allowed.', 'wc-account-genius')">
        <AgTextarea v-model="draft.content" :rows="8" monospace />
      </AgFormField>

      <template v-if="draft.type === 'link'">
        <AgFormField :label="__('Address', 'wc-account-genius')" :error="errors.url" required>
          <AgInput v-model="draft.url" type="url" placeholder="https://" />
        </AgFormField>
        <AgCheckbox v-model="draft.new_tab" :label="__('Open in a new browser tab', 'wc-account-genius')" />
      </template>

      <AgFormField v-if="draft.type === 'endpoint' && !draft.native" :label="__('Endpoint', 'wc-account-genius')" :error="errors.endpoint" required>
        <AgSelect v-model="draft.endpoint" :options="endpointOptions" :placeholder="__('Choose an endpoint', 'wc-account-genius')" />
      </AgFormField>

      <AgFormField :label="__('Visible to', 'wc-account-genius')" :hint="__('No role selected: every customer sees the tab.', 'wc-account-genius')" group>
        <div class="ag:grid ag:gap-2 ag:@2xl:grid-cols-3">
          <AgCheckbox
            v-for="role in store.bootstrap?.roles ?? []"
            :key="role.value"
            :model-value="draft.roles.includes(role.value)"
            :label="role.label"
            @update:model-value="toggleRole(role.value, $event)"
          />
        </div>
      </AgFormField>

      <div class="ag:grid ag:gap-4 ag:@2xl:grid-cols-2">
        <AgFormField :label="__('CSS class', 'wc-account-genius')">
          <AgInput v-model="draft.css_class" />
        </AgFormField>
        <AgFormField :label="__('Visible', 'wc-account-genius')" inline>
          <AgSwitch v-model="draft.enabled" />
        </AgFormField>
      </div>
    </form>
    <template #footer>
      <AgButton variant="ghost" @click="open = false">{{ __('Cancel', 'wc-account-genius') }}</AgButton>
      <AgButton @click="submit">{{ isNew ? __('Add tab', 'wc-account-genius') : __('Apply', 'wc-account-genius') }}</AgButton>
    </template>
  </AgModal>
</template>
