<script setup lang="ts">
import { ref } from 'vue';
import ConfirmDialog from '@/shared/ui/ConfirmDialog.vue';
import FileUpload from '@/shared/ui/FileUpload.vue';
import Icon from '@/shared/icons/Icon.vue';
import IconButton from '@/shared/ui/IconButton.vue';
import Spinner from '@/shared/ui/Spinner.vue';
import UserCard from '@/shared/ui/UserCard.vue';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';
import { useAvatar } from '../../composables/useAvatar';
import { useSession } from '../../stores/session';

/**
 * Customer card of the Classic panel: a large avatar with buttons to change or remove the picture (when
 * the Avatar module is on), the name and the e-mail. Removing the picture asks for confirmation first.
 */
withDefaults(defineProps<{ compact?: boolean; avatarOnly?: boolean }>(), { compact: false, avatarOnly: false });

const session = useSession();
const toasts = useToasts();
const avatar = useAvatar();
const confirmRemove = ref(false);

async function removePicture(): Promise<void> {
  await avatar.remove();
  confirmRemove.value = false;
}

const action = 'ag:absolute ag:flex ag:size-8 ag:items-center ag:justify-center ag:rounded-full ag:shadow-md ag:transition-transform ag:hover:scale-105 ag:focus-within:outline-2 ag:focus-within:outline-offset-2 ag:focus-within:outline-primary';
</script>

<template>
  <UserCard v-if="session.user && compact" :name="session.user.display_name" :email="session.user.email" :avatar="session.user.avatar" />
  <UserCard v-else-if="session.user" :name="session.user.display_name" :email="session.user.email" :avatar="session.user.avatar" stacked :avatar-only="avatarOnly">
    <template v-if="avatar.enabled.value" #avatar-actions>
      <span v-if="avatar.busy.value" class="ag:absolute ag:inset-0 ag:flex ag:items-center ag:justify-center ag:rounded-(--ag-avatar-radius) ag:bg-surface/70">
        <Spinner :size="22" />
      </span>
      <span v-if="session.user.has_avatar" class="ag:absolute ag:-left-1 ag:bottom-0 ag:*:size-8 ag:*:rounded-full ag:*:bg-(--ag-card-bg) ag:*:text-danger ag:*:shadow-md">
        <IconButton icon="trash" size="sm" variant="outline" :label="__('Remove picture')" :disabled="avatar.busy.value" data-ag-action="remove-avatar" @click="confirmRemove = true" />
      </span>
      <FileUpload
        variant="bare"
        :accept="avatar.accept"
        :disabled="avatar.busy.value"
        :label="__('Change picture')"
        :class="[action, 'ag:-right-1 ag:bottom-0 ag:bg-primary ag:text-primary-contrast']"
        @select="avatar.change"
        @error="toasts.error($event)"
      >
        <Icon icon="image" :size="16" />
      </FileUpload>
      <ConfirmDialog
        v-model:open="confirmRemove"
        :title="__('Remove your profile picture?')"
        :message="__('Your picture is deleted and the default one shows in its place. You can upload a new one at any time.')"
        :confirm-label="__('Remove picture')"
        danger
        :loading="avatar.busy.value"
        @confirm="removePicture"
      />
    </template>
  </UserCard>
</template>
