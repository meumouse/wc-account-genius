<script setup lang="ts">
import BrandMark from '../ui/BrandMark.vue';
import FieldRow from '../ui/FieldRow.vue';
import SectionCard from '../ui/SectionCard.vue';
import { ref } from 'vue';
import Accordion from '@/shared/ui/Accordion.vue';
import Avatar from '@/shared/ui/Avatar.vue';
import Badge from '@/shared/ui/Badge.vue';
import Button from '@/shared/ui/Button.vue';
import Card from '@/shared/ui/Card.vue';
import Checkbox from '@/shared/ui/Checkbox.vue';
import ColorPicker from '@/shared/ui/ColorPicker.vue';
import ConfirmDialog from '@/shared/ui/ConfirmDialog.vue';
import DescriptionList from '@/shared/ui/DescriptionList.vue';
import Divider from '@/shared/ui/Divider.vue';
import Dropdown from '@/shared/ui/Dropdown.vue';
import EmptyState from '@/shared/ui/EmptyState.vue';
import FileUpload from '@/shared/ui/FileUpload.vue';
import FormField from '@/shared/ui/FormField.vue';
import IconButton from '@/shared/ui/IconButton.vue';
import Input from '@/shared/ui/Input.vue';
import Link from '@/shared/ui/Link.vue';
import Modal from '@/shared/ui/Modal.vue';
import NavMenu, { type NavMenuItem } from '@/shared/ui/NavMenu.vue';
import Notice from '@/shared/ui/Notice.vue';
import PageHeader from '@/shared/ui/PageHeader.vue';
import Pagination from '@/shared/ui/Pagination.vue';
import PasswordInput from '@/shared/ui/PasswordInput.vue';
import RadioGroup from '@/shared/ui/RadioGroup.vue';
import Section from '@/shared/ui/Section.vue';
import Select from '@/shared/ui/Select.vue';
import Skeleton from '@/shared/ui/Skeleton.vue';
import Spinner from '@/shared/ui/Spinner.vue';
import StatTile from '@/shared/ui/StatTile.vue';
import Switch from '@/shared/ui/Switch.vue';
import Table, { type TableColumn } from '@/shared/ui/Table.vue';
import Tabs from '@/shared/ui/Tabs.vue';
import Textarea from '@/shared/ui/Textarea.vue';
import Timeline from '@/shared/ui/Timeline.vue';
import Tooltip from '@/shared/ui/Tooltip.vue';
import { __, sprintf } from '@/shared/i18n';
import { useToasts } from '@/shared/composables/useToasts';

/**
 * Internal catalog of the component library (`&tab=components`, not in the menu): every component in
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
  completed: { label: __('Completed'), tone: 'success' },
  processing: { label: __('Processing'), tone: 'info' },
  cancelled: { label: __('Cancelled'), tone: 'danger' },
} as const;

type StatusKey = keyof typeof statuses;

const rows: { id: number; order: string; date: string; status: StatusKey; total: string }[] = [
  { id: 1, order: '#1042', date: '12/10/2026', status: 'completed', total: 'R$ 189,90' },
  { id: 2, order: '#1038', date: '02/10/2026', status: 'processing', total: 'R$ 59,00' },
  { id: 3, order: '#1021', date: '18/09/2026', status: 'cancelled', total: 'R$ 340,00' },
];

const dropdownItems = [
  { id: 'edit', label: __('Edit'), icon: 'edit' },
  { id: 'delete', label: __('Delete'), icon: 'trash', danger: true },
];

const selectOptions = [
  { value: 'a', label: __('Option A') },
  { value: 'b', label: __('Option B') },
];

const billingOptions = [
  { value: 'monthly', label: __('Monthly') },
  { value: 'yearly', label: __('Yearly'), description: __('Two months free') },
];

const navItems: NavMenuItem[] = [
  { id: 'dashboard', label: __('Dashboard'), href: '#', icon: { source: 'boxicons', name: 'home' } },
  { id: 'orders', label: __('Orders'), href: '#', icon: { source: 'boxicons', name: 'cart' }, badge: 3 },
  { id: 'account', label: __('Account details'), href: '#', icon: { source: 'boxicons', name: 'user' } },
];

const tabs = [
  { value: 'one', label: __('Overview') },
  { value: 'two', label: __('Details'), icon: 'info-circle' },
  { value: 'three', label: __('History'), badge: 4 },
];

const columns: TableColumn[] = [
  { key: 'order', label: __('Order') },
  { key: 'date', label: __('Date') },
  { key: 'status', label: __('Status') },
  { key: 'total', label: __('Total'), align: 'right' },
];

const descriptionItems = [
  { label: __('Order'), value: '#1042' },
  { label: __('Date'), value: '12/10/2026' },
  { label: __('Payment'), value: 'Pix' },
  { label: __('Shipping'), value: null },
];

const timelineItems = [
  { id: 1, title: __('Order placed'), date: '10/10/2026', highlight: true },
  { id: 2, title: __('Payment confirmed'), date: '10/10/2026', text: 'Pix' },
];

function activeTabText(active: string): string {
  /* translators: %s: value of the active tab */
  return sprintf(__('Active tab: %s'), active);
}

