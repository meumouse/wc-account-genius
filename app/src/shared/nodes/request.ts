import { inject, ref } from 'vue';
import { nodeContextKey, nodeHostKey } from './context';
import type { NodeAction, UiNode, UiPayload } from './types';
import { ApiError, type FieldErrors } from '@/shared/api/client';
import { useToasts } from '@/shared/composables/useToasts';
import { __ } from '@/shared/i18n';

type RequestAction = Extract<NodeAction, { type: 'request' }>;

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

/**
 * Runs the request actions of nodes (buttons, forms): sends the request through the app's node
 * context, shows the success or error toast and does what the action asks after success (reload or
 * replace the host's nodes, follow the answer's `redirect`).
 */
export function useNodeRequest() {
  const context = inject(nodeContextKey, null);
  const host = inject(nodeHostKey, null);
  const toasts = useToasts();
  const busy = ref(false);

  /**
   * Send the request. `extra` is merged into the action's body (a form's values).
   *
   * @returns Field errors of a 422 answer (empty otherwise), or null after success.
   */
  async function send(action: RequestAction, extra: Record<string, unknown> = {}): Promise<FieldErrors | null> {
    if (busy.value || !context) {
      return {};
    }

    busy.value = true;

    try {
      const body = isRecord(action.body) || Object.keys(extra).length ? { ...(isRecord(action.body) ? action.body : {}), ...extra } : action.body;
      const result = await context.request(action.method, action.url, body);
      const message = action.success || (isRecord(result) && typeof result.message === 'string' ? result.message : '');

      if (message) {
        toasts.success(message);
      }

      if (action.then === 'reload') {
        host?.reload();
      } else if (action.then === 'replace' && (Array.isArray(result) || (isRecord(result) && Array.isArray(result.nodes)))) {
        host?.replace(result as UiPayload | UiNode[]);
      } else if (action.then === 'redirect' && isRecord(result) && typeof result.redirect === 'string') {
        const target = new URL(result.redirect, window.location.href);

        if (target.protocol === 'https:' || target.protocol === 'http:') {
          window.location.assign(target.href);
        }
      }

      return null;
    } catch (error) {
      toasts.error(error instanceof Error ? error.message : __('The request failed.'));

      return error instanceof ApiError ? error.fields : {};
    } finally {
      busy.value = false;
    }
  }

  return { busy, send };
}
