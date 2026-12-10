import { NextResponse, type NextRequest } from 'next/server';
import { sessionApi } from '@/lib/api';
import { bff, bffLocale, problem } from '@/lib/bff';
import { isUuid } from '@/lib/customer';

type Ctx = { params: Promise<{ auction: string }> };

/** Current state and bid history of an auction, for the detail page's polling (signed in or not). */
export async function GET(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { auction } = await params;
    if (!isUuid(auction)) return problem(404, 'NOT_FOUND');
    const { api } = await sessionApi(bffLocale(req));
    const [a, bids] = await Promise.all([api.auction(auction), api.auctionBids(auction)]);
    return NextResponse.json({ data: { auction: a, bids } });
  });
}
