import type { Component } from 'vue';
import GoogleMark from '@/shared/icons/GoogleMark.vue';
import WhatsappMark from '@/shared/icons/WhatsappMark.vue';

/**
 * Brand logos drawn in their own colors on the Features cards, by module id, in place of the
 * module's Boxicons icon (the Joinotify integrations show brands the same way).
 */
export const featureMarks: Record<string, Component> = {
  whatsapp_login: WhatsappMark,
  google_login: GoogleMark,
};
