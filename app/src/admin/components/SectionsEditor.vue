<script setup lang="ts">
import { computed, ref } from 'vue';
import Button from '@/shared/ui/Button.vue';
import FormField from '@/shared/ui/FormField.vue';
import IconButton from '@/shared/ui/IconButton.vue';
import Input from '@/shared/ui/Input.vue';
import Select from '@/shared/ui/Select.vue';
import Textarea from '@/shared/ui/Textarea.vue';
import IconField from '../schema/fields/IconField.vue';
import SchemaForm from '../schema/SchemaForm.vue';
import { useAppStore } from '../stores/app';
import { __ } from '@/shared/i18n';
import type { IconRef } from '@/shared/icons/types';
import type { SectionBlockDraft, SectionType } from '../types';

/**
 * Blocks of a "sections" tab: text, cards, FAQ, call to action and links, in order. Each block has a
 * title; list blocks (cards, FAQ, links) hold their own items. Add-ons offer more blocks
 * (`Account_Genius/Tabs/Section_Types`), whose fields render like module settings.
 */
const blocks = defineModel<SectionBlockDraft[]>({ required: true });

const app = useAppStore();
const addonTypes = computed<SectionType[]>(() => app.bootstrap?.section_types ?? []);
const addonType = (type: string) => addonTypes.value.find((item) => item.type === type);

const types = computed(() => [
  { value: 'text', label: __('Text') },
  { value: 'cards', label: __('Cards') },
  { value: 'faq', label: __('Questions and answers') },
  { value: 'cta', label: __('Call to action') },
  { value: 'links', label: __('Links') },
  ...addonTypes.value.map((item) => ({ value: item.type, label: item.label })),
]);

const typeLabel = (type: string) => types.value.find((item) => item.value === type)?.label ?? type;
const adding = ref<SectionBlockDraft['type']>('text');

/** Bound, not a static attribute: vue-tsc misreads "//" in static attributes inside v-for. */
const urlPlaceholder = 'https://';

function blank(type: SectionBlockDraft['type']): SectionBlockDraft {
  const id = `block-${Math.random().toString(36).slice(2, 8)}`;

  if (type === 'text') {
    return { id, type, title: '', content: '' };
  }

  if (type === 'cta') {
    return { id, type, title: '', text: '', label: '', url: '' };
  }

  const addon = addonType(type);

  if (addon) {
    return { id, type, title: '', values: Object.fromEntries(addon.fields.map((field) => [field.key, field.default])) };
  }

  return { id, type, title: '', items: [blankItem(type)] };
}

function blankItem(type: SectionBlockDraft['type']): NonNullable<SectionBlockDraft['items']>[number] {
  return type === 'faq' ? { question: '', answer: '' } : type === 'cards' ? { icon: [], title: '', text: '', url: '' } : { icon: [], label: '', url: '' };
}

function add(): void {
  blocks.value = [...blocks.value, blank(adding.value)];
}

function move(index: number, step: number): void {
  const next = [...blocks.value];
  const [block] = next.splice(index, 1);

  next.splice(index + step, 0, block);
  blocks.value = next;
}

function addItem(block: SectionBlockDraft): void {
  block.items = [...(block.items ?? []), blankItem(block.type)];
}

function removeItem(block: SectionBlockDraft, index: number): void {
  block.items = (block.items ?? []).filter((_item, position) => position !== index);
}

