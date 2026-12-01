<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgEmptyState from '@/shared/ui/AgEmptyState.vue';
import AgIcon from '@/shared/icons/AgIcon.vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgModal from '@/shared/ui/AgModal.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import AgTabs from '@/shared/ui/AgTabs.vue';
import AgTooltip from '@/shared/ui/AgTooltip.vue';
import { iconKey, registerIconData } from '@/shared/icons/registry';
import type { IconPack, IconRef } from '@/shared/icons/types';
import { __ } from '@/shared/i18n';
import { useAppStore } from '../stores/app';
import { loadIconCatalog, searchIcons, type IconCatalog } from './catalog';

const open = defineModel<boolean>('open', { default: false });

const emit = defineEmits<{ select: [ref: IconRef | null] }>();

const store = useAppStore();
const source = ref<'boxicons' | 'custom'>('boxicons');
const pack = ref<IconPack>('basic');
const query = ref('');
const catalog = ref<IconCatalog | null>(null);
const failed = ref('');

const results = computed(() => (catalog.value ? searchIcons(catalog.value, query.value, pack.value) : []));
const custom = computed(() => store.customIcons.filter((icon) => icon.name.toLowerCase().includes(query.value.toLowerCase().trim())));

watch(open, async (value) => {
  if (!value || catalog.value) {
    return;
  }

  try {
    catalog.value = await loadIconCatalog();
  } catch (error) {
    failed.value = error instanceof Error ? error.message : String(error);
  }
});

function chooseBoxicon(name: string, svg: [string, string]): void {
  const ref: IconRef = { source: 'boxicons', name, pack: pack.value };

  registerIconData({ [iconKey(ref)]: svg });
  emit('select', ref);
  open.value = false;
}

function chooseCustom(ref: IconRef): void {
  emit('select', ref);
  open.value = false;
}
</script>

<template>
  <AgModal v-model:open="open" :title="__('Choose an icon')" size="lg">
    <div class="ag:flex ag:flex-col ag:gap-4">
      <AgTabs
        v-model="source"
        variant="pills"
        :tabs="[
          { value: 'boxicons', label: __('Boxicons') },
          { value: 'custom', label: __('My icons'), badge: store.customIcons.length },
        ]"
      />
      <div class="ag:flex ag:flex-wrap ag:gap-2">
        <div class="ag:min-w-48 ag:flex-1">
          <AgInput v-model="query" type="search" icon="search" :placeholder="__('Search icons')" />
        </div>
        <AgTabs
          v-if="source === 'boxicons'"
          v-model="pack"
          variant="pills"
          :tabs="[
            { value: 'basic', label: __('Outline') },
            { value: 'filled', label: __('Filled') },
            { value: 'brands', label: __('Brands') },
          ]"
        />
      </div>

      <template v-if="source === 'boxicons'">
        <p v-if="failed" class="ag:text-sm ag:text-danger">{{ failed }}</p>
        <div v-else-if="!catalog" class="ag:grid ag:grid-cols-8 ag:gap-2"><AgSkeleton v-for="n in 16" :key="n" height="3rem" /></div>
        <div v-else class="ag:grid ag:max-h-[50vh] ag:grid-cols-[repeat(auto-fill,minmax(4.5rem,1fr))] ag:gap-2 ag:overflow-y-auto">
          <!-- The full name: the caption under the icon is truncated. -->
          <AgTooltip v-for="icon in results" :key="icon.name" :text="icon.name" :describe="false">
            <button
              type="button"
              class="ag:flex ag:flex-col ag:items-center ag:gap-1 ag:rounded-control ag:border ag:border-transparent ag:p-2 ag:text-text ag:hover:border-primary ag:hover:bg-primary/5 ag:focus-visible:outline-2 ag:focus-visible:outline-primary"
              @click="chooseBoxicon(icon.name, icon.svg)"
            >
              <svg :viewBox="icon.svg[0]" width="24" height="24" fill="currentColor" aria-hidden="true" v-html="icon.svg[1]" />
              <span class="ag:w-full ag:truncate ag:text-center ag:text-[10px] ag:text-muted">{{ icon.name }}</span>
            </button>
          </AgTooltip>
        </div>
        <p v-if="catalog && results.length >= 240" class="ag:text-xs ag:text-muted">{{ __('Showing the first results; refine the search to find more icons.') }}</p>
      </template>

      <template v-else>
        <AgEmptyState v-if="custom.length === 0" icon="image" :title="__('No uploaded icons')" :description="__('Upload your own icons on the Icons screen.')">
          <AgButton to="/icons" size="sm" variant="outline" @click="open = false">{{ __('Go to Icons') }}</AgButton>
        </AgEmptyState>
        <div v-else class="ag:grid ag:grid-cols-[repeat(auto-fill,minmax(4.5rem,1fr))] ag:gap-2">
          <!-- The full name: the caption under the icon is truncated. -->
          <AgTooltip v-for="icon in custom" :key="icon.id" :text="icon.name" :describe="false">
            <button
              type="button"
              class="ag:flex ag:flex-col ag:items-center ag:gap-1 ag:rounded-control ag:border ag:border-transparent ag:p-2 ag:text-text ag:hover:border-primary ag:hover:bg-primary/5"
              @click="chooseCustom(icon.ref)"
            >
              <AgIcon :icon="icon.ref" :size="24" />
              <span class="ag:w-full ag:truncate ag:text-center ag:text-[10px] ag:text-muted">{{ icon.name }}</span>
            </button>
          </AgTooltip>
        </div>
      </template>
    </div>
    <template #footer>
      <AgButton variant="ghost" @click="emit('select', null); open = false">{{ __('No icon') }}</AgButton>
    </template>
  </AgModal>
</template>
