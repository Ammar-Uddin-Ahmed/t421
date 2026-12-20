import { API_BASE } from '@/lib/config';
import { LOCKED_TRACK } from '@/lib/variant';
import { currentLanguage } from '@/i18n';

import type { ValidationErrors } from './types';

export class ApiError extends Error {
  status: number;
  errors?: ValidationErrors;
  body?: unknown;

  constructor(message: string, status: number, errors?: ValidationErrors, body?: unknown) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
    this.body = body;
  }

  /** First validation message for a field, if any. */
  field(name: string): string | undefined {
    return this.errors?.[name]?.[0];
  }

  get isNetwork() {
    return this.status === 0;
  }
}

let authToken: string | null = null;
let onUnauthorized: (() => void) | null = null;

export function setAuthToken(token: string | null) {
  authToken = token;
}

export function getAuthToken() {
  return authToken;
}

/** Registered by AuthProvider: a 401 on an authenticated call logs the user out. */
export function setUnauthorizedHandler(handler: (() => void) | null) {
  onUnauthorized = handler;
}

type Query = Record<string, string | number | boolean | null | undefined>;

type RequestOptions = {
  method?: 'GET' | 'POST' | 'PATCH' | 'PUT' | 'DELETE';
  body?: unknown;
  query?: Query;
  signal?: AbortSignal;
};

/**
 * The backend's SetLocale middleware ranks the signed-in user's saved locale above Accept-Language,
 * so we also send `?lang=` (highest priority) to make every response follow the app language.
 */
export function buildUrl(path: string, query?: Query): string {
  const url = `${API_BASE}/${path.replace(/^\/+/, '')}`;
  const params: Query = { ...query, lang: currentLanguage() };
  const qs = Object.entries(params)
    .filter(([, v]) => v !== undefined && v !== null && v !== '')
    .map(([k, v]) => `${encodeURIComponent(k)}=${encodeURIComponent(String(v))}`)
    .join('&');
  return qs ? `${url}?${qs}` : url;
}

export function authHeaders(): Record<string, string> {
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'Accept-Language': currentLanguage(),
  };
  if (authToken) headers.Authorization = `Bearer ${authToken}`;
  // Tells the server which app this is, so per-app flags apply. It can only narrow features (see backend Features).
  if (LOCKED_TRACK) headers['X-Lisan-App'] = LOCKED_TRACK;
  return headers;
}

export async function api<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const headers = authHeaders();
  let body: string | undefined;
  if (options.body !== undefined) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(options.body);
  }

  let response: Response;
  try {
    response = await fetch(buildUrl(path, options.query), {
      method: options.method ?? 'GET',
      headers,
      body,
      signal: options.signal,
    });
  } catch (e) {
    if ((e as Error)?.name === 'AbortError') throw e;
    throw new ApiError('network', 0);
  }

  const text = await response.text();
  let json: any = undefined;
  if (text) {
    try {
      json = JSON.parse(text);
    } catch {
      json = undefined;
    }
  }

  if (!response.ok) {
    if (response.status === 401 && authToken) onUnauthorized?.();
    const message = (json && typeof json.message === 'string' && json.message) || `HTTP ${response.status}`;
    throw new ApiError(message, response.status, json?.errors, json);
  }

  return json as T;
}

export const get = <T>(path: string, query?: Query, signal?: AbortSignal) => api<T>(path, { query, signal });
export const post = <T>(path: string, body?: unknown) => api<T>(path, { method: 'POST', body: body ?? {} });
export const patch = <T>(path: string, body?: unknown) => api<T>(path, { method: 'PATCH', body: body ?? {} });
export const put = <T>(path: string, body?: unknown) => api<T>(path, { method: 'PUT', body: body ?? {} });
export const del = <T>(path: string) => api<T>(path, { method: 'DELETE' });
