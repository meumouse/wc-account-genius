<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AgInput from '@/shared/ui/AgInput.vue';
import AgNotice from '@/shared/ui/AgNotice.vue';
import AgSelect from '@/shared/ui/AgSelect.vue';
import AgSkeleton from '@/shared/ui/AgSkeleton.vue';
import MediaControl from '../appearance/MediaControl.vue';
import FieldRow from '../ui/FieldRow.vue';
import SectionCard from '../ui/SectionCard.vue';
import { useScreenForm } from '../composables/useSettingsScreen';
import { adminApi } from '../api';
import { useAppStore } from '../stores/app';
import { useToasts } from '@/shared/composables/useToasts';
import { optionList, type LayoutOption, type SiteBrand } from '@/shared/tokens';
import { __ } from '@/shared/i18n';

/**
 * Sign-in screen of the customer panel (layout, image, title and text). These are layout options of
 * the appearance (also in the appearance editor); the screen saves only them, the layout save merges.
 * Empty title and text fall back to the site title and tagline (Settings → General), shown as placeholders.
 */
interface SignInDraft {
  auth_layout: string;
  auth_image: number;
  auth_title: string;
  auth_text: string;
}

const KEYS = ['auth_layout', 'auth_image', 'auth_title', 'auth_text'] as const;

const store = useAppStore();
const toasts = useToasts();
const loading = ref(true);
const options = ref<Record<string, LayoutOption>>({});
const site = ref<SiteBrand | null>(null);
const draft = ref<SignInDraft>({ auth_layout: 'split', auth_image: 0, auth_title: '', auth_text: '' });
const saved = ref('');

const dirty = computed(() => !loading.value && JSON.stringify(draft.value) !== saved.value);
const canvas = computed(() => store.values('general').render_mode === 'canvas');
const split = computed(() => draft.value.auth_layout !== 'centered');
const label = (key: (typeof KEYS)[number], fallback: string) => options.value[key]?.label ?? fallback;

onMounted(async () => {
  try {
    const appearance = await adminApi.appearance();
    const layout = appearance.values.layout as Record<string, unknown>;

    site.value = appearance.site ?? null;
    options.value = Object.fromEntries(appearance.layout.filter((option) => (KEYS as readonly string[]).includes(option.key)).map((option) => [option.key, option]));
    draft.value = {
      auth_layout: String(layout.auth_layout ?? options.value.auth_layout?.default ?? 'split'),
      auth_image: Number(layout.auth_image ?? 0),
      auth_title: String(layout.auth_title ?? ''),
      auth_text: String(layout.auth_text ?? ''),
    };
    saved.value = JSON.stringify(draft.value);
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));
  } finally {
    loading.value = false;
  }
});

async function save(): Promise<boolean> {
  try {
    const clean: SignInDraft = { ...draft.value, auth_title: draft.value.auth_title.trim(), auth_text: draft.value.auth_text.trim() };

    await adminApi.saveAppearance({ layout: { ...clean } });
    draft.value = clean;
    saved.value = JSON.stringify(clean);

    return true;
  } catch (error) {
    toasts.error(error instanceof Error ? error.message : String(error));

    return false;
  }
}

useScreenForm({ dirty, save, discard: () => (draft.value = JSON.parse(saved.value)) });
</script>

<template>
  <SectionCard plain :title="__('Sign-in screen')" :description="__('What guests see on My Account: sign in, registration and password recovery.')">
    <AgNotice v-if="!canvas" tone="info">
      {{ __('In Classic mode the sign-in form sits in a card inside your theme. The layout and the image below apply in Canvas mode.') }}
    </AgNotice>

    <div v-if="loading" class="ag:grid ag:gap-2"><AgSkeleton v-for="n in 3" :key="n" height="3rem" /></div>
    <div v-else class="ag:divide-y ag:divide-slate-100">
      <FieldRow :label="label('auth_layout', __('Layout'))">
        <AgSelect v-model="draft.auth_layout" :options="optionList(options.auth_layout?.options ?? {})" />
      </FieldRow>
      <template v-if="split">
        <FieldRow :label="__('Image')" :description="__('Fills the side panel next to the form on large screens. Without an image the panel shows the site icon, title and tagline over a pattern.')">
          <MediaControl v-model="draft.auth_image" large :hint="__('Recommended size: 960 × 1080 px (JPG, PNG or WebP). The image is cropped to fill the panel.')" />
        </FieldRow>
        <FieldRow :label="__('Title')" :description="__('Over the image or the pattern. Empty: the site title from Settings → General (no text over an image).')">
          <AgInput v-model="draft.auth_title" :placeholder="site?.name || undefined" />
        </FieldRow>
        <FieldRow :label="__('Text')" :description="__('Empty: the site tagline from Settings → General (no text over an image).')">
          <AgInput v-model="draft.auth_text" :placeholder="site?.tagline || __('Track your orders, download your files and manage your account in one place.')" />
        </FieldRow>
      </template>
    </div>
  </SectionCard>
</template>
