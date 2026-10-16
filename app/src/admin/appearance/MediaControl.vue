<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import AgButton from '@/shared/ui/AgButton.vue';
import { __ } from '@/shared/i18n';

/** An image from the media library, stored as its attachment id (0: none). */
const model = defineModel<number>({ default: 0 });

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
const media = () => (window as unknown as { wp?: { media?: WpMedia } }).wp?.media;
const imageUrl = (attachment: MediaAttachment) => attachment.sizes?.medium?.url ?? attachment.sizes?.thumbnail?.url ?? attachment.url ?? '';

async function refresh(): Promise<void> {
  const wpMedia = media();

  if (!model.value || !wpMedia) {
    url.value = '';

    return;
  }

  const attachment = wpMedia.attachment(model.value);

  await attachment.fetch().catch(() => null);
  url.value = imageUrl(attachment.toJSON());
}

function choose(): void {
  const wpMedia = media();

  if (!wpMedia) {
    return;
  }

  const frame = wpMedia({ title: __('Choose an image', 'wc-account-genius'), library: { type: 'image' }, multiple: false, button: { text: __('Use this image', 'wc-account-genius') } });

  frame.on('select', () => {
    const attachment = frame.state().get('selection').first().toJSON();

    model.value = attachment.id;
    url.value = imageUrl(attachment);
  });
  frame.open();
}

onMounted(refresh);
watch(model, (value) => {
  if (!value) {
    url.value = '';
  }
});
</script>

<template>
  <div class="ag:flex ag:items-center ag:gap-3">
    <div class="ag:flex ag:h-12 ag:w-20 ag:shrink-0 ag:items-center ag:justify-center ag:overflow-hidden ag:rounded-control ag:border ag:border-border ag:bg-surface-muted">
      <img v-if="url" :src="url" alt="" class="ag:max-h-full ag:max-w-full ag:object-contain" />
    </div>
    <div class="ag:flex ag:flex-wrap ag:gap-2">
      <AgButton size="sm" variant="outline" icon="image" @click="choose">{{ model ? __('Replace', 'wc-account-genius') : __('Choose', 'wc-account-genius') }}</AgButton>
      <AgButton v-if="model" size="sm" variant="ghost" @click="model = 0">{{ __('Remove', 'wc-account-genius') }}</AgButton>
    </div>
  </div>
</template>
