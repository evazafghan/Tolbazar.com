import type { DisputeReason } from '@tolbazar/api-client';
import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem, readJson } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';

type Ctx = { params: Promise<{ transaction: string; action: string }> };
const REASONS: readonly DisputeReason[] = ['not_received', 'not_as_described', 'damaged', 'other'];

/** Buyer and seller steps after a won auction (cash at handover). The API checks who may do what. */
export async function POST(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const { transaction: tx, action } = await params;
    if (!isUuid(tx)) return problem(404, 'NOT_FOUND');
    const b = await readJson<{ method: string; reason: DisputeReason; description: string }>(req);
    switch (action) {
      case 'handed-over':
        if (b.method !== 'pickup' && b.method !== 'seller_delivery') return problem(422, 'VALIDATION_FAILED');
        return NextResponse.json({ data: await api.markHandedOver(tx, b.method) });
      case 'confirm-received':
        return NextResponse.json({ data: await api.confirmReceived(tx) });
      case 'no-show':
        return NextResponse.json({ data: await api.reportNoShow(tx) });
      case 'dispute':
        if (!REASONS.includes(b.reason as DisputeReason) || typeof b.description !== 'string') return problem(422, 'VALIDATION_FAILED');
        return NextResponse.json({ data: await api.openDispute(tx, b.reason as DisputeReason, b.description) });
      default:
        return problem(404, 'NOT_FOUND');
    }
  });
}
