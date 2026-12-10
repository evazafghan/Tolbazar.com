import 'server-only';
import { ApiError, createAdminApi } from '@tolbazar/api-client';
import { localeTags, type Locale } from '@tolbazar/i18n';
import { headers } from 'next/headers';
import { redirect } from 'next/navigation';
import { cache } from 'react';
import { API_URL } from './config';
import { href } from './locale';
import { readToken } from './session';

/** Per-request admin API with the staff token (never cached). The client IP is forwarded for rate limits and audit. */
export async function adminApi(locale: Locale, token?: string | null) {
  const [stored, h] = await Promise.all([token === undefined ? readToken() : Promise.resolve(token), headers()]);
  const forwarded = h.get('x-forwarded-for');
  const fetchWithIp: typeof fetch = (input, init) =>
    fetch(input, {
      ...init,
      headers: { ...(init?.headers as Record<string, string>), ...(forwarded ? { 'X-Forwarded-For': forwarded } : {}) },
    });
  return createAdminApi({ baseUrl: API_URL, locale: localeTags[locale], token: stored, fetch: fetchWithIp, init: { cache: 'no-store' } });
}

/** Signed-in staff member for this request (deduplicated across layout and page). Not signed in → sign-in page. */
export const currentStaff = cache(async (locale: Locale) => {
  const token = await readToken();
  if (!token) redirect(href.signIn(locale));
  try {
    return await (await adminApi(locale, token)).me();
  } catch (e) {
    if (e instanceof ApiError && (e.status === 401 || e.status === 403)) redirect(href.signIn(locale, true));
    throw e;
  }
});

/** Runs a page read; a lapsed token sends the user to sign in instead of an error page. */
export async function load<T>(locale: Locale, fn: (api: Awaited<ReturnType<typeof adminApi>>) => Promise<T>): Promise<T> {
  try {
    return await fn(await adminApi(locale));
  } catch (e) {
    if (e instanceof ApiError && e.status === 401) redirect(href.signIn(locale, true));
    throw e;
  }
}

export function can(permissions: readonly string[], permission: string | undefined): boolean {
  return !permission || permissions.includes(permission);
}
