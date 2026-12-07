import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';

type Ctx = { params: Promise<{ order: string; vendorOrder: string }> };

/** Delivery tracking for one store's part of the customer's order (polled by the order page). */
export async function GET(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const { order, vendorOrder } = await params;
    if (!isUuid(order) || !isUuid(vendorOrder)) return problem(404, 'NOT_FOUND');
    return NextResponse.json({ data: await api.tracking(order, vendorOrder) });
  });
}
