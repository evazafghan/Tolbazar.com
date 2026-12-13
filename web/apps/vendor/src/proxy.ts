import { isLocale, negotiate } from '@tolbazar/i18n/core';
import { NextResponse, type NextRequest } from 'next/server';
import { SESSION_COOKIE, cookieBase, decodeSession, idleMaxAge } from './lib/session-cookie';

const IDLE_MINUTES = Number(process.env.VENDOR_IDLE_MINUTES ?? 720);

/**
 * 1. Every page lives under /ps, /fa or /en (remembered choice, else Accept-Language, else Pashto).
 * 2. Without a live session cookie, pages other than sign-in go to sign-in.
 * 3. Each request with a session slides its idle expiry (never past the token's own expiry).
 * Pages are never cached: vendor data is per person.
 */
export function proxy(req: NextRequest) {
  const { pathname } = req.nextUrl;
  const first = pathname.split('/')[1];
  if (!isLocale(first)) {
    const remembered = req.cookies.get('tb_locale')?.value;
    const locale = isLocale(remembered) ? remembered : negotiate(req.headers.get('accept-language'));
    const url = req.nextUrl.clone();
    url.pathname = `/${locale}${pathname === '/' ? '' : pathname}`;
    return NextResponse.redirect(url, 307);
  }

  const raw = req.cookies.get(SESSION_COOKIE)?.value;
  const session = decodeSession(raw);
  const isSignIn = pathname === `/${first}/signin`;
  if (!session && !isSignIn) {
    const url = req.nextUrl.clone();
    url.pathname = `/${first}/signin`;
    url.search = raw ? '?expired=1' : '';
    return NextResponse.redirect(url, 307);
  }

  const res = NextResponse.next();
  res.headers.set('Cache-Control', 'no-store');
  if (session && raw) res.cookies.set(SESSION_COOKIE, raw, { ...cookieBase, maxAge: idleMaxAge(session.exp, IDLE_MINUTES) });
  return res;
}

export const config = {
  matcher: ['/((?!_next/|files/|fonts/|favicon.ico|icon|robots.txt).*)'],
};
