import { isLocale, negotiate } from '@tolbazar/i18n/core';
import { NextResponse, type NextRequest } from 'next/server';

/**
 * Every page lives under /ps, /fa or /en. Paths without a locale are redirected to the
 * visitor's remembered choice (tb_locale cookie, set by the language switcher), else to the
 * best Accept-Language match, else Pashto.
 */
export function proxy(req: NextRequest) {
  const { pathname } = req.nextUrl;
  const first = pathname.split('/')[1];
  if (isLocale(first)) return NextResponse.next();

  const remembered = req.cookies.get('tb_locale')?.value;
  const locale = isLocale(remembered) ? remembered : negotiate(req.headers.get('accept-language'));
  const url = req.nextUrl.clone();
  url.pathname = `/${locale}${pathname === '/' ? '' : pathname}`;
  return NextResponse.redirect(url, 307);
}

export const config = {
  // Skip Next internals, the BFF, static files and metadata routes.
  matcher: ['/((?!_next/|bff/|fonts/|storage/|favicon.ico|icon|robots.txt|sitemap.xml|manifest.webmanifest).*)'],
};
