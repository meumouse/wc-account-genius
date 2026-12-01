<script setup lang="ts">
import { Whatsapp } from '@boxicons/vue';

/**
 * The WhatsApp logo in WhatsApp green (a brand mark, like GoogleMark: its color is not a token).
 * Imported where it is drawn only, so the customer panel bundle doesn't carry it: there the
 * whatsapp_login module sends the logo with the boot payload.
 */
withDefaults(defineProps<{ size?: number }>(), { size: 18 });
</script>

<template>
  <Whatsapp pack="brands" fill="#25D366" :width="size" :height="size" aria-hidden="true" focusable="false" class="ag:shrink-0" data-ag-component="whatsapp-mark" />
</template>
