import 'server-only';
import { cookies } from 'next/headers';
import { IS_PROD } from './config';

/**
 * BFF session (SYSTEM_ARCHITECTURE.md §5, ADR-11): the Sanctum token and the guest cart token
 * live in HttpOnly cookies on this site only. Browser JavaScript never sees either.
 */
export const SESSION_COOKIE = IS_PROD ? '__Host-tb_session' : 'tb_session';
export const CART_COOKIE = IS_PROD ? '__Host-tb_cart' : 'tb_cart';

const base = { httpOnly: true, secure: IS_PROD, sameSite: 'lax' as const, path: '/' };

export async function readSession(): Promise<{ token: string | null; cartToken: string | null }> {
  const jar = await cookies();
  return { token: jar.get(SESSION_COOKIE)?.value ?? null, cartToken: jar.get(CART_COOKIE)?.value ?? null };
}

export async function setSessionToken(token: string, expiresAt: string) {
  (await cookies()).set(SESSION_COOKIE, token, { ...base, expires: new Date(expiresAt) });
}
export async function setCartToken(token: string) {
  // Guest carts are pruned after 30 idle days on the server.
  (await cookies()).set(CART_COOKIE, token, { ...base, maxAge: 60 * 60 * 24 * 30 });
}
/*
 * Cookies are cleared by expiring them with the same attributes: browsers ignore a
 * __Host- cookie update without Secure, which a plain delete() does not send.
 */
export async function clearSession() {
  (await cookies()).set(SESSION_COOKIE, '', { ...base, maxAge: 0 });
}
export async function clearCartToken() {
  (await cookies()).set(CART_COOKIE, '', { ...base, maxAge: 0 });
}

/**
 * Item count for the header badge. Not a secret and not HttpOnly, so static pages can show it
 * without an API call. The cart itself always comes from the API.
 */
export const CART_COUNT_COOKIE = 'tb_cart_count';
export async function setCartCount(count: number) {
  (await cookies()).set(CART_COUNT_COOKIE, String(Math.max(0, Math.trunc(count))), {
    secure: IS_PROD,
    sameSite: 'lax',
    path: '/',
    maxAge: 60 * 60 * 24 * 30,
  });
}
export async function clearCartCount() {
  (await cookies()).set(CART_COUNT_COOKIE, '', { secure: IS_PROD, sameSite: 'lax', path: '/', maxAge: 0 });
}
