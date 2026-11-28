<script setup lang="ts">
import AgCard from '@/shared/ui/AgCard.vue';
import { __ } from '@/shared/i18n';
import { useAuthPlain } from './authFrame';

/**
 * Frame of the guest screens (sign in, registration, password recovery): a title, a short description,
 * the form and an optional footer (switch between signing in and registering).
 *
 * On the split sign-in screen the form stands on the page itself under a small "Customer area" label
 * and a large title; elsewhere (centered Canvas, Classic) it sits in a card.
 */
withDefaults(defineProps<{ title: string; description?: string }>(), { description: '' });

const plain = useAuthPlain();
</script>

<template>
  <component :is="plain ? 'div' : AgCard" data-ag-component="auth-frame">
    <div :class="['ag:flex ag:flex-col', plain ? 'ag:gap-8' : 'ag:gap-6']">
      <header>
        <p v-if="plain" class="ag:mb-3 ag:text-xs ag:font-semibold ag:uppercase ag:tracking-[0.2em] ag:text-primary">{{ __('Customer area', 'wc-account-genius') }}</p>
        <h1
          :class="[
            'ag:leading-tight ag:text-(--ag-heading-color) ag:[font-weight:var(--ag-heading-weight)]',
            plain ? 'ag:text-[2rem] ag:sm:text-[2.5rem]' : 'ag:text-xl',
          ]"
        >
          {{ title }}
        </h1>
        <p v-if="description" :class="['ag:text-muted', plain ? 'ag:mt-3' : 'ag:mt-2 ag:text-sm']">{{ description }}</p>
      </header>
      <slot />
      <div v-if="$slots.footer" :class="['ag:text-center ag:text-sm ag:text-muted', plain ? 'ag:mt-4' : 'ag:border-t ag:border-(--ag-card-border) ag:pt-5']">
        <slot name="footer" />
      </div>
    </div>
  </component>
</template>
