import type { Method } from '@/shared/api/client';
import type { IconData } from '@/shared/icons/types';

/** Question asked before a request action runs (`AgConfirmDialog`). */
export interface NodeConfirm {
  title: string;
  message?: string;
  confirm_label?: string;
  danger?: boolean;
}

/** What pressing a node does (PHP `Ui\Action`, already validated by `Ui\Sanitizer`). */
export type NodeAction =
  | { type: 'link'; url: string; new_tab?: boolean }
  | { type: 'navigate'; endpoint: string; value?: string }
  | {
      type: 'request';
      method: Method;
      /** Full URL under the site's REST root. */
      url: string;
      body?: unknown;
      confirm?: NodeConfirm;
      /** After success: nothing, reload the host's nodes, replace them with the answer, or follow its `redirect`. */
      then?: 'none' | 'reload' | 'replace' | 'redirect';
      success?: string;
    }
  | { type: 'modal'; title: string; description?: string; size?: 'sm' | 'md' | 'lg'; nodes: UiNode[] }
  | { type: 'copy'; value: string; message?: string };

/** A component described by the server: a catalog name, snake_case props, children and an action. */
export interface UiNode {
  component: string;
  props?: Record<string, unknown>;
  children?: UiNode[];
  action?: NodeAction;
  key?: string;
}

/** What `Ui::payload()` sends: the nodes and the data of the icons they use. */
export interface UiPayload {
  nodes: UiNode[];
  icons?: Record<string, IconData>;
}

/** Link field of list items: a URL or a panel endpoint. */
export type NodeLink = { label: string; url: string; new_tab?: boolean } | { label: string; endpoint: string; value?: string };
