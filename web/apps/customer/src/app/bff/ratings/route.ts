import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem, readJson } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';
import { ratingBody } from './body';

/** Rate the store of a completed store order, or whoever delivered it (RATING_SYSTEM.md §A8). */
export async function POST(req: NextRequest) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const b = await readJson<Record<string, unknown>>(req);
    const body = ratingBody(b);
    if (!body || !isUuid(b.vendor_order) || (b.subject !== 'store' && b.subject !== 'driver')) return problem(422, 'VALIDATION_FAILED');
    return NextResponse.json({ data: await api.rate({ vendor_order: b.vendor_order, subject: b.subject, ...body, overall: body.overall! }) }, { status: 201 });
  });
}
