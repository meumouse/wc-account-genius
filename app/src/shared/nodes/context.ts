import type { InjectionKey } from 'vue';
import type { Method } from '@/shared/api/client';
import type { UiNode, UiPayload } from './types';

/**
 * What the app gives the node renderer: how to call the REST API (nonce, preview transport) and how
 * to turn a My Account endpoint into a path of its router. The customer panel provides it in
 * `extensions.ts`; tests provide their own.
 */
export interface NodeContext {
  /** JSON request to a full URL under the REST root. */
  request: (method: Method, url: string, body?: unknown) => Promise<unknown>;
  /** Router path of an endpoint (`view-order`, 42), or '' when the panel doesn't know it. */
  endpointPath: (endpoint: string, value?: string) => string;
}

export const nodeContextKey: InjectionKey<NodeContext> = Symbol('ag-node-context');

/** The renderer that owns a tree: request actions reload or replace it. */
export interface NodeHost {
  reload: () => void;
  replace: (next: UiPayload | UiNode[]) => void;
}

export const nodeHostKey: InjectionKey<NodeHost> = Symbol('ag-node-host');
