/**
 * Cookie layout shared by the proxy (edge) and server code. The vendor token lives only in an
 * HttpOnly, SameSite=Strict cookie on this site; browser JavaScript never sees it (ADR-11).
 * Value: `<token expiry unix seconds>.<token>`, so the idle refresh never outlives the token.
 */
export const isProd = process.env.NODE_ENV === 'production';
export const SESSION_COOKIE = isProd ? '__Host-tb_vendor' : 'tb_vendor';
export const CHALLENGE_COOKIE = isProd ? '__Host-tb_vendor_2fa' : 'tb_vendor_2fa';
export const cookieBase = { httpOnly: true, secure: isProd, sameSite: 'strict' as const, path: '/' };

export function encodeSession(token: string, expiresAt: string | number): string {
  const exp = typeof expiresAt === 'number' ? expiresAt : Math.floor(Date.parse(expiresAt) / 1000);
  return `${exp}.${token}`;
}

export function decodeSession(value: string | undefined | null, now = Date.now()): { token: string; exp: number } | null {
  if (!value) return null;
  const dot = value.indexOf('.');
  if (dot < 1) return null;
  const exp = Number(value.slice(0, dot));
  const token = value.slice(dot + 1);
  if (!Number.isSafeInteger(exp) || !token || exp * 1000 <= now) return null;
  return { token, exp };
}

/** Seconds the cookie may live: the idle window, never past the token's own expiry. */
export function idleMaxAge(exp: number, idleMinutes: number, now = Date.now()): number {
  return Math.max(0, Math.min(idleMinutes * 60, exp - Math.floor(now / 1000)));
}
