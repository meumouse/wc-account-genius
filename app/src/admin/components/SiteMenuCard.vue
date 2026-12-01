<script setup lang="ts">
import { computed } from 'vue';
import CopyValue from '@/shared/ui/CopyValue.vue';
import AdminDescriptionList from '../ui/AdminDescriptionList.vue';
import FieldRow from '../ui/FieldRow.vue';
import SectionCard from '../ui/SectionCard.vue';
import { __ } from '@/shared/i18n';

/**
 * How to place the account menu in the site header: the shortcode (also in classic menus) and the
 * Elementor widget, with the shortcode attributes (Site_Menu\Account_Menu::defaults()).
 */
const SHORTCODE = '[account_genius_menu]';

const attributes = computed(() => [
  { key: 'items', label: 'items', value: __('Tab ids separated by commas, e.g. orders,downloads,customer-logout. Default: the account menu above.') },
  { key: 'guest', label: 'guest', value: __('For visitors: menu (sign in and create account, default), link (straight to the sign-in page) or hidden.') },
  { key: 'avatar', label: 'avatar, name, greeting', value: __('Avatar, first name and "Hello," on the button: yes (default) or no.') },
  { key: 'header', label: 'header, icons, counts', value: __('Name and e-mail at the top of the menu, item icons and counters: yes (default) or no.') },
  { key: 'align', label: 'align', value: __('Menu edge aligned with the button: end (default) or start.') },
  { key: 'theme', label: 'theme', value: __('Menu colors: light (default), dark or auto (follows the device).') },
  { key: 'avatar_size', label: 'avatar_size', value: __('Avatar size in pixels, 24 to 96 (default 40).') },
  { key: 'class', label: 'class', value: __('Extra CSS classes.') },
]);
</script>

<template>
  <SectionCard
    plain
    :title="__('Account menu on your site')"
    :description="__('Put the account menu in your site header: customers see their avatar and the menu above, visitors a button to sign in or create an account.')"
  >
    <div class="ag:divide-y ag:divide-slate-100">
      <FieldRow :label="__('Shortcode')" :description="__('In a Shortcode block, a widget or your theme\'s header builder.')">
        <CopyValue :value="SHORTCODE" :label="__('Shortcode')" data-ag-action="copy-site-menu-shortcode" />
      </FieldRow>
      <FieldRow :label="__('Classic menus')" :description="__('Appearance → Menus: add a custom link with the shortcode as its navigation label and any URL (for example #). The link becomes the account menu.')">
        <CopyValue :value="SHORTCODE" :label="__('Navigation label')" />
      </FieldRow>
      <FieldRow :label="__('Elementor')" :description="__('Search for the \'Account menu\' widget in the editor: the same options as the shortcode, plus a preview of what visitors see.')">
        <span class="ag:text-sm ag:text-slate-600">{{ __('Account menu') }}</span>
      </FieldRow>
      <FieldRow :label="__('Shortcode options')" stacked>
        <AdminDescriptionList :items="attributes">
          <template v-for="item in attributes" :key="item.key" #[`value-${item.key}`]>
            <span class="ag:break-normal">{{ item.value }}</span>
          </template>
        </AdminDescriptionList>
      </FieldRow>
    </div>
  </SectionCard>
</template>
