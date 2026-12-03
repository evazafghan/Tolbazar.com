import 'server-only';
import { ApiError } from '@tolbazar/api-client';
import { isLocale, type Locale } from '@tolbazar/i18n';
import { NextResponse, type NextRequest } from 'next/server';

/** Locale for BFF calls: `?locale=` from our own pages, defaulting to Pashto. */
export function bffLocale(req: NextRequest): Locale {
  const l = req.nextUrl.searchParams.get('locale');
  return isLocale(l) ? l : 'ps';
}

/**
 * CSRF defence for mutating BFF routes (SameSite=Lax cookies + this origin check):
 * the request must come from a page on this site.
 */
export function sameOrigin(req: NextRequest): boolean {
  const origin = req.headers.get('origin');
  const host = req.headers.get('x-forwarded-host') ?? req.headers.get('host');
  if (!origin || !host) return false;
  try {
    return new URL(origin).host === host;
  } catch {
    return false;
  }
}

export function problem(status: number, code: string, title = code) {
  return NextResponse.json({ type: 'about:blank', title, status, code }, { status, headers: { 'Cache-Control': 'no-store' } });
}

/** Runs a BFF handler: origin check for writes, API problems passed through unchanged. */
export async function bff(req: NextRequest, handler: () => Promise<Response>): Promise<Response> {
  if (req.method !== 'GET' && !sameOrigin(req)) return problem(403, 'ORIGIN_MISMATCH');
  try {
    const res = await handler();
    res.headers.set('Cache-Control', 'no-store');
    return res;
  } catch (e) {
    if (e instanceof ApiError) {
      return NextResponse.json(e.problem, { status: e.status, headers: { 'Cache-Control': 'no-store' } });
    }
    console.error('BFF error', e);
    return problem(502, 'UPSTREAM_UNAVAILABLE');
  }
}

export async function readJson<T>(req: NextRequest): Promise<Partial<T>> {
  try {
    return (await req.json()) as Partial<T>;
  } catch {
    return {};
  }
}
