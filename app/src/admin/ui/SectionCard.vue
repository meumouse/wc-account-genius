<script setup lang="ts">
/**
 * Titled block of the MeuMouse admin design system (a group of settings, a tool, a status panel).
 * `plain` drops the card chrome so the block can sit directly inside a SettingsPanel; the slots are
 * the content (default), `actions` (top right) and `footer`.
 */
withDefaults(
  defineProps<{
    title?: string;
    description?: string;
    eyebrow?: string;
    plain?: boolean;
    tone?: 'default' | 'danger';
  }>(),
  { title: '', description: '', eyebrow: '', plain: false, tone: 'default' },
);
</script>

<template>
  <section
    :class="[
      'ag:flex ag:flex-col ag:gap-4',
      plain ? '' : 'ag:rounded-lg ag:border ag:bg-white/90 ag:p-5 ag:shadow-soft',
      !plain && tone === 'danger' ? 'ag:border-red-200' : !plain ? 'ag:border-slate-200' : '',
    ]"
    data-ag-component="admin-section-card"
  >
    <div v-if="title || eyebrow || $slots.actions" class="ag:flex ag:flex-wrap ag:items-start ag:justify-between ag:gap-4">
      <div class="ag:min-w-0">
        <p v-if="eyebrow" class="ag:text-xs ag:font-semibold ag:uppercase ag:tracking-[0.2em] ag:text-shell-500">{{ eyebrow }}</p>
        <h2 v-if="title" :class="['ag:text-xl ag:font-semibold', eyebrow ? 'ag:mt-1' : '', tone === 'danger' ? 'ag:text-danger' : 'ag:text-ink']">{{ title }}</h2>
        <p v-if="description" class="ag:mt-2 ag:max-w-3xl ag:text-sm ag:leading-6 ag:text-muted">{{ description }}</p>
      </div>
      <div v-if="$slots.actions" class="ag:flex ag:shrink-0 ag:flex-wrap ag:items-center ag:gap-2">
        <slot name="actions" />
      </div>
    </div>

    <slot />

    <div v-if="$slots.footer" class="ag:flex ag:flex-wrap ag:items-center ag:gap-2 ag:border-t ag:border-slate-100 ag:pt-4">
      <slot name="footer" />
    </div>
  </section>
</template>
