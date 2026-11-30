/**
 * Behavior of the site account menu (markup rendered by PHP: Site_Menu\Views\account-menu.php).
 *
 * The menu is a native popover opened by its button (`popovertarget`): the browser handles the
 * click, light dismiss, Escape and returning the focus. This script adds what the platform doesn't:
 * `aria-expanded`, entering the menu on a keyboard open, arrow keys (WAI-ARIA menu), closing when the
 * focus leaves, coordinates where CSS anchor positioning is missing and the counters, loaded once
 * from GET /customer/navigation/counts like the panel navigation.
 *
 * Listeners are delegated to the document, so widgets added later (Elementor's editor re-renders
 * them) work without setup.
 */

export interface SiteMenuConfig {
  restUrl: string;
  nonce: string;
}

const ROOT = '[data-ag-site-menu]';
const TRIGGER = `${ROOT} [popovertarget]`;
const PANEL = '.ag-site-menu__panel';
/** Keyboard-reachable entries: menu items, or the links of the visitor panel. */
const ITEMS = '[role="menuitem"]:not([aria-disabled="true"]), a[href]:not([role])';
/** Space between the button and the menu (the panel's `ag:my-2`). */
const GAP = 8;
/** Smallest distance to the viewport edges. */
const EDGE = 12;

/** Menu items of a panel, in order. */
export function itemsOf(panel: HTMLElement): HTMLElement[] {
  return [...panel.querySelectorAll<HTMLElement>(ITEMS)];
}

/** Index of the item a navigation key moves to (wrapping), or null for other keys. */
export function nextIndex(key: string, current: number, count: number): number | null {
  if (count === 0) {
    return null;
  }

  const moves: Record<string, number> = { ArrowDown: current + 1, ArrowUp: current < 0 ? count - 1 : current - 1, Home: 0, End: count - 1 };

  return key in moves ? (moves[key] + count) % count : null;
}

/**
 * Viewport coordinates of a menu below its button (above when there is no room below), aligned with
 * the button's end or start edge and kept inside the viewport. `top` and `left` are the margin box.
 */
export function place(
  button: Pick<DOMRect, 'top' | 'bottom' | 'left' | 'right'>,
  menu: { width: number; height: number },
  viewport: { width: number; height: number },
  align: 'start' | 'end',
): { top: number; left: number } {
  const below = button.bottom;
  const above = button.top - menu.height - GAP * 2;
  const top = below + menu.height + GAP * 2 > viewport.height - EDGE && above >= EDGE ? above : below;
  const left = align === 'start' ? button.left : button.right - menu.width;

  return { top, left: Math.max(EDGE, Math.min(left, viewport.width - menu.width - EDGE)) };
}

