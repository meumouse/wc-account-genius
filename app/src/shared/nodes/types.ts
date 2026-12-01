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

/** A section of a view after the plugins' changes (PHP `Ui\View_Manifest`). */
export interface ViewSection {
  id: string;
  area: string;
  /** Public props a plugin changed (a native section's title), or props of a component section. */
  props?: Record<string, unknown>;
  /** An inserted node, drawn in place of a native block. */
  node?: UiNode;
  /** A container node the section is drawn inside. */
  wrap?: UiNode;
  /** Drawn by a component an add-on registered (`registerSectionComponent`). */
  component?: boolean;
  /** Dashboard width (full, two_thirds, half, third). */
  size?: string;
  /** Two columns in a two-column area (account cards). */
  wide?: boolean;
}

/** Column of a table a view lists (the orders table); headers come only for added or renamed ones. */
export interface ViewColumn {
  key: string;
  label?: string;
  align?: 'right';
  /** Added by a plugin: each row brings its cell in `ui.cells[key]`. */
  custom?: boolean;
}

/** What PHP sends for a view (`Ui\Views::payload()`). */
export interface ViewManifest {
  sections: ViewSection[];
  columns?: ViewColumn[];
  icons?: Record<string, IconData>;
}

/** Nodes added to one item of a list (an order row, a download, a saved card). */
export interface ItemUi {
  cells?: Record<string, UiPayload>;
  meta?: UiPayload;
  actions?: UiPayload;
}

/** Link field of list items: a URL or a panel endpoint. */
export type NodeLink = { label: string; url: string; new_tab?: boolean } | { label: string; endpoint: string; value?: string };
