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
import AgNavMenu from '@/shared/ui/AgNavMenu.vue';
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
import AgTable from '@/shared/ui/AgTable.vue';
import AgTabs from '@/shared/ui/AgTabs.vue';
import AgTextarea from '@/shared/ui/AgTextarea.vue';
import AgTimeline from '@/shared/ui/AgTimeline.vue';
import AgTooltip from '@/shared/ui/AgTooltip.vue';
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

const rows = [
  { id: 1, order: '#1042', date: '12/10/2026', status: 'Completed', total: 'R$ 189,90' },
  { id: 2, order: '#1038', date: '02/10/2026', status: 'Processing', total: 'R$ 59,00' },
  { id: 3, order: '#1021', date: '18/09/2026', status: 'Cancelled', total: 'R$ 340,00' },
];
const tones = { Completed: 'success', Processing: 'info', Cancelled: 'danger' } as const;
</script>

<template>
  <div class="ag:grid ag:gap-6">
    <AgPageHeader title="Component catalog" description="Every component of the shared library, in its states." />

    <SectionCard eyebrow="Admin design system" title="Admin layout pieces" description="src/admin/ui: the admin screens only. The customer components below take the admin theme here.">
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
        <FieldRow label="Field row" description="Title and description on the left, the control on the right.">
          <AgInput placeholder="Placeholder" />
        </FieldRow>
        <FieldRow label="With an error" description="Errors show below the control." error="This field is required." required>
          <AgInput />
        </FieldRow>
      </div>
    </SectionCard>

    <AgCard title="Buttons">
      <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-3">
        <AgButton icon="home">Primary</AgButton>
        <AgButton variant="secondary">Secondary</AgButton>
        <AgButton variant="outline">Outline</AgButton>
        <AgButton variant="ghost">Ghost</AgButton>
        <AgButton variant="danger" icon="trash">Danger</AgButton>
        <AgButton loading>Loading</AgButton>
        <AgButton disabled>Disabled</AgButton>
        <AgButton size="sm">Small</AgButton>
        <AgButton size="lg" icon-end="chevron-right">Large</AgButton>
        <AgIconButton icon="edit" label="Edit" />
        <AgIconButton icon="trash" label="Delete" variant="danger" />
        <AgLink href="#">Link</AgLink>
        <AgTooltip text="Tooltip text"><AgButton variant="outline" size="sm">Hover me</AgButton></AgTooltip>
        <AgDropdown label="More" :items="[{ id: 'edit', label: 'Edit', icon: 'edit' }, { id: 'delete', label: 'Delete', icon: 'trash', danger: true }]" @select="toasts.info(`Selected ${$event}`)" />
      </div>
    </AgCard>

    <AgCard title="Badges, avatars and loading">
      <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-3">
        <AgBadge>Neutral</AgBadge>
        <AgBadge tone="success" icon="check">Completed</AgBadge>
        <AgBadge tone="info">Processing</AgBadge>
        <AgBadge tone="warning">On hold</AgBadge>
        <AgBadge tone="danger">Cancelled</AgBadge>
        <AgAvatar name="Maria Silva" />
        <AgAvatar name="João" :size="56" />
        <AgSpinner :size="24" label="Loading" />
        <div class="ag:w-48"><AgSkeleton :lines="3" /></div>
      </div>
    </AgCard>

    <AgCard title="Form fields">
      <div class="ag:grid ag:gap-4 ag:@3xl:grid-cols-2">
        <AgFormField label="Name" hint="As it appears on invoices." required><AgInput v-model="text" placeholder="Your name" /></AgFormField>
        <AgFormField label="E-mail" error="Enter a valid email address."><AgInput v-model="email" type="email" icon="envelope" /></AgFormField>
        <AgFormField label="Password"><AgPasswordInput v-model="password" autocomplete="new-password" show-strength /></AgFormField>
        <AgFormField label="Plan">
          <AgSelect v-model="choice" :options="[{ value: 'a', label: 'Option A' }, { value: 'b', label: 'Option B' }]" />
        </AgFormField>
        <AgFormField label="Notes"><AgTextarea v-model="notes" /></AgFormField>
        <AgFormField label="Billing" group>
          <AgRadioGroup v-model="radio" :options="[{ value: 'monthly', label: 'Monthly' }, { value: 'yearly', label: 'Yearly', description: 'Two months free' }]" />
        </AgFormField>
        <AgCheckbox v-model="checked" label="Subscribe to the newsletter" description="One e-mail a month." />
        <AgFormField label="Enabled" inline><AgSwitch v-model="enabled" /></AgFormField>
        <AgFormField label="Color"><AgColorPicker v-model="color" /></AgFormField>
        <AgFileUpload hint="PNG or JPG up to 2 MB" :max-bytes="2097152" @select="toasts.success(`Selected ${$event.name}`)" @error="toasts.error($event)" />
      </div>
    </AgCard>

    <AgCard title="Navigation and tabs">
      <div class="ag:grid ag:gap-6 ag:@3xl:grid-cols-[14rem_1fr]">
        <AgNavMenu
          label="Account"
          active-id="orders"
          :items="[
            { id: 'dashboard', label: 'Dashboard', href: '#', icon: { source: 'boxicons', name: 'home' } },
            { id: 'orders', label: 'Orders', href: '#', icon: { source: 'boxicons', name: 'cart' }, badge: 3 },
            { id: 'account', label: 'Account details', href: '#', icon: { source: 'boxicons', name: 'user' } },
          ]"
        />
        <AgTabs v-model="tab" :tabs="[{ value: 'one', label: 'Overview' }, { value: 'two', label: 'Details', icon: 'info-circle' }, { value: 'three', label: 'History', badge: 4 }]">
          <template #default="{ active }"><p class="ag:text-sm ag:text-muted">Active tab: {{ active }}</p></template>
        </AgTabs>
      </div>
    </AgCard>

    <AgCard title="Data" flush>
      <AgTable :columns="[{ key: 'order', label: 'Order' }, { key: 'date', label: 'Date' }, { key: 'status', label: 'Status' }, { key: 'total', label: 'Total', align: 'right' }]" :rows="rows" row-key="id">
        <template #cell-status="{ row }"><AgBadge :tone="tones[row.status as keyof typeof tones]">{{ row.status }}</AgBadge></template>
      </AgTable>
      <div class="ag:border-t ag:border-border ag:p-4"><AgPagination v-model="page" :total-pages="12" /></div>
    </AgCard>

    <div class="ag:grid ag:gap-4 ag:@3xl:grid-cols-3">
      <AgStatTile label="Orders" value="24" icon="cart" />
      <AgStatTile label="Downloads" value="8" icon="arrow-in-down-square-half" />
      <AgStatTile label="Total spent" value="R$ 2.340,00" icon="receipt" hint="Since 2023" />
    </div>

    <AgCard title="Lists and states">
      <div class="ag:grid ag:gap-6 ag:@3xl:grid-cols-2">
        <AgSection title="Description list">
          <AgDescriptionList :columns="2" :items="[{ label: 'Order', value: '#1042' }, { label: 'Date', value: '12/10/2026' }, { label: 'Payment', value: 'Pix' }, { label: 'Shipping', value: null }]" />
        </AgSection>
        <AgSection title="Timeline">
          <AgTimeline :items="[{ id: 1, title: 'Order placed', date: '10/10/2026', highlight: true }, { id: 2, title: 'Payment confirmed', date: '10/10/2026', text: 'Pix' }]" />
        </AgSection>
      </div>
      <AgDivider label="or" class="ag:my-6" />
      <AgAccordion v-model:open="accordion" title="Accordion" description="Collapsible content"><p class="ag:text-sm ag:text-muted">Hidden content.</p></AgAccordion>
      <AgEmptyState title="No orders yet" description="Orders you place appear here." icon="cart"><AgButton size="sm">Browse products</AgButton></AgEmptyState>
    </AgCard>

    <AgCard title="Feedback">
      <div class="ag:grid ag:gap-3">
        <AgNotice tone="success" title="Saved">Your changes were saved.</AgNotice>
        <AgNotice tone="error" dismissible>Something went wrong.</AgNotice>
        <AgNotice tone="info">Information notice.</AgNotice>
        <AgNotice tone="warning">Warning notice.</AgNotice>
        <div class="ag:flex ag:flex-wrap ag:gap-2">
          <AgButton variant="outline" @click="toasts.success('Saved successfully.')">Success toast</AgButton>
          <AgButton variant="outline" @click="toasts.error('Could not save.')">Error toast</AgButton>
          <AgButton variant="outline" @click="modal = true">Open modal</AgButton>
          <AgButton variant="outline" @click="confirm = true">Confirm dialog</AgButton>
        </div>
      </div>
    </AgCard>

    <AgModal v-model:open="modal" title="Modal title" description="Optional description.">
      <AgFormField label="Field"><AgInput v-model="text" /></AgFormField>
      <template #footer><AgButton variant="ghost" @click="modal = false">Cancel</AgButton><AgButton @click="modal = false">Save</AgButton></template>
    </AgModal>
    <AgConfirmDialog v-model:open="confirm" title="Delete this item?" message="This cannot be undone." danger confirm-label="Delete" @confirm="confirm = false" />
  </div>
</template>
