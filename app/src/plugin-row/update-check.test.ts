// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest';
import type { UpdateCheckOutcome } from '@/admin/types';
import { failure, install, LINK_SELECTOR, render, RESULT_ATTRIBUTE } from './update-check';

function table(): HTMLTableRowElement {
  document.body.innerHTML = `
    <table><tbody id="the-list">
      <tr class="active" data-slug="account-genius" data-plugin="wc-account-genius/wc-account-genius.php">
        <th></th><td></td>
        <td><a href="admin-post.php" data-account-genius-update-check data-path="/account-genius/v1/admin/updates/check" data-checking="Checking…" data-failed="Could not check.">Check for updates</a></td>
      </tr>
    </tbody></table>`;

  return document.querySelector('tr[data-plugin]') as HTMLTableRowElement;
}

const available: UpdateCheckOutcome = {
  result: 'available',
  type: 'warning',
  message: 'A new version is available.',
  action: { url: 'update.php?action=upgrade-plugin', label: 'Update to version 3.1.0', update: true },
};

describe('render', () => {
  beforeEach(() => {
    document.body.innerHTML = '';
  });

  it('adds a core-style update row with the action as an update-link', () => {
    const row = table();
    const speak = vi.fn();

    render(row, available, false, speak);

    const answer = row.nextElementSibling as HTMLTableRowElement;

    expect(answer.className).toBe('plugin-update-tr active');
    expect(answer.getAttribute(RESULT_ATTRIBUTE)).toBe('available');
    expect(answer.getAttribute('data-plugin')).toBe('wc-account-genius/wc-account-genius.php');
    expect(answer.id).toBe('account-genius-update');
    expect((answer.cells[0] as HTMLTableCellElement).colSpan).toBe(3);
    expect(answer.querySelector('.notice-warning')).not.toBeNull();
    expect(answer.querySelector('a.update-link')?.getAttribute('href')).toBe('update.php?action=upgrade-plugin');
    expect(row.classList.contains('update')).toBe(true);
    expect(speak).toHaveBeenCalledWith('A new version is available. Update to version 3.1.0');
  });

  it('replaces the previous answer and keeps a plain link for non-update actions', () => {
    const row = table();

    render(row, available, false, vi.fn());
    render(row, { result: 'unlicensed', type: 'warning', message: 'Needs a license.', action: { url: 'admin.php?page=account-genius-license', label: 'Manage license', update: false } }, false, vi.fn());

    expect(document.querySelectorAll(`[${RESULT_ATTRIBUTE}]`)).toHaveLength(1);
    expect(document.querySelector('.update-link')).toBeNull();
    expect(document.querySelector(`[${RESULT_ATTRIBUTE}] a`)?.textContent).toBe('Manage license');
  });

  it('drops the update link when a later answer is not an update', () => {
    const row = table();

    render(row, available, false, vi.fn());
    render(row, { result: 'current', type: 'info', message: 'Up to date.', action: null }, false, vi.fn());

    expect(document.querySelector(`[${RESULT_ATTRIBUTE}]`)?.getAttribute(RESULT_ATTRIBUTE)).toBe('current');
    expect(document.querySelector(`[${RESULT_ATTRIBUTE}] a`)).toBeNull();
  });

  it('points at the update core already lists instead of repeating it', () => {
    const row = table();
    const core = document.createElement('tr');

    core.id = 'account-genius-update';
    core.innerHTML = '<td><a class="update-link" href="#">update now</a></td>';
    row.after(core);

    const speak = vi.fn();

    render(row, available, true, speak);

    expect(document.querySelector(`[${RESULT_ATTRIBUTE}]`)).toBeNull();
    expect(document.activeElement).toBe(core.querySelector('.update-link'));
    expect(speak).toHaveBeenCalledWith('A new version is available.');
  });
});

describe('failure', () => {
  it('uses the server message when there is one, else the link label', () => {
    expect(failure({ code: 'account_genius_integration_unavailable', message: 'Licensing is unavailable.' }, 'Could not check.').message).toBe('Licensing is unavailable.');
    expect(failure(new TypeError(''), 'Could not check.').message).toBe('Could not check.');
    expect(failure(undefined, 'Could not check.')).toEqual({ result: 'error', type: 'error', message: 'Could not check.', action: null });
  });
});

describe('install', () => {
  it('asks the route on click and shows its outcome without following the link', async () => {
    table();

    const apiFetch = vi.fn().mockResolvedValue({ update_available: false, outcome: { result: 'current', type: 'info', message: 'Up to date.', action: null } });

    const uninstall = install(document, { apiFetch, a11y: { speak: vi.fn() } });

    const link = document.querySelector(LINK_SELECTOR) as HTMLAnchorElement;
    const event = new MouseEvent('click', { bubbles: true, cancelable: true });

    link.dispatchEvent(event);

    expect(event.defaultPrevented).toBe(true);
    expect(link.textContent).toBe('Checking…');
    expect(apiFetch).toHaveBeenCalledWith({ path: '/account-genius/v1/admin/updates/check', method: 'POST' });

    await vi.waitFor(() => expect(link.textContent).toBe('Check for updates'));

    expect(document.querySelector(`[${RESULT_ATTRIBUTE}] p`)?.textContent).toBe('Up to date.');
    expect(link.hasAttribute('aria-disabled')).toBe(false);

    uninstall();
  });

  it('leaves the link alone without api-fetch', () => {
    table();
    install(document, undefined)();

    const event = new MouseEvent('click', { bubbles: true, cancelable: true });

    (document.querySelector(LINK_SELECTOR) as HTMLAnchorElement).dispatchEvent(event);

    expect(event.defaultPrevented).toBe(false);
  });
});