function selectedText(name: string): string {
  /* translators: %s: selected menu item or file name */
  return sprintf(__('Selected %s'), name);
}
</script>

<template>
  <div class="ag:grid ag:gap-6">
    <PageHeader :title="__('Component catalog')" :description="__('Every component of the shared library, in its states.')" />

    <SectionCard :eyebrow="__('Admin design system')" :title="__('Admin layout pieces')" :description="__('src/admin/ui: the admin screens only. The customer components below take the admin theme here.')">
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
        <FieldRow :label="__('Field row')" :description="__('Title and description on the left, the control on the right.')">
          <Input :placeholder="__('Placeholder')" />
        </FieldRow>
        <FieldRow :label="__('With an error')" :description="__('Errors show below the control.')" :error="__('This field is required.')" required>
          <Input />
        </FieldRow>
      </div>
    </SectionCard>

    <Card :title="__('Buttons')">
      <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-3">
        <Button icon="home">{{ __('Primary') }}</Button>
        <Button variant="secondary">{{ __('Secondary') }}</Button>
        <Button variant="outline">{{ __('Outline') }}</Button>
        <Button variant="ghost">{{ __('Ghost') }}</Button>
        <Button variant="danger" icon="trash">{{ __('Danger') }}</Button>
        <Button loading>{{ __('Loading') }}</Button>
        <Button disabled>{{ __('Disabled') }}</Button>
        <Button size="sm">{{ __('Small') }}</Button>
        <Button size="lg" icon-end="chevron-right">{{ __('Large') }}</Button>
        <IconButton icon="edit" :label="__('Edit')" />
        <IconButton icon="trash" :label="__('Delete')" variant="danger" />
        <Link href="#">{{ __('Link') }}</Link>
        <Tooltip :text="__('Tooltip text')"><Button variant="outline" size="sm">{{ __('Hover me') }}</Button></Tooltip>
        <Dropdown :label="__('More')" :items="dropdownItems" @select="toasts.info(selectedText($event))" />
      </div>
    </Card>

    <Card :title="__('Badges, avatars and loading')">
      <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-3">
        <Badge>{{ __('Neutral') }}</Badge>
        <Badge tone="success" icon="check">{{ __('Completed') }}</Badge>
        <Badge tone="info">{{ __('Processing') }}</Badge>
        <Badge tone="warning">{{ __('On hold') }}</Badge>
        <Badge tone="danger">{{ __('Cancelled') }}</Badge>
        <Avatar name="Maria Silva" />
        <Avatar name="João" :size="56" />
        <Spinner :size="24" :label="__('Loading')" />
        <div class="ag:w-48"><Skeleton :lines="3" /></div>
      </div>
    </Card>

    <Card :title="__('Form fields')">
      <div class="ag:grid ag:gap-4 ag:@3xl:grid-cols-2">
        <FormField :label="__('Name')" :hint="__('As it appears on invoices.')" required><Input v-model="text" :placeholder="__('Your name')" /></FormField>
        <FormField :label="__('E-mail')" :error="__('Enter a valid email address.')"><Input v-model="email" type="email" icon="envelope" /></FormField>
        <FormField :label="__('Password')"><PasswordInput v-model="password" autocomplete="new-password" show-strength /></FormField>
        <FormField :label="__('Plan')">
          <Select v-model="choice" :options="selectOptions" />
        </FormField>
        <FormField :label="__('Notes')"><Textarea v-model="notes" /></FormField>
        <FormField :label="__('Billing')" group>
          <RadioGroup v-model="radio" :options="billingOptions" />
        </FormField>
        <Checkbox v-model="checked" :label="__('Subscribe to the newsletter')" :description="__('One e-mail a month.')" />
        <FormField :label="__('Enabled')" inline><Switch v-model="enabled" /></FormField>
        <FormField :label="__('Color')"><ColorPicker v-model="color" /></FormField>
        <FileUpload :hint="__('PNG or JPG up to 2 MB')" :max-bytes="2097152" @select="toasts.success(selectedText($event.name))" @error="toasts.error($event)" />
      </div>
    </Card>

    <Card :title="__('Navigation and tabs')">
      <div class="ag:grid ag:gap-6 ag:@3xl:grid-cols-[14rem_1fr]">
        <NavMenu :label="__('Account')" active-id="orders" :items="navItems" />
        <Tabs v-model="tab" :tabs="tabs">
          <template #default="{ active }"><p class="ag:text-sm ag:text-muted">{{ activeTabText(active) }}</p></template>
        </Tabs>
      </div>
    </Card>

    <Card :title="__('Data')" flush>
      <Table :columns="columns" :rows="rows" row-key="id">
        <template #cell-status="{ row }"><Badge :tone="statuses[row.status].tone">{{ statuses[row.status].label }}</Badge></template>
      </Table>
      <div class="ag:border-t ag:border-border ag:p-4"><Pagination v-model="page" :total-pages="12" /></div>
    </Card>

    <div class="ag:grid ag:gap-4 ag:@3xl:grid-cols-3">
      <StatTile :label="__('Orders')" value="24" icon="cart" />
      <StatTile :label="__('Downloads')" value="8" icon="arrow-in-down-square-half" />
      <StatTile :label="__('Total spent')" value="R$ 2.340,00" icon="receipt" :hint="__('Since 2023')" />
    </div>

    <Card :title="__('Lists and states')">
      <div class="ag:grid ag:gap-6 ag:@3xl:grid-cols-2">
        <Section :title="__('Description list')">
          <DescriptionList :columns="2" :items="descriptionItems" />
        </Section>
        <Section :title="__('Timeline')">
          <Timeline :items="timelineItems" />
        </Section>
      </div>
      <Divider :label="__('or')" class="ag:my-6" />
      <Accordion v-model:open="accordion" :title="__('Accordion')" :description="__('Collapsible content')"><p class="ag:text-sm ag:text-muted">{{ __('Hidden content.') }}</p></Accordion>
      <EmptyState :title="__('No orders yet')" :description="__('Orders you place appear here.')" icon="cart"><Button size="sm">{{ __('Browse products') }}</Button></EmptyState>
    </Card>

    <Card :title="__('Feedback')">
      <div class="ag:grid ag:gap-3">
        <Notice tone="success" :title="__('Saved')">{{ __('Your changes were saved.') }}</Notice>
        <Notice tone="error" dismissible>{{ __('Something went wrong.') }}</Notice>
        <Notice tone="info">{{ __('Information notice.') }}</Notice>
        <Notice tone="warning">{{ __('Warning notice.') }}</Notice>
        <div class="ag:flex ag:flex-wrap ag:gap-2">
          <Button variant="outline" @click="toasts.success(__('Saved successfully.'))">{{ __('Success toast') }}</Button>
          <Button variant="outline" @click="toasts.error(__('Could not save.'))">{{ __('Error toast') }}</Button>
          <Button variant="outline" @click="modal = true">{{ __('Open modal') }}</Button>
          <Button variant="outline" @click="confirm = true">{{ __('Confirm dialog') }}</Button>
        </div>
      </div>
    </Card>

    <Modal v-model:open="modal" :title="__('Modal title')" :description="__('Optional description.')">
      <FormField :label="__('Field')"><Input v-model="text" /></FormField>
      <template #footer><Button variant="ghost" @click="modal = false">{{ __('Cancel') }}</Button><Button @click="modal = false">{{ __('Save') }}</Button></template>
    </Modal>
    <ConfirmDialog v-model:open="confirm" :title="__('Delete this item?')" :message="__('This cannot be undone.')" danger :confirm-label="__('Delete')" @confirm="confirm = false" />
  </div>
</template>
