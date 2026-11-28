<script setup lang="ts">
import BrandMark from '../ui/BrandMark.vue';
import FieldRow from '../ui/FieldRow.vue';
import SectionCard from '../ui/SectionCard.vue';
import { ref } from 'vue';
import AgAccordion from '@/shared/ui/AgAccordion.vue';
import AgAvatar from '@/shared/ui/AgAvatar.vue';
import AgBadge from '@/shared/ui/AgBadge.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgCard from '@/shared/ui/AgCard.vue';
import AgCheckbox from '@/shared/ui/AgCheckbox.vue';
import AgColorPicker from '@/shared/ui/AgColorPicker.vue';
import AgConfirmDialog from '@/shared/ui/AgConfirmDialog.vue';
import AgDescriptionList from '@/shared/ui/AgDescriptionList.vue';
import AgDivider from '@/shared/ui/AgDivider.vue';
import AgDropdown from '@/shared/ui/AgDropdown.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgFileUpload from '@/shared/ui/AgFileUpload.vue';
import AgFormField from '@/shared/ui/AgFormField.vue';
import AgIconButton from '@/shared/ui/AgIconButton.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgLink from '@/shared/ui/AgLink.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgNavMenu, { type NavMenuItem } from '@/shared/ui/AgNavMenu.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import AgPagination from '@/shared/ui/AgPagination.vue';
import AgPasswordInput from '@/shared/ui/AgPasswordInput.vue';
import AgRadioGroup from '@/shared/ui/AgRadioGroup.vue';
import AgSection from '@/shared/ui/AgSection.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import AgSpinner from '@/shared/ui/AgSpinner.vue';
import AgStatTile from '@/shared/ui/AgStatTile.vue';
import AgSwitch from '@/shared/ui/AgSwitch.vue';
import AgTable, { type TableColumn } from '@/shared/ui/AgTable.vue';
import AgTabs from '@/shared/ui/AgTabs.vue';
import AgTextarea from '@/shared/ui/AgTextarea.vue';
import AgTimeline from '@/shared/ui/AgTimeline.vue';
import AgTooltip from '@/shared/ui/AgTooltip.vue';
import { __, sprintf } from '@/shared/i18n';
import { useToasts } from '@/shared/composables/useToasts';

/**
 * Internal catalog of the component library (`#/components`, not in the menu): every component in
 * its states, for visual review and theme checks.
 */
const toasts = useToasts();
const text = ref('');
const email = ref('');
const password = ref('');
const notes = ref('');
const choice = ref('a');
const radio = ref('monthly');
const checked = ref(true);
const enabled = ref(true);
const color = ref('#008aff');
const tab = ref('one');
const page = ref(2);
const modal = ref(false);
const confirm = ref(false);
const accordion = ref(true);

const statuses = {
  completed: { label: __('Completed', 'wc-account-genius'), tone: 'success' },
  processing: { label: __('Processing', 'wc-account-genius'), tone: 'info' },
  cancelled: { label: __('Cancelled', 'wc-account-genius'), tone: 'danger' },
} as const;

type StatusKey = keyof typeof statuses;

const rows: { id: number; order: string; date: string; status: StatusKey; total: string }[] = [
  { id: 1, order: '#1042', date: '12/10/2026', status: 'completed', total: 'R$ 189,90' },
  { id: 2, order: '#1038', date: '02/10/2026', status: 'processing', total: 'R$ 59,00' },
  { id: 3, order: '#1021', date: '18/09/2026', status: 'cancelled', total: 'R$ 340,00' },
];

const dropdownItems = [
  { id: 'edit', label: __('Edit', 'wc-account-genius'), icon: 'edit' },
  { id: 'delete', label: __('Delete', 'wc-account-genius'), icon: 'trash', danger: true },
];

const selectOptions = [
  { value: 'a', label: __('Option A', 'wc-account-genius') },
  { value: 'b', label: __('Option B', 'wc-account-genius') },
];

const billingOptions = [
  { value: 'monthly', label: __('Monthly', 'wc-account-genius') },
  { value: 'yearly', label: __('Yearly', 'wc-account-genius'), description: __('Two months free', 'wc-account-genius') },
];

