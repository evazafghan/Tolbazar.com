import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';

type Ctx = { params: Promise<{ auction: string; action: string }> };

/** Seller actions on their own auction: send a draft for review, or cancel (only without bids). */
export async function POST(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const { auction, action } = await params;
    if (!isUuid(auction)) return problem(404, 'NOT_FOUND');
    if (action === 'submit') return NextResponse.json({ data: await api.submitAuction(auction) });
    if (action === 'cancel') return NextResponse.json({ data: await api.cancelAuction(auction) });
    return problem(404, 'NOT_FOUND');
  });
}
