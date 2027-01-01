import { ApiError, type ApiAdapter, type ApiEnvelope, type RequestOptions } from './types';

const SAFE_METHODS = new Set(['GET', 'HEAD', 'OPTIONS']);

export class HttpApiAdapter implements ApiAdapter {
  readonly mode = 'api' as const;
  private readonly baseUrl: string;
  private csrfToken: string | null = null;

  constructor(baseUrl: string) {
    this.baseUrl = baseUrl.replace(/\/+$/, '');
  }

  private async ensureCsrfToken(): Promise<string | null> {
    if (this.csrfToken) {
      return this.csrfToken;
    }

    const res = await fetch(`${this.baseUrl}/auth/csrf`, {
      method: 'GET',
      credentials: 'include',
      headers: { Accept: 'application/json' },
    });

    const payload = (await res.json().catch(() => ({}))) as ApiEnvelope<{ csrf_token?: string }>;
    if (res.ok && payload.data?.csrf_token) {
      this.csrfToken = payload.data.csrf_token;
      return this.csrfToken;
    }

    return null;
  }

  public setCsrfToken(token: string | null): void {
    this.csrfToken = token;
  }

  async request<T>(path: string, options: RequestOptions = {}): Promise<ApiEnvelope<T>> {
    const method = (options.method ?? 'GET').toUpperCase();
    const url = new URL(`${this.baseUrl}${path.startsWith('/') ? path : `/${path}`}`);

    if (options.query) {
      Object.entries(options.query).forEach(([key, value]) => {
        if (value !== undefined && value !== '') {
          url.searchParams.set(key, String(value));
        }
      });
    }

    const headers: Record<string, string> = {
      Accept: 'application/json',
    };

    if (options.body !== undefined) {
      headers['Content-Type'] = 'application/json';
    }

    // Attach server-issued CSRF token on all state-changing requests
    if (!SAFE_METHODS.has(method)) {
      const token = await this.ensureCsrfToken();
      if (token) {
        headers['X-CSRF-Token'] = token;
      }
    }

    const response = await fetch(url.toString(), {
      method,
      credentials: 'include', // Required for HttpOnly PHP session cookies
      headers,
      body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
    });

    const payload = (await response.json().catch(() => ({}))) as ApiEnvelope<T>;

    // Keep local CSRF token synchronized whenever auth endpoints rotate it
    const maybeData = payload?.data as { csrf_token?: string } | undefined;
    if (maybeData && typeof maybeData === 'object' && typeof maybeData.csrf_token === 'string') {
      this.csrfToken = maybeData.csrf_token;
    }

    if (!response.ok || payload.success === false) {
      throw new ApiError(
        payload.message ?? `Request failed with status ${response.status}`,
        response.status,
        payload.errors
      );
    }

    return payload;
  }
}