const navItems: NavMenuItem[] = [
  { id: 'dashboard', label: __('Dashboard', 'wc-account-genius'), href: '#', icon: { source: 'boxicons', name: 'home' } },
  { id: 'orders', label: __('Orders', 'wc-account-genius'), href: '#', icon: { source: 'boxicons', name: 'cart' }, badge: 3 },
  { id: 'account', label: __('Account details', 'wc-account-genius'), href: '#', icon: { source: 'boxicons', name: 'user' } },
];

const tabs = [
  { value: 'one', label: __('Overview', 'wc-account-genius') },
  { value: 'two', label: __('Details', 'wc-account-genius'), icon: 'info-circle' },
  { value: 'three', label: __('History', 'wc-account-genius'), badge: 4 },
];

const columns: TableColumn[] = [
  { key: 'order', label: __('Order', 'wc-account-genius') },
  { key: 'date', label: __('Date', 'wc-account-genius') },
  { key: 'status', label: __('Status', 'wc-account-genius') },
  { key: 'total', label: __('Total', 'wc-account-genius'), align: 'right' },
];

const descriptionItems = [
  { label: __('Order', 'wc-account-genius'), value: '#1042' },
  { label: __('Date', 'wc-account-genius'), value: '12/10/2026' },
  { label: __('Payment', 'wc-account-genius'), value: 'Pix' },
  { label: __('Shipping', 'wc-account-genius'), value: null },
];

const timelineItems = [
  { id: 1, title: __('Order placed', 'wc-account-genius'), date: '10/10/2026', highlight: true },
  { id: 2, title: __('Payment confirmed', 'wc-account-genius'), date: '10/10/2026', text: 'Pix' },
];

function activeTabText(active: string): string {
  /* translators: %s: value of the active tab */
  return sprintf(__('Active tab: %s', 'wc-account-genius'), active);
}

function selectedText(name: string): string {
  /* translators: %s: selected menu item or file name */
  return sprintf(__('Selected %s', 'wc-account-genius'), name);
}
</script>

