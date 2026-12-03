import 'server-only';
import { createApi } from '@tolbazar/api-client';
import { localeTags, type Locale } from '@tolbazar/i18n';
import { headers } from 'next/headers';
import { API_URL, REVALIDATE_SECONDS } from './config';
import { readSession } from './session';

/** Cached, anonymous catalogue reads for ISR pages (no cookies, no per-user data). */
export function catalogApi(locale: Locale) {
  return createApi({ baseUrl: API_URL, locale: localeTags[locale], init: { next: { revalidate: REVALIDATE_SECONDS } } });
}

/**
 * Per-request API with the visitor's session and cart tokens (never cached). The client IP is
 * forwarded so per-IP rate limits apply to the visitor, not to this server; the API only
 * honours it from addresses in its TRUSTED_PROXIES.
 */
export async function sessionApi(locale: Locale, override: { token?: string | null; cartToken?: string | null } = {}) {
  const [session, h] = await Promise.all([readSession(), headers()]);
  const token = override.token !== undefined ? override.token : session.token;
  const cartToken = override.cartToken !== undefined ? override.cartToken : session.cartToken;
  const forwarded = h.get('x-forwarded-for');
  const fetchWithIp: typeof fetch = (input, init) =>
    fetch(input, {
      ...init,
      headers: { ...(init?.headers as Record<string, string>), ...(forwarded ? { 'X-Forwarded-For': forwarded } : {}) },
    });
  return {
    api: createApi({ baseUrl: API_URL, locale: localeTags[locale], token, cartToken, fetch: fetchWithIp, init: { cache: 'no-store' } }),
    token,
    cartToken,
  };
}
