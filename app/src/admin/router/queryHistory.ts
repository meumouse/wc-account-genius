import { createWebHistory, type RouterHistory } from 'vue-router';

/** Query argument that names the routed screen (`admin.php?page=account-genius&tab=features`). */
export const SCREEN_PARAM = 'tab';

/** Query arguments WordPress needs to load the screen: kept on every URL, never part of a route. */
export const FIXED_PARAMS = ['page'] as const;

interface UrlParts {
  path: string;
  search: string;
  hash: string;
}

function split(url: string): UrlParts {
  const hashIndex = url.indexOf('#');
  const hash = hashIndex > -1 ? url.slice(hashIndex) : '';
  const rest = hashIndex > -1 ? url.slice(0, hashIndex) : url;
  const searchIndex = rest.indexOf('?');

  return {
    path: searchIndex > -1 ? rest.slice(0, searchIndex) : rest,
    search: searchIndex > -1 ? rest.slice(searchIndex + 1) : '',
    hash,
  };
}

/**
 * Router location (`/features?module=google_login`) → query string of the wp-admin screen
 * (`?page=account-genius&tab=features&module=google_login`). The first segment of the path becomes
 * `tab`; the home route (`/`) has none.
 */
export function toAdminSearch(location: string, fixed: Record<string, string>): string {
  const { path, search, hash } = split(location);
  const params = new URLSearchParams();

  for (const [key, value] of Object.entries(fixed)) {
    params.set(key, value);
  }

  const screen = path.replace(/^\/+|\/+$/g, '');

  if (screen) {
    params.set(SCREEN_PARAM, decodeURIComponent(screen));
  }

  for (const [key, value] of new URLSearchParams(search)) {
    if (key !== SCREEN_PARAM && !(key in fixed)) {
      params.append(key, value);
    }
  }

  return `?${params.toString()}${hash}`;
}

/** Query string of the wp-admin screen → router location: the inverse of `toAdminSearch()`. */
export function fromAdminSearch(url: string, fixed: readonly string[] = FIXED_PARAMS): string {
  const { search, hash } = split(url);
  const params = new URLSearchParams(search);
  const query = new URLSearchParams();

  for (const [key, value] of params) {
    if (key !== SCREEN_PARAM && !fixed.includes(key)) {
      query.append(key, value);
    }
  }

  const screen = (params.get(SCREEN_PARAM) ?? '').replace(/^\/+|\/+$/g, '');
  const path = `/${screen.split('/').map(encodeURIComponent).join('/')}`;
  const rest = query.toString();

  return `${path}${rest ? `?${rest}` : ''}${hash}`;
}

/** The fixed arguments of the current URL (the wp-admin `page`). */
function currentFixed(): Record<string, string> {
  const params = new URLSearchParams(window.location.search);
  const fixed: Record<string, string> = {};

  for (const key of FIXED_PARAMS) {
    const value = params.get(key);

    if (value !== null) {
      fixed[key] = value;
    }
  }

  return fixed;
}

/**
 * Router history kept in the query string of the wp-admin screen instead of the hash: every screen,
 * dialog and editor state is a plain admin URL (`admin.php?page=account-genius&tab=features&module=…`)
 * that can be bookmarked, shared or linked from PHP (`Admin\Menu::url()`).
 *
 * It wraps the HTML5 history on the current admin path and translates its locations both ways, so
 * routes keep their paths. Hash URLs of earlier versions (`#/features`) are rewritten on load.
 */
export function createQueryHistory(): RouterHistory {
  const fixed = currentFixed();
  const { pathname, hash } = window.location;

  if (hash.startsWith('#/')) {
    window.history.replaceState(window.history.state, '', `${pathname}${toAdminSearch(hash.slice(1), fixed)}`);
  }

  const inner = createWebHistory(pathname);
  const toInternal = (location: string) => fromAdminSearch(location);
  const toExternal = (location: string) => toAdminSearch(location, fixed);

  return {
    base: inner.base,
    get location() {
      return toInternal(inner.location);
    },
    get state() {
      return inner.state;
    },
    push: (to, data) => inner.push(toExternal(to), data),
    replace: (to, data) => inner.replace(toExternal(to), data),
    go: (delta, triggerListeners) => inner.go(delta, triggerListeners),
    listen: (callback) => inner.listen((to, from, info) => callback(toInternal(to), toInternal(from), info)),
    createHref: (location) => inner.createHref(toExternal(location)),
    destroy: () => inner.destroy(),
  };
}