function remove(index: number): void {
  blocks.value = blocks.value.filter((_, position) => position !== index);
}
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-4" data-ag-component="sections-editor">
    <p v-if="!blocks.length" class="ag:rounded-lg ag:border ag:border-dashed ag:border-slate-300 ag:p-4 ag:text-center ag:text-sm ag:text-muted">
      {{ __('No blocks yet. Add the first one below.') }}
    </p>

    <div v-for="(block, index) in blocks" :key="block.id" class="ag:flex ag:flex-col ag:gap-3 ag:rounded-lg ag:border ag:border-slate-200 ag:bg-shell-50 ag:p-4">
      <div class="ag:flex ag:items-center ag:gap-2">
        <span class="ag:flex-1 ag:text-xs ag:font-semibold ag:uppercase ag:tracking-wider ag:text-slate-500">{{ typeLabel(block.type) }}</span>
        <IconButton icon="chevron-left" class="ag:rotate-90" size="sm" :label="__('Move up')" :disabled="index === 0" @click="move(index, -1)" />
        <IconButton icon="chevron-right" class="ag:rotate-90" size="sm" :label="__('Move down')" :disabled="index === blocks.length - 1" @click="move(index, 1)" />
        <IconButton icon="trash" size="sm" :label="__('Remove')" @click="remove(index)" />
      </div>

      <FormField :label="__('Title')">
        <Input v-model="block.title" />
      </FormField>

      <FormField v-if="block.type === 'text'" :label="__('Content')" :hint="__('HTML and shortcodes are allowed.')">
        <Textarea v-model="block.content" :rows="6" monospace />
      </FormField>

      <div v-if="block.type === 'cta'" class="ag:grid ag:gap-3">
        <FormField :label="__('Text')">
          <Textarea v-model="block.text" :rows="3" />
        </FormField>
        <div class="ag:grid ag:gap-3 ag:@2xl:grid-cols-2">
          <FormField :label="__('Button label')">
            <Input v-model="block.label" />
          </FormField>
          <FormField :label="__('Button link')">
            <Input v-model="block.url" type="url" :placeholder="urlPlaceholder" />
          </FormField>
        </div>
      </div>

      <SchemaForm v-if="addonType(block.type)" v-model="block.values!" :schema="{ sections: [], fields: addonType(block.type)!.fields }" :sections="false" />

      <div v-if="block.type === 'cards' || block.type === 'faq' || block.type === 'links'" class="ag:flex ag:flex-col ag:gap-3">
        <div v-for="(item, itemIndex) in block.items" :key="itemIndex" class="ag:grid ag:gap-3 ag:rounded-md ag:border ag:border-slate-200 ag:bg-white ag:p-3">
          <template v-if="block.type === 'faq'">
            <FormField :label="__('Question')">
              <Input v-model="item.question" />
            </FormField>
            <FormField :label="__('Answer')">
              <Textarea v-model="item.answer" :rows="3" />
            </FormField>
          </template>
          <template v-else>
            <div class="ag:grid ag:gap-3 ag:@2xl:grid-cols-2">
              <FormField :label="block.type === 'cards' ? __('Title') : __('Label')">
                <Input v-if="block.type === 'cards'" v-model="item.title" />
                <Input v-else v-model="item.label" />
              </FormField>
              <FormField :label="__('Link')">
                <Input v-model="item.url" type="url" :placeholder="urlPlaceholder" />
              </FormField>
            </div>
            <FormField v-if="block.type === 'cards'" :label="__('Text')">
              <Textarea v-model="item.text" :rows="2" />
            </FormField>
            <FormField :label="__('Icon')">
              <IconField :model-value="item.icon" @update:model-value="item.icon = $event as IconRef | []" />
            </FormField>
          </template>
          <div class="ag:flex ag:justify-end">
            <Button variant="ghost" size="sm" icon="trash" @click="removeItem(block, itemIndex)">{{ __('Remove item') }}</Button>
          </div>
        </div>
        <div><Button variant="outline" size="sm" icon="plus" @click="addItem(block)">{{ __('Add item') }}</Button></div>
      </div>
    </div>

    <div class="ag:flex ag:flex-wrap ag:items-center ag:gap-2">
      <div class="ag:w-56"><Select v-model="adding" :options="types" size="sm" :aria-label="__('Block type')" /></div>
      <Button size="sm" icon="plus" @click="add">{{ __('Add block') }}</Button>
    </div>
  </div>
</template>
