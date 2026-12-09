import { ApiError } from '@tolbazar/api-client';
import { isLocale } from '@tolbazar/i18n';
import { NextResponse, type NextRequest } from 'next/server';
import { adminApi } from '@/lib/api';
import { isYmd } from '@/lib/format';
import { readToken } from '@/lib/session';

/** Sales report as CSV, streamed from the API with the staff token (a download needs a plain GET link). */
export async function GET(req: NextRequest) {
  const sp = req.nextUrl.searchParams;
  const locale = isLocale(sp.get('locale')) ? (sp.get('locale') as 'ps' | 'fa' | 'en') : 'ps';
  const token = await readToken();
  if (!token) return NextResponse.json({ code: 'UNAUTHENTICATED' }, { status: 401 });
  const from = sp.get('from') ?? undefined;
  const to = sp.get('to') ?? undefined;
  if ((from && !isYmd(from)) || (to && !isYmd(to))) return NextResponse.json({ code: 'VALIDATION_FAILED' }, { status: 422 });
  try {
    const csv = await (await adminApi(locale, token)).salesReportCsv({ from, to });
    return new NextResponse(csv.body, {
      headers: {
        'Content-Type': csv.type ?? 'text/csv; charset=utf-8',
        'Content-Disposition': csv.disposition ?? `attachment; filename="tolbazar-sales-${from ?? ''}-${to ?? ''}.csv"`,
        'Cache-Control': 'no-store',
      },
    });
  } catch (e) {
    if (e instanceof ApiError) return NextResponse.json(e.problem, { status: e.status, headers: { 'Cache-Control': 'no-store' } });
    throw e;
  }
}
