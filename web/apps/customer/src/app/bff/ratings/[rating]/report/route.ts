import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem, readJson } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';

const REASONS = ['spam', 'abusive', 'personal_info', 'fake', 'other'] as const;

/** Report a rating as abusive, spam, etc. Once per user. */
export async function POST(req: NextRequest, { params }: { params: Promise<{ rating: string }> }) {
  return bff(req, async () => {
    const { rating } = await params;
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const { reason } = await readJson<{ reason: string }>(req);
    const r = REASONS.find((x) => x === reason);
    if (!r || !isUuid(rating)) return problem(422, 'VALIDATION_FAILED');
    return NextResponse.json({ data: await api.reportRating(rating, r) }, { status: 201 });
  });
}
