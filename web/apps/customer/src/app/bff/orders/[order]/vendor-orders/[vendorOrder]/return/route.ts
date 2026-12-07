import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem, readJson } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';

type Ctx = { params: Promise<{ order: string; vendorOrder: string }> };

/** Ask to return a received order (within the return window). */
export async function POST(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const { order, vendorOrder } = await params;
    const { reason } = await readJson<{ reason: string }>(req);
    if (!isUuid(order) || !isUuid(vendorOrder) || typeof reason !== 'string' || reason.trim().length < 5 || reason.length > 500) {
      return problem(422, 'VALIDATION_FAILED');
    }
    return NextResponse.json({ data: await api.requestReturn(order, vendorOrder, reason.trim()) });
  });
}
