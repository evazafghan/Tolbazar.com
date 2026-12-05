import { CANCEL_REASONS, type CancelReason } from '@tolbazar/api-client';
import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem, readJson } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';

type Ctx = { params: Promise<{ order: string; vendorOrder: string }> };

/** Cancel one store's part of an order before the store accepts it. */
export async function POST(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const { order, vendorOrder } = await params;
    const { reason_code } = await readJson<{ reason_code: CancelReason }>(req);
    if (!isUuid(order) || !isUuid(vendorOrder) || !CANCEL_REASONS.includes(reason_code as CancelReason)) return problem(422, 'VALIDATION_FAILED');
    return NextResponse.json({ data: await api.cancelVendorOrder(order, vendorOrder, reason_code as CancelReason) });
  });
}