export function install(doc: Document, config: SiteMenuConfig | undefined, win: Window & typeof globalThis = window): void {
  const view = win;
  const anchored = typeof view.CSS !== 'undefined' && view.CSS.supports('position-area: block-end');
  const popovers = Object.prototype.hasOwnProperty.call(view.HTMLElement.prototype, 'popover');
  const phone = view.matchMedia('(max-width: 639.98px)');
  const open = new Set<HTMLElement>();
  /** Menus to enter once open: the first or the last item. */
  const enterOnOpen = new WeakMap<HTMLElement, 'first' | 'last'>();
  let pointerTrigger: Element | null = null;
  let counts: Promise<Record<string, number>> | null = null;

  const triggerOf = (panel: HTMLElement) => doc.querySelector<HTMLElement>(`[popovertarget="${panel.id}"]`);
  const panelOf = (trigger: Element) => doc.getElementById(trigger.getAttribute('popovertarget') ?? '');

  function position(panel: HTMLElement): void {
    const trigger = triggerOf(panel);

    if (anchored || phone.matches || !trigger) {
      panel.style.removeProperty('top');
      panel.style.removeProperty('left');

      return;
    }

    const { top, left } = place(
      trigger.getBoundingClientRect(),
      { width: panel.offsetWidth, height: panel.offsetHeight },
      { width: view.innerWidth, height: view.innerHeight },
      panel.dataset.agAlign === 'start' ? 'start' : 'end',
    );

    panel.style.top = `${top}px`;
    panel.style.left = `${left}px`;
  }

  /** Counters of the signed-in customer, requested once per page (warmed on hover: low priority). */
  function loadCounts(): Promise<Record<string, number>> {
    if (!config?.nonce || !doc.querySelector('[data-ag-count]')) {
      return Promise.resolve({});
    }

    counts ??= view
      .fetch(`${config.restUrl}customer/navigation/counts`, { credentials: 'same-origin', headers: { 'X-WP-Nonce': config.nonce }, priority: 'low' })
      .then((response) => (response.ok ? response.json() : {}))
      .then((data: { counts?: Record<string, number> }) => data.counts ?? {})
      .catch(() => ({}));

    return counts.then((values) => {
      doc.querySelectorAll<HTMLElement>(`${ROOT} [data-ag-count]`).forEach((badge) => {
        const value = values[badge.dataset.agCount ?? ''];

        if (typeof value === 'number' && value > 0) {
          badge.textContent = String(value);
          badge.hidden = false;
        }
      });

      return values;
    });
  }

  function focusItem(panel: HTMLElement, which: 'first' | 'last'): void {
    const items = itemsOf(panel);

    (which === 'first' ? items[0] : items[items.length - 1])?.focus({ preventScroll: true });
  }

  doc.addEventListener(
    'pointerdown',
    (event) => {
      pointerTrigger = (event.target as Element | null)?.closest?.(TRIGGER) ?? null;
    },
    true,
  );

  // Hovering a button warms the counters up before the menu opens.
  doc.addEventListener('pointerover', (event) => {
    if ((event.target as Element | null)?.closest?.(TRIGGER)) {
      void loadCounts();
    }
  });

  // Without the Popover API the button leads to the account page.
  doc.addEventListener('click', (event) => {
    const trigger = (event.target as Element | null)?.closest?.<HTMLElement>(TRIGGER);

    if (trigger && !popovers && trigger.dataset.agHref) {
      view.location.assign(trigger.dataset.agHref);
    }
  });

  doc.addEventListener(
    'toggle',
    (event) => {
      const panel = event.target as HTMLElement;

      if (!(panel instanceof view.HTMLElement) || !panel.matches(PANEL)) {
        return;
      }

      const isOpen = (event as ToggleEvent).newState === 'open';
      const trigger = triggerOf(panel);

      trigger?.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

      if (!isOpen) {
        open.delete(panel);

        return;
      }

      open.add(panel);
      position(panel);
      void loadCounts();

      // Keyboard opens (Enter, Space, arrows) enter the menu; a pointer open leaves the focus on the button.
      const enter = enterOnOpen.get(panel) ?? (pointerTrigger === trigger ? null : 'first');

      enterOnOpen.delete(panel);
      pointerTrigger = null;

      if (enter) {
        focusItem(panel, enter);
      }
    },
    true,
  );

  doc.addEventListener('keydown', (event) => {
    const target = event.target as HTMLElement | null;

    // Enter and Space click the button: a keyboard open.
    pointerTrigger = null;
    const trigger = target?.closest?.<HTMLElement>(TRIGGER);

    // Arrow keys on the button open the menu (or move into it when open).
    if (trigger && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
      const panel = panelOf(trigger);

      if (!panel) {
        return;
      }

      event.preventDefault();

      const which = event.key === 'ArrowDown' ? 'first' : 'last';

      if (open.has(panel)) {
        focusItem(panel, which);
      } else if (popovers) {
        enterOnOpen.set(panel, which);
        pointerTrigger = null;
        trigger.click();
      }

      return;
    }

    const panel = target?.closest?.<HTMLElement>(PANEL);

    if (!panel || !open.has(panel)) {
      return;
    }

    const items = itemsOf(panel);
    const next = nextIndex(event.key, items.indexOf(target as HTMLElement), items.length);

    if (next !== null) {
      event.preventDefault();
      items[next].focus({ preventScroll: true });
    }
  });

  // Tab leaves the menu: close it instead of leaving it open behind the focus.
  doc.addEventListener('focusout', (event) => {
    const panel = (event.target as Element | null)?.closest?.<HTMLElement>(PANEL);
    const next = event.relatedTarget as Node | null;

    // Not when the focus goes back to the button: its click closes the menu itself.
    if (panel && open.has(panel) && next && !panel.contains(next) && next !== triggerOf(panel)) {
      panel.hidePopover();
    }
  });

  // The pointer and the focus point at one item (keyboard and mouse don't show two highlights).
  doc.addEventListener(
    'pointermove',
    (event) => {
      const item = (event.target as Element | null)?.closest?.<HTMLElement>(`${PANEL} [role="menuitem"]`);

      if (item && doc.activeElement !== item && event.pointerType === 'mouse') {
        item.focus({ preventScroll: true });
      }
    },
    { passive: true },
  );

  const reposition = () => open.forEach(position);

  view.addEventListener('resize', reposition, { passive: true });
  view.addEventListener('scroll', reposition, { passive: true, capture: true });
}
