import 'server-only';
import { ApiError, createVendorApi, type BusinessRole } from '@tolbazar/api-client';
import { localeTags, type Locale } from '@tolbazar/i18n';
import { headers } from 'next/headers';
import { notFound, redirect } from 'next/navigation';
import { cache } from 'react';
import { API_URL } from './config';
import { href } from './locale';
import { readToken } from './session';

export const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

/** Per-request vendor API with the session token (never cached). The client IP is forwarded for rate limits and audit. */
export async function vendorApi(locale: Locale, token?: string | null) {
  const [stored, h] = await Promise.all([token === undefined ? readToken() : Promise.resolve(token), headers()]);
  const forwarded = h.get('x-forwarded-for');
  const fetchWithIp: typeof fetch = (input, init) =>
    fetch(input, {
      ...init,
      headers: { ...(init?.headers as Record<string, string>), ...(forwarded ? { 'X-Forwarded-For': forwarded } : {}) },
    });
  return createVendorApi({ baseUrl: API_URL, locale: localeTags[locale], token: stored, fetch: fetchWithIp, init: { cache: 'no-store' } });
}

/** A lapsed or revoked token sends the person to sign in instead of an error page. */
function signInOn401(locale: Locale, e: unknown): never {
  if (e instanceof ApiError && e.status === 401) redirect(href.signIn(locale, true));
  throw e;
}

/** The signed-in person for this request (deduplicated across layout and page). */
export const currentUser = cache(async (locale: Locale) => {
  const token = await readToken();
  if (!token) redirect(href.signIn(locale));
  try {
    return await (await vendorApi(locale, token)).me();
  } catch (e) {
    return signInOn401(locale, e);
  }
});

/**
 * One of my businesses, with my role. Not a member (or not a UUID) → 404, the same answer the API gives for another
 * business's data (CLAUDE.md rule 8).
 */
export const currentBusiness = cache(async (locale: Locale, uuid: string) => {
  if (!UUID.test(uuid)) notFound();
  try {
    const b = await (await vendorApi(locale)).business(uuid);
    return { ...b, my_role: b.my_role as BusinessRole };
  } catch (e) {
    if (e instanceof ApiError && e.status === 404) notFound();
    return signInOn401(locale, e);
  }
});

/** Runs a page read; a lapsed token sends the person to sign in instead of an error page. */
export async function load<T>(locale: Locale, fn: (api: Awaited<ReturnType<typeof vendorApi>>) => Promise<T>): Promise<T> {
  try {
    return await fn(await vendorApi(locale));
  } catch (e) {
    return signInOn401(locale, e);
  }
}
