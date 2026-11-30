<script setup lang="ts">
import AgAddressCard from '@/shared/ui/AgAddressCard.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
import ViewSections from '../components/ViewSections.vue';
import ViewState from '../components/ViewState.vue';
import { customerApi } from '../api';
import { useResource } from '@/shared/composables/useResource';
import { __ } from '@/shared/i18n';
import { useSession } from '../stores/session';

const session = useSession();
const { data, loading, error, reload } = useResource(() => customerApi.addresses());
</script>

<template>
  <div class="ag:flex ag:flex-col ag:gap-6" data-ag-view="addresses">
    <AgPageHeader :title="__('Addresses')" :description="__('The following addresses will be used on the checkout page by default.')" />
    <ViewSections view="addresses" :manifest="session.boot.ui?.views.addresses" :data="data" @reload="reload">
      <template #layout="{ area }">
        <ViewState :loading="loading" :error="error" :lines="2" @retry="reload">
          <component :is="area('main')" />
        </ViewState>
      </template>

      <template #list>
        <div v-if="data" class="ag:grid ag:gap-6 ag:@3xl:grid-cols-2">
          <AgAddressCard v-for="address in Object.values(data)" :key="address!.type" :title="address!.title" :lines="address!.lines">
            <template #actions>
              <AgButton :to="session.endpointPath('edit-address', address!.type)" variant="outline" size="sm" icon="edit">
                {{ address!.lines.length ? __('Edit') : __('Add') }}
              </AgButton>
            </template>
          </AgAddressCard>
        </div>
      </template>
    </ViewSections>
  </div>
</template>
