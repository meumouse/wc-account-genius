/**
 * Messages between the appearance editor (admin) and the customer panel in its preview iframe
 * (same origin, window.postMessage). Every type starts with "ag:".
 */

/** Screens the editor can open in the preview. */
export type PreviewView =
  | 'dashboard'
  | 'orders'
  | 'order'
  | 'downloads'
  | 'addresses'
  | 'address'
  | 'account'
  | 'payment-methods'
  | 'login'
  | 'lost-password';

/** Editor → preview. */
export type EditorMessage =
  /** Stylesheet of the edited appearance (replaces the saved one). */
  | { type: 'ag:css'; css: string }
  /** Layout values (navigation position, phone navigation, canvas background…). */
  | { type: 'ag:layout'; layout: Record<string, unknown> }
  /** Force the light or dark colors (null: follow the layout color scheme). */
  | { type: 'ag:theme'; theme: 'light' | 'dark' | null }
  /** Outline the elements of these `data-ag-component` names. */
  | { type: 'ag:highlight'; targets: string[] }
  /** Click-to-edit: clicks select components instead of acting. */
  | { type: 'ag:inspect'; enabled: boolean }
  | { type: 'ag:navigate'; view: PreviewView };

/** Preview → editor. */
export type PreviewMessage =
  | { type: 'ag:ready' }
  /** A click in inspect mode: the `data-ag-component` names from the clicked element outwards. */
  | { type: 'ag:select'; components: string[] }
  | { type: 'ag:route'; view: PreviewView | null };

/** Whether a message event carries one of these messages. */
export function isAgMessage<T extends { type: string }>(data: unknown): data is T {
  return typeof data === 'object' && data !== null && typeof (data as { type?: unknown }).type === 'string' && (data as { type: string }).type.startsWith('ag:');
}
