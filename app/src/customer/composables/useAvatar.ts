import { computed, ref } from 'vue';
import { customerApi, uploadAvatar } from '../api';
import { useToasts } from '@/shared/composables/useToasts';
import { downscaleImage } from '@/shared/image';
import { __ } from '@/shared/i18n';
import { useSession } from '../stores/session';

/**
 * Profile picture of the customer (Avatar module): upload, removal and the busy state they share. Any
 * file size is accepted: the browser shrinks large photos before sending them and the server stores
 * a 512 px AVIF (or WebP).
 */
export function useAvatar() {
  const session = useSession();
  const toasts = useToasts();
  const busy = ref(false);

  const enabled = computed(() => session.isModuleActive('avatar'));
  const accept = 'image/jpeg,image/png,image/gif,image/webp,image/avif';

  async function change(file: File): Promise<void> {
    busy.value = true;

    try {
      const { url } = await uploadAvatar(await downscaleImage(file));

      session.setUser({ avatar: url, has_avatar: true });
      toasts.success(__('Profile picture updated.'));
    } catch (reason) {
      toasts.error(reason instanceof Error ? reason.message : String(reason));
    } finally {
      busy.value = false;
    }
  }

  async function remove(): Promise<void> {
    busy.value = true;

    try {
      const { url } = await customerApi.deleteAvatar();

      session.setUser({ avatar: url, has_avatar: false });
    } catch (reason) {
      toasts.error(reason instanceof Error ? reason.message : String(reason));
    } finally {
      busy.value = false;
    }
  }

  return { enabled, accept, busy, change, remove };
}
