import { NextResponse, type NextRequest } from 'next/server';
import type { FulfillmentMethod } from '@tolbazar/api-client';
import { bff, problem, readJson } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';

const METHODS: readonly FulfillmentMethod[] = ['vendor_delivery', 'platform_delivery', 'pickup'];

/** Price the customer's cart for checkout (address, per-store methods and a Stars coupon are optional). */
export async function POST(req: NextRequest) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const body = await readJson<{ address_id: string | null; fulfillment: Array<{ store: string; method: FulfillmentMethod }>; coupon: string | null }>(req);
    const fulfillment = Array.isArray(body.fulfillment) ? body.fulfillment : [];
    if ((body.address_id != null && !isUuid(body.address_id)) || (body.coupon != null && !isUuid(body.coupon)) || fulfillment.some((f) => !isUuid(f?.store) || !METHODS.includes(f?.method))) {
      return problem(422, 'VALIDATION_FAILED');
    }
    return NextResponse.json({ data: await api.quote({ address_id: body.address_id ?? null, fulfillment, coupon: body.coupon ?? null }) });
  });
}
