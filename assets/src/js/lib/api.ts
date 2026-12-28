import type { DoipRuntime } from '../types';

const fallback: DoipRuntime = {
  ajaxUrl: '/wp-admin/admin-ajax.php',
  restUrl: '/wp-json/doip/v1/',
  nonce: '',
  nonces: {},
  restNonce: '',
  isLoggedIn: false,
  locale: 'zh_CN',
  themeUrl: '',
  enablePjax: true,
  defaultTheme: 'dark',
};

function coerceTheme(value: unknown): DoipRuntime['defaultTheme'] {
  return value === 'light' || value === 'auto' || value === 'dark' ? value : 'dark';
}

// wp_localize_script stringifies all values, so PHP booleans arrive as "1"
// (true) or "" (false). Coerce them back so the typed boolean fields are honest.
function coerceBool(value: unknown): boolean {
  return value === true || value === '1' || value === 1;
}

const runtime: DoipRuntime = ((): DoipRuntime => {
  const injected = (window as unknown as { DoipRuntime?: Partial<DoipRuntime> }).DoipRuntime;
  if (!injected || typeof injected !== 'object') {
    return fallback;
  }
  return {
    ...fallback,
    ...injected,
    nonces: { ...fallback.nonces, ...(injected.nonces ?? {}) },
    isLoggedIn: coerceBool(injected.isLoggedIn),
    enablePjax: injected.enablePjax === undefined ? fallback.enablePjax : coerceBool(injected.enablePjax),
    defaultTheme: coerceTheme(injected.defaultTheme),
  };
})();

export interface AjaxOk<T> {
  success: true;
  data: T;
}

export interface AjaxErr {
  success: false;
  data: { message: string; code?: string };
}

export type AjaxResponse<T> = AjaxOk<T> | AjaxErr;

function isAjaxResponse<T>(value: unknown): value is AjaxResponse<T> {
  return (
    typeof value === 'object' &&
    value !== null &&
    'success' in value &&
    typeof (value as { success: unknown }).success === 'boolean'
  );
}

function nonceFor(action: string): string {
  return runtime.nonces[action] ?? runtime.nonce;
}

const NONCE_REFRESH_ACTION = 'doip_nonce_refresh';

function messageFrom(parsed: AjaxResponse<unknown> | null, status: number): string {
  if (parsed && !parsed.success && typeof parsed.data?.message === 'string' && parsed.data.message !== '') {
    return parsed.data.message;
  }
  return `AJAX HTTP ${status}`;
}

async function readAjax<T>(response: Response): Promise<AjaxResponse<T> | null> {
  let text = '';
  try {
    text = await response.text();
  } catch {
    return null;
  }
  if (text === '') return null;
  try {
    const parsed: unknown = JSON.parse(text);
    return isAjaxResponse<T>(parsed) ? parsed : null;
  } catch {
    return null;
  }
}

function isNonceExpired(response: Response, parsed: AjaxResponse<unknown> | null): boolean {
  return response.status === 403 && parsed !== null && !parsed.success && parsed.data?.code === 'nonce_expired';
}

async function refreshNonces(signal?: AbortSignal): Promise<boolean> {
  const body = new FormData();
  body.append('action', NONCE_REFRESH_ACTION);
  try {
    const response = await fetch(runtime.ajaxUrl, {
      method: 'POST',
      signal,
      body,
      credentials: 'same-origin',
    });
    const parsed = await readAjax<{ nonce?: unknown; nonces?: unknown }>(response);
    if (!response.ok || parsed === null || !parsed.success) return false;
    if (typeof parsed.data.nonce === 'string' && parsed.data.nonce !== '') {
      runtime.nonce = parsed.data.nonce;
    }
    const next = parsed.data.nonces;
    if (typeof next === 'object' && next !== null) {
      const clean: Record<string, string> = {};
      for (const [key, value] of Object.entries(next)) {
        if (typeof value === 'string' && value !== '') clean[key] = value;
      }
      runtime.nonces = { ...runtime.nonces, ...clean };
    }
    return true;
  } catch {
    return false;
  }
}

export async function ajax<T>(action: string, payload: Record<string, unknown> = {}, signal?: AbortSignal, retried = false): Promise<T> {
  const body = new FormData();
  body.append('action', action);
  body.append('_doip_nonce', nonceFor(action));
  for (const [key, value] of Object.entries(payload)) {
    if (value === undefined || value === null) continue;
    if (value instanceof Blob) {
      body.append(key, value);
      continue;
    }
    if (Array.isArray(value)) {
      const allPrimitive = value.every(
        (item) => item === null || typeof item !== 'object' || item instanceof Blob,
      );
      if (allPrimitive) {
        for (const item of value) {
          if (item instanceof Blob) {
            body.append(`${key}[]`, item);
          } else if (item !== null && item !== undefined) {
            body.append(`${key}[]`, String(item));
          }
        }
      } else {
        body.append(key, JSON.stringify(value));
      }
      continue;
    }
    if (typeof value === 'object') {
      body.append(key, JSON.stringify(value));
      continue;
    }
    body.append(key, String(value));
  }

  const response = await fetch(runtime.ajaxUrl, {
    method: 'POST',
    signal,
    body,
    credentials: 'same-origin',
  });

  const parsed = await readAjax<T>(response);
  if (isNonceExpired(response, parsed) && !retried && !signal?.aborted && (await refreshNonces(signal))) {
    return ajax<T>(action, payload, signal, true);
  }
  if (!response.ok || parsed === null) {
    throw new Error(messageFrom(parsed, response.status));
  }
  if (!parsed.success) {
    throw new Error(parsed.data?.message ?? 'Request failed');
  }
  return parsed.data;
}

export async function rest<T>(path: string, init: RequestInit = {}): Promise<T> {
  const url = runtime.restUrl.replace(/\/$/, '') + '/' + path.replace(/^\//, '');
  const headers = new Headers(init.headers);
  headers.set('X-WP-Nonce', runtime.restNonce);
  if (!headers.has('Content-Type') && init.body && !(init.body instanceof FormData)) {
    headers.set('Content-Type', 'application/json');
  }
  const response = await fetch(url, { ...init, headers, credentials: 'same-origin' });
  if (!response.ok) {
    throw new Error(`REST HTTP ${response.status}`);
  }
  return (await response.json()) as T;
}

export interface SessionUser {
  id: number;
  name: string;
  avatar: string;
  profileUrl: string;
  adminUrl: string;
  canWrite: boolean;
}

export interface SessionPayload {
  loggedIn: boolean;
  user: SessionUser | null;
  nonce?: string;
  nonces?: Record<string, string>;
  restNonce?: string;
}

export function applyAuth(data: SessionPayload): void {
  runtime.isLoggedIn = data.loggedIn === true;
  if (typeof data.nonce === 'string' && data.nonce !== '') {
    runtime.nonce = data.nonce;
  }
  if (typeof data.nonces === 'object' && data.nonces !== null) {
    const clean: Record<string, string> = {};
    for (const [key, value] of Object.entries(data.nonces)) {
      if (typeof value === 'string' && value !== '') clean[key] = value;
    }
    runtime.nonces = { ...runtime.nonces, ...clean };
  }
  if (typeof data.restNonce === 'string' && data.restNonce !== '') {
    runtime.restNonce = data.restNonce;
  }
}

export function getRuntime(): DoipRuntime {
  return runtime;
}
