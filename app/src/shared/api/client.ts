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

/** Where the account-genius/v1 namespace lives and the REST nonce of the current user. */
export interface ApiConfig {
  restUrl: string;
  nonce: string;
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
  async function send<T>(method: Method, path: string, body?: unknown): Promise<{ data: T; response: Response }> {
    const url = config.restUrl.replace(/\/?$/, '/') + path.replace(/^\//, '');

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
      });
    } catch {
      throw new ApiError(__('Could not reach the server. Check your connection and try again.', 'wc-account-genius'), 'network_error', 0);
    }

    if (response.status === 204) {
      return { data: undefined as T, response };
    }

    const data = await response.json().catch(() => null);

    if (!response.ok) {
      throw new ApiError(
        data?.message ?? __('The request failed.', 'wc-account-genius'),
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
    async request<T>(method: Method, path: string, body?: unknown): Promise<T> {
      return (await send<T>(method, path, body)).data;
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
