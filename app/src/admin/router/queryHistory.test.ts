import { describe, expect, it } from 'vitest';
import { fromAdminSearch, toAdminSearch } from './queryHistory';

const fixed = { page: 'account-genius' };

describe('toAdminSearch', () => {
  it('keeps the wp-admin page and leaves the home route without a tab', () => {
    expect(toAdminSearch('/', fixed)).toBe('?page=account-genius');
  });

  it('turns the route path into the tab argument, before the route query', () => {
    expect(toAdminSearch('/features?module=google_login&field=client_id', fixed)).toBe('?page=account-genius&tab=features&module=google_login&field=client_id');
  });

  it('never lets the route query replace the page or the tab', () => {
    expect(toAdminSearch('/icons?page=other&tab=x', fixed)).toBe('?page=account-genius&tab=icons');
  });

  it('keeps the hash', () => {
    expect(toAdminSearch('/appearance?panel=layout#top', fixed)).toBe('?page=account-genius&tab=appearance&panel=layout#top');
  });
});

describe('fromAdminSearch', () => {
  it('reads the tab as the route path and drops the page', () => {
    expect(fromAdminSearch('?page=account-genius&tab=navigation&edit=orders')).toBe('/navigation?edit=orders');
  });

  it('opens the home route without a tab', () => {
    expect(fromAdminSearch('?page=account-genius')).toBe('/');
    expect(fromAdminSearch('?page=account-genius&field=render_mode')).toBe('/?field=render_mode');
  });

  it('round-trips encoded values', () => {
    const route = fromAdminSearch(toAdminSearch('/features?module=a%20b%26c', fixed));

    expect(new URLSearchParams(route.split('?')[1]).get('module')).toBe('a b&c');
  });
});