<template>
  <div class="ag:grid ag:gap-6">
    <AgPageHeader :title="__('Component catalog', 'wc-account-genius')" :description="__('Every component of the shared library, in its states.', 'wc-account-genius')" />

    <SectionCard :eyebrow="__('Admin design system', 'wc-account-genius')" :title="__('Admin layout pieces', 'wc-account-genius')" :description="__('src/admin/ui: the admin screens only. The customer components below take the admin theme here.', 'wc-account-genius')">
      <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-4">
        <BrandMark size="xs" />
        <BrandMark size="sm" />
        <BrandMark size="md" />
        <BrandMark size="lg" />
        <BrandMark size="xl" />
        <span class="ag:rounded-lg ag:bg-ink ag:p-2"><BrandMark size="md" variant="white" /></span>
        <span class="ag:text-primary-700"><BrandMark size="md" variant="mono" /></span>
      </div>
      <div class="ag:divide-y ag:divide-slate-100">
        <FieldRow :label="__('Field row', 'wc-account-genius')" :description="__('Title and description on the left, the control on the right.', 'wc-account-genius')">
          <AgInput :placeholder="__('Placeholder', 'wc-account-genius')" />
        </FieldRow>
        <FieldRow :label="__('With an error', 'wc-account-genius')" :description="__('Errors show below the control.', 'wc-account-genius')" :error="__('This field is required.', 'wc-account-genius')" required>
          <AgInput />
        </FieldRow>
      </div>
    </SectionCard>

    <AgCard :title="__('Buttons', 'wc-account-genius')">
      <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-3">
        <AgButton icon="home">{{ __('Primary', 'wc-account-genius') }}</AgButton>
        <AgButton variant="secondary">{{ __('Secondary', 'wc-account-genius') }}</AgButton>
        <AgButton variant="outline">{{ __('Outline', 'wc-account-genius') }}</AgButton>
        <AgButton variant="ghost">{{ __('Ghost', 'wc-account-genius') }}</AgButton>
        <AgButton variant="danger" icon="trash">{{ __('Danger', 'wc-account-genius') }}</AgButton>
        <AgButton loading>{{ __('Loading', 'wc-account-genius') }}</AgButton>
        <AgButton disabled>{{ __('Disabled', 'wc-account-genius') }}</AgButton>
        <AgButton size="sm">{{ __('Small', 'wc-account-genius') }}</AgButton>
        <AgButton size="lg" icon-end="chevron-right">{{ __('Large', 'wc-account-genius') }}</AgButton>
        <AgIconButton icon="edit" :label="__('Edit', 'wc-account-genius')" />
        <AgIconButton icon="trash" :label="__('Delete', 'wc-account-genius')" variant="danger" />
        <AgLink href="#">{{ __('Link', 'wc-account-genius') }}</AgLink>
        <AgTooltip :text="__('Tooltip text', 'wc-account-genius')"><AgButton variant="outline" size="sm">{{ __('Hover me', 'wc-account-genius') }}</AgButton></AgTooltip>
        <AgDropdown :label="__('More', 'wc-account-genius')" :items="dropdownItems" @select="toasts.info(selectedText($event))" />
      </div>
    </AgCard>

    <AgCard :title="__('Badges, avatars and loading', 'wc-account-genius')">
      <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-3">
        <AgBadge>{{ __('Neutral', 'wc-account-genius') }}</AgBadge>
        <AgBadge tone="success" icon="check">{{ __('Completed', 'wc-account-genius') }}</AgBadge>
        <AgBadge tone="info">{{ __('Processing', 'wc-account-genius') }}</AgBadge>
        <AgBadge tone="warning">{{ __('On hold', 'wc-account-genius') }}</AgBadge>
        <AgBadge tone="danger">{{ __('Cancelled', 'wc-account-genius') }}</AgBadge>
        <AgAvatar name="Maria Silva" />
        <AgAvatar name="João" :size="56" />
        <AgSpinner :size="24" :label="__('Loading', 'wc-account-genius')" />
        <div class="ag:w-48"><AgSkeleton :lines="3" /></div>
      </div>
    </AgCard>

    <AgCard :title="__('Form fields', 'wc-account-genius')">
      <div class="ag:grid ag:gap-4 ag:@3xl:grid-cols-2">
        <AgFormField :label="__('Name', 'wc-account-genius')" :hint="__('As it appears on invoices.', 'wc-account-genius')" required><AgInput v-model="text" :placeholder="__('Your name', 'wc-account-genius')" /></AgFormField>
        <AgFormField :label="__('E-mail', 'wc-account-genius')" :error="__('Enter a valid email address.', 'wc-account-genius')"><AgInput v-model="email" type="email" icon="envelope" /></AgFormField>
        <AgFormField :label="__('Password', 'wc-account-genius')"><AgPasswordInput v-model="password" autocomplete="new-password" show-strength /></AgFormField>
        <AgFormField :label="__('Plan', 'wc-account-genius')">
          <AgSelect v-model="choice" :options="selectOptions" />
        </AgFormField>
        <AgFormField :label="__('Notes', 'wc-account-genius')"><AgTextarea v-model="notes" /></AgFormField>
        <AgFormField :label="__('Billing', 'wc-account-genius')" group>
          <AgRadioGroup v-model="radio" :options="billingOptions" />
        </AgFormField>
        <AgCheckbox v-model="checked" :label="__('Subscribe to the newsletter', 'wc-account-genius')" :description="__('One e-mail a month.', 'wc-account-genius')" />
        <AgFormField :label="__('Enabled', 'wc-account-genius')" inline><AgSwitch v-model="enabled" /></AgFormField>
        <AgFormField :label="__('Color', 'wc-account-genius')"><AgColorPicker v-model="color" /></AgFormField>
        <AgFileUpload :hint="__('PNG or JPG up to 2 MB', 'wc-account-genius')" :max-bytes="2097152" @select="toasts.success(selectedText($event.name))" @error="toasts.error($event)" />
      </div>
    </AgCard>

    <AgCard :title="__('Navigation and tabs', 'wc-account-genius')">
      <div class="ag:grid ag:gap-6 ag:@3xl:grid-cols-[14rem_1fr]">
        <AgNavMenu :label="__('Account', 'wc-account-genius')" active-id="orders" :items="navItems" />
        <AgTabs v-model="tab" :tabs="tabs">
          <template #default="{ active }"><p class="ag:text-sm ag:text-muted">{{ activeTabText(active) }}</p></template>
        </AgTabs>
      </div>
    </AgCard>

    <AgCard :title="__('Data', 'wc-account-genius')" flush>
      <AgTable :columns="columns" :rows="rows" row-key="id">
        <template #cell-status="{ row }"><AgBadge :tone="statuses[row.status].tone">{{ statuses[row.status].label }}</AgBadge></template>
      </AgTable>
      <div class="ag:border-t ag:border-border ag:p-4"><AgPagination v-model="page" :total-pages="12" /></div>
    </AgCard>

    <div class="ag:grid ag:gap-4 ag:@3xl:grid-cols-3">
      <AgStatTile :label="__('Orders', 'wc-account-genius')" value="24" icon="cart" />
      <AgStatTile :label="__('Downloads', 'wc-account-genius')" value="8" icon="arrow-in-down-square-half" />
      <AgStatTile :label="__('Total spent', 'wc-account-genius')" value="R$ 2.340,00" icon="receipt" :hint="__('Since 2023', 'wc-account-genius')" />
    </div>

    <AgCard :title="__('Lists and states', 'wc-account-genius')">
      <div class="ag:grid ag:gap-6 ag:@3xl:grid-cols-2">
        <AgSection :title="__('Description list', 'wc-account-genius')">
          <AgDescriptionList :columns="2" :items="descriptionItems" />
        </AgSection>
        <AgSection :title="__('Timeline', 'wc-account-genius')">
          <AgTimeline :items="timelineItems" />
        </AgSection>
      </div>
      <AgDivider :label="__('or', 'wc-account-genius')" class="ag:my-6" />
      <AgAccordion v-model:open="accordion" :title="__('Accordion', 'wc-account-genius')" :description="__('Collapsible content', 'wc-account-genius')"><p class="ag:text-sm ag:text-muted">{{ __('Hidden content.', 'wc-account-genius') }}</p></AgAccordion>
      <AgEmptyState :title="__('No orders yet', 'wc-account-genius')" :description="__('Orders you place appear here.', 'wc-account-genius')" icon="cart"><AgButton size="sm">{{ __('Browse products', 'wc-account-genius') }}</AgButton></AgEmptyState>
    </AgCard>

    <AgCard :title="__('Feedback', 'wc-account-genius')">
      <div class="ag:grid ag:gap-3">
        <AgNotice tone="success" :title="__('Saved', 'wc-account-genius')">{{ __('Your changes were saved.', 'wc-account-genius') }}</AgNotice>
        <AgNotice tone="error" dismissible>{{ __('Something went wrong.', 'wc-account-genius') }}</AgNotice>
        <AgNotice tone="info">{{ __('Information notice.', 'wc-account-genius') }}</AgNotice>
        <AgNotice tone="warning">{{ __('Warning notice.', 'wc-account-genius') }}</AgNotice>
        <div class="ag:flex ag:flex-wrap ag:gap-2">
          <AgButton variant="outline" @click="toasts.success(__('Saved successfully.', 'wc-account-genius'))">{{ __('Success toast', 'wc-account-genius') }}</AgButton>
          <AgButton variant="outline" @click="toasts.error(__('Could not save.', 'wc-account-genius'))">{{ __('Error toast', 'wc-account-genius') }}</AgButton>
          <AgButton variant="outline" @click="modal = true">{{ __('Open modal', 'wc-account-genius') }}</AgButton>
          <AgButton variant="outline" @click="confirm = true">{{ __('Confirm dialog', 'wc-account-genius') }}</AgButton>
        </div>
      </div>
    </AgCard>

    <AgModal v-model:open="modal" :title="__('Modal title', 'wc-account-genius')" :description="__('Optional description.', 'wc-account-genius')">
      <AgFormField :label="__('Field', 'wc-account-genius')"><AgInput v-model="text" /></AgFormField>
      <template #footer><AgButton variant="ghost" @click="modal = false">{{ __('Cancel', 'wc-account-genius') }}</AgButton><AgButton @click="modal = false">{{ __('Save', 'wc-account-genius') }}</AgButton></template>
    </AgModal>
    <AgConfirmDialog v-model:open="confirm" :title="__('Delete this item?', 'wc-account-genius')" :message="__('This cannot be undone.', 'wc-account-genius')" danger :confirm-label="__('Delete', 'wc-account-genius')" @confirm="confirm = false" />
  </div>
</template>
