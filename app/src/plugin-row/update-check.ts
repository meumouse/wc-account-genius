import type { UpdateCheckOutcome } from '@/admin/types';

/**
 * "Check for updates" on the Account Genius row of the plugins list (Admin\Plugin_Row).
 *
 * Asks POST /admin/updates/check instead of following the link to the admin-post handler, and
 * answers below the row the way core shows an update: a `plugin-update-tr` row holding an inline
 * notice. The link keeps working without this script; it only reloads the page.
 *
 * An installable update carries core's "update now" link with the `update-link` class inside a row
 * with the plugin's data attributes, so core's updates.js updates in place from there, as it does for
 * any other plugin.
 *
 * The click is delegated: after an in-place update, updates.js rewrites the row meta (and the link).
 * Every word shown comes from the server: the outcome from the route, and the busy and failure labels
 * from the link's data attributes.
 */

export const LINK_SELECTOR = '[data-account-genius-update-check]';
export const RESULT_ATTRIBUTE = 'data-account-genius-update-check-result';

/** Core packages the script uses (wp-api-fetch, wp-a11y). */
export interface WpGlobals {
  apiFetch?: (options: { path: string; method: string }) => Promise<unknown>;
  a11y?: { speak?: (message: string) => void };
}

/** Answer of the route; only the outcome matters here. */
interface CheckResponse {
  outcome?: UpdateCheckOutcome;
}

/**
 * Outcome to show for a failed request: the server's message when it sent one (a 424 says licensing
 * is unavailable), else the failure label of the link.
 */
export function failure(error: unknown, fallback: string): UpdateCheckOutcome {
  const message = error && typeof error === 'object' && typeof (error as { message?: unknown }).message === 'string' ? (error as { message: string }).message : '';

  return { result: 'error', type: 'error', message: message || fallback, action: null };
}

/**
 * Show an outcome below the plugin row, replacing an earlier answer.
 *
 * @param row The Account Genius row.
 * @param outcome What to say.
 * @param hadUpdateRow Whether core marked the row as having an update when the page loaded.
 * @param speak Screen reader announcer.
 */
export function render(row: HTMLTableRowElement, outcome: UpdateCheckOutcome, hadUpdateRow: boolean, speak: (message: string) => void): void {
  const doc = row.ownerDocument;
  const slug = row.getAttribute('data-slug') ?? '';

  row.parentElement?.querySelector(`[${RESULT_ATTRIBUTE}]`)?.remove();
  row.classList.toggle('update', hadUpdateRow);

  // Core already lists the update below the row: point at its link rather than repeat it.
  const coreRow = slug ? doc.getElementById(`${slug}-update`) : null;

  if ('available' === outcome.result && coreRow) {
    speak(outcome.message);
    coreRow.querySelector<HTMLElement>('.update-link')?.focus();

    return;
  }

  const updateRow = doc.createElement('tr');
  const cell = doc.createElement('td');
  const notice = doc.createElement('div');
  const paragraph = doc.createElement('p');

  updateRow.className = `plugin-update-tr${row.classList.contains('active') ? ' active' : ''}`;
  updateRow.setAttribute(RESULT_ATTRIBUTE, outcome.result);
  updateRow.setAttribute('data-slug', slug);
  updateRow.setAttribute('data-plugin', row.getAttribute('data-plugin') ?? '');

  if (slug && !coreRow) {
    updateRow.id = `${slug}-update`;
  }

  cell.colSpan = row.cells.length;
  cell.className = 'plugin-update colspanchange';
  notice.className = `update-message notice inline notice-alt notice-${outcome.type}`;
  paragraph.textContent = outcome.message;

  if (outcome.action?.url) {
    const action = doc.createElement('a');

    action.href = outcome.action.url;
    action.textContent = outcome.action.label;

    if (outcome.action.update) {
      action.className = 'update-link';
    }

    paragraph.append(' ', action);
  }

  notice.appendChild(paragraph);
  cell.appendChild(notice);
  updateRow.appendChild(cell);
  row.classList.add('update');
  row.after(updateRow);

  speak(paragraph.textContent ?? '');
}

/**
 * Take over the clicks on the link. Does nothing without api-fetch: the link then reloads the page.
 *
 * @returns Removes the listener.
 */
export function install(doc: Document, wp: WpGlobals | undefined): () => void {
  const apiFetch = wp?.apiFetch;

  if (!apiFetch) {
    return () => {};
  }

  const speak = (message: string): void => wp?.a11y?.speak?.(message);
  const initialRow = doc.querySelector(LINK_SELECTOR)?.closest<HTMLTableRowElement>('tr[data-plugin]');
  const hadUpdateRow = initialRow?.classList.contains('update') ?? false;
  let busy = false;

  const onClick = (event: MouseEvent): void => {
    const link = event.target instanceof Element ? event.target.closest<HTMLAnchorElement>(LINK_SELECTOR) : null;
    const row = link?.closest<HTMLTableRowElement>('tr[data-plugin]');

    if (!link || !row) {
      return;
    }

    event.preventDefault();

    if (busy) {
      return;
    }

    const label = link.textContent ?? '';
    const fallback = link.getAttribute('data-failed') ?? '';

    busy = true;
    link.textContent = link.getAttribute('data-checking') ?? label;
    link.setAttribute('aria-disabled', 'true');

    apiFetch({ path: link.getAttribute('data-path') ?? '', method: 'POST' })
      .then((response) => {
        const outcome = (response as CheckResponse | null)?.outcome;

        render(row, outcome ?? failure(null, fallback), hadUpdateRow, speak);
      })
      .catch((error: unknown) => render(row, failure(error, fallback), hadUpdateRow, speak))
      .finally(() => {
        busy = false;
        link.textContent = label;
        link.removeAttribute('aria-disabled');
      });
  };

  doc.addEventListener('click', onClick);

  return () => doc.removeEventListener('click', onClick);
}
