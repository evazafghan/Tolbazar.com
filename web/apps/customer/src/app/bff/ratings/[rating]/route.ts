import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem, readJson } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';
import { ratingBody } from '../body';

/** Change one's own rating within the edit window. */
export async function PATCH(req: NextRequest, { params }: { params: Promise<{ rating: string }> }) {
  return bff(req, async () => {
    const { rating } = await params;
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const body = ratingBody(await readJson<Record<string, unknown>>(req));
    if (!body || !isUuid(rating)) return problem(422, 'VALIDATION_FAILED');
    return NextResponse.json({ data: await api.editRating(rating, body) });
  });
}
