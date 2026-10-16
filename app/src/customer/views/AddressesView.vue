<script setup lang="ts">
import AgAddressCard from '@/shared/ui/AgAddressCard.vue';
import AgButton from '@/shared/ui/AgButton.vue';
import AgPageHeader from '@/shared/ui/AgPageHeader.vue';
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
    <AgPageHeader :title="__('Addresses', 'wc-account-genius')" :description="__('The following addresses will be used on the checkout page by default.', 'wc-account-genius')" />
    <ViewState :loading="loading" :error="error" :lines="2" @retry="reload">
      <div v-if="data" class="ag:grid ag:gap-6 ag:@3xl:grid-cols-2">
        <AgAddressCard v-for="address in Object.values(data)" :key="address!.type" :title="address!.title" :lines="address!.lines">
          <template #actions>
            <AgButton :to="session.endpointPath('edit-address', address!.type)" variant="outline" size="sm" icon="edit">
              {{ address!.lines.length ? __('Edit', 'wc-account-genius') : __('Add', 'wc-account-genius') }}
            </AgButton>
          </template>
        </AgAddressCard>
      </div>
    </ViewState>
  </div>
</template>
