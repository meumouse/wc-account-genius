<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import { __ } from '@/shared/i18n';

/**
 * An image from the media library, stored as its attachment id (0: none). The media modal also
 * uploads new images. `large` shows a photo-sized preview (the sign-in image, 8:9 like its recommended
 * 960 × 1080 px) instead of a logo slot; `hint` (recommended size, formats) shows below the buttons.
 * `fallback` is the image the panel uses while none is chosen (the site logo), shown faded in the slot.
 */
const model = defineModel<number>({ default: 0 });

withDefaults(defineProps<{ large?: boolean; hint?: string; fallback?: string }>(), { large: false, hint: '', fallback: '' });

interface MediaAttachment {
  id: number;
  url: string;
  sizes?: Record<string, { url: string }>;
}

interface MediaFrame {
  on(event: 'select', callback: () => void): void;
  open(): void;
  state(): { get(key: 'selection'): { first(): { toJSON(): MediaAttachment } } };
}

interface WpMedia {
  (options: Record<string, unknown>): MediaFrame;
  attachment(id: number): { fetch(): Promise<unknown>; toJSON(): MediaAttachment };
}

const url = ref('');
/** Attachment the preview shows, so a value set from outside (discarding a draft) refreshes it. */
let shown = 0;
const media = () => (window as unknown as { wp?: { media?: WpMedia } }).wp?.media;
const imageUrl = (attachment: MediaAttachment) => attachment.sizes?.medium?.url ?? attachment.sizes?.thumbnail?.url ?? attachment.url ?? '';

async function refresh(): Promise<void> {
  const wpMedia = media();
  const id = model.value;

  if (id === shown && (url.value || !id)) {
    return;
  }

  shown = id;

  if (!id || !wpMedia) {
    url.value = '';

    return;
  }

  const attachment = wpMedia.attachment(id);

  await attachment.fetch().catch(() => null);

  if (shown === id) {
    url.value = imageUrl(attachment.toJSON());
  }
}

function choose(): void {
  const wpMedia = media();

  if (!wpMedia) {
    return;
  }

  const frame = wpMedia({ title: __('Choose an image'), library: { type: 'image' }, multiple: false, button: { text: __('Use this image') } });

  frame.on('select', () => {
    const attachment = frame.state().get('selection').first().toJSON();

    shown = attachment.id;
    url.value = imageUrl(attachment);
    model.value = attachment.id;
  });
  frame.open();
}

onMounted(refresh);
watch(model, refresh);
</script>

<template>
  <div :class="['ag:flex ag:gap-3', large ? 'ag:flex-col ag:items-start' : 'ag:items-center']">
    <div
      v-if="large"
      :class="[
        'ag:relative ag:flex ag:aspect-[8/9] ag:w-full ag:max-w-60 ag:items-center ag:justify-center ag:overflow-hidden ag:rounded-lg ag:bg-shell-50 ag:text-slate-500',
        url ? 'ag:border ag:border-slate-200' : 'ag:border ag:border-dashed ag:border-slate-300',
      ]"
    >
      <img v-if="url" :src="url" alt="" class="ag:absolute ag:inset-0 ag:size-full ag:object-cover" />
      <span v-else class="ag:px-4 ag:text-center ag:text-sm ag:font-semibold">{{ __('No image') }}</span>
    </div>
    <div v-else class="ag:flex ag:h-12 ag:w-20 ag:shrink-0 ag:items-center ag:justify-center ag:overflow-hidden ag:rounded-control ag:border ag:border-border ag:bg-surface-muted">
      <img v-if="url" :src="url" alt="" class="ag:max-h-full ag:max-w-full ag:object-contain" />
      <img v-else-if="fallback" :src="fallback" alt="" class="ag:max-h-full ag:max-w-full ag:object-contain ag:opacity-50" />
    </div>
    <div class="ag:flex ag:flex-wrap ag:gap-2">
      <AgButton size="sm" variant="outline" icon="image" @click="choose">{{ model ? __('Replace') : large ? __('Choose or upload') : __('Choose') }}</AgButton>
      <AgButton v-if="model" size="sm" variant="ghost" @click="model = 0">{{ __('Remove') }}</AgButton>
    </div>
    <p v-if="hint" class="ag:text-xs ag:text-slate-500">{{ hint }}</p>
  </div>
</template>
