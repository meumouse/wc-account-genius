import { __ } from '@/shared/i18n';

/** Validation messages keyed by field, from `data.fields` of a 422 WP_Error. */
export type FieldErrors = Record<string, string>;

/**
 * Error thrown for non-2xx responses, mapped from the WP_Error payload.
 */
export class ApiError extends Error {
  constructor(
    message: string,
    public readonly code: string,
    public readonly status: number,
    public readonly fields: FieldErrors = {},
    public readonly data: Record<string, unknown> = {},
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

export type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';

/**
 * Answers requests without the network (the appearance preview serves sample data). Returning
 * undefined sends the request to the server; throwing an ApiError fails it.
 */
export type Transport = (method: Method, path: string, body?: unknown) => Promise<{ data: unknown; total?: number; totalPages?: number } | undefined>;

/** Where the account-genius/v1 namespace lives and the REST nonce of the current user. */
export interface ApiConfig {
  restUrl: string;
  nonce: string;
  transport?: Transport;
}

/** Fetch options of one request. */
export interface RequestOptions {
  /**
   * `low` for data the user may need later (counters, unread dots): it waits behind the requests a
   * screen needs instead of competing with them. Browsers without fetch priorities ignore it.
   */
  priority?: RequestPriority;
  signal?: AbortSignal;
}

/** A page of a list route, with the totals from X-WP-Total and X-WP-TotalPages. */
export interface Page<T> {
  items: T[];
  total: number;
  totalPages: number;
}

/**
 * Create a client bound to one app's config (the admin and the customer panel print their own).
 *
 * @param config REST root of the namespace and nonce.
 */
export function createApiClient(config: ApiConfig) {
  const base = config.restUrl.replace(/\/?$/, '/');

  async function send<T>(method: Method, path: string, body?: unknown, options: RequestOptions = {}): Promise<{ data: T; response: Response }> {
    const local = config.transport ? await config.transport(method, path, body) : undefined;

    if (local) {
      const headers = { 'X-WP-Total': String(local.total ?? 0), 'X-WP-TotalPages': String(local.totalPages ?? 1) };

      return { data: local.data as T, response: new Response(null, { status: 200, headers }) };
    }

    return fetchJson<T>(method, base + path.replace(/^\//, ''), body, options);
  }

  async function fetchJson<T>(method: Method, url: string, body?: unknown, options: RequestOptions = {}): Promise<{ data: T; response: Response }> {
    let response: Response;

    try {
      response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
          Accept: 'application/json',
          'X-WP-Nonce': config.nonce,
          ...(body === undefined ? {} : { 'Content-Type': 'application/json' }),
        },
        body: body === undefined ? undefined : JSON.stringify(body),
        ...(options.priority ? { priority: options.priority } : {}),
        ...(options.signal ? { signal: options.signal } : {}),
      });
    } catch (reason) {
      // A request the caller aborted keeps its AbortError, so callers can tell it from a network error.
      if (reason instanceof DOMException && reason.name === 'AbortError') {
        throw reason;
      }

      throw new ApiError(__('Could not reach the server. Check your connection and try again.'), 'network_error', 0);
    }

    if (response.status === 204) {
      return { data: undefined as T, response };
    }

    const data = await response.json().catch(() => null);

    if (!response.ok) {
      throw new ApiError(
        data?.message ?? __('The request failed.'),
        data?.code ?? 'unknown_error',
        response.status,
        data?.data?.fields ?? {},
        data?.data && typeof data.data === 'object' ? data.data : {},
      );
    }

    return { data: data as T, response };
  }

  return {
    /** Send a JSON request to a route relative to the namespace, e.g. "customer/orders". */
    async request<T>(method: Method, path: string, body?: unknown, options?: RequestOptions): Promise<T> {
      return (await send<T>(method, path, body, options)).data;
    },

    /**
     * Send a JSON request to a full URL of the same site's REST API (another namespace, e.g. an
     * add-on route a node action names). URLs inside the namespace go through `request()` (preview
     * transport included); other origins are refused, so the nonce never leaves the site.
     */
    async requestUrl<T>(method: Method, url: string, body?: unknown): Promise<T> {
      if (url.startsWith(base)) {
        return (await send<T>(method, url.slice(base.length), body)).data;
      }

      const target = new URL(url, window.location.href);

      if (target.origin !== new URL(base, window.location.href).origin) {
        throw new ApiError(__('The request failed.'), 'invalid_url', 0);
      }

      return (await fetchJson<T>(method, target.href, body)).data;
    },

    /** GET a paginated list route. */
    async requestPage<T>(path: string): Promise<Page<T>> {
      const { data, response } = await send<T[]>('GET', path);

      return {
        items: Array.isArray(data) ? data : [],
        total: Number(response.headers.get('X-WP-Total') ?? 0),
        totalPages: Math.max(1, Number(response.headers.get('X-WP-TotalPages') ?? 1)),
      };
    },
  };
}

export type ApiClient = ReturnType<typeof createApiClient>;

/**
 * Query string from a params object: empty values are skipped, arrays become key[]=value.
 */
export function query(params: Record<string, unknown>): string {
  const search = new URLSearchParams();

  for (const [key, value] of Object.entries(params)) {
    if (Array.isArray(value)) {
      value.forEach((item) => search.append(`${key}[]`, String(item)));
    } else if (value !== undefined && value !== null && value !== '') {
      search.append(key, String(value));
    }
  }

  const text = search.toString();

  return text ? `?${text}` : '';
}
