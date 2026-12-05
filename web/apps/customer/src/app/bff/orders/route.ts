import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem, readJson } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';
import { setCartCount } from '@/lib/session';

const KEY = /^[A-Za-z0-9_-]{16,64}$/;

/**
 * Place the order from a quote. The browser sends a stable `Idempotency-Key` per quote, so a
 * retried or double-clicked submit replays the first result instead of ordering twice.
 */
export async function POST(req: NextRequest) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const key = req.headers.get('idempotency-key') ?? '';
    if (!KEY.test(key)) return problem(400, 'IDEMPOTENCY_KEY_REQUIRED');
    const body = await readJson<{ quote_id: string; note: string | null }>(req);
    if (!isUuid(body.quote_id) || (body.note != null && (typeof body.note !== 'string' || body.note.length > 500))) {
      return problem(422, 'VALIDATION_FAILED');
    }
    const order = await api.placeOrder({ quote_id: body.quote_id, payment_method: 'cod', note: body.note?.trim() || null }, key);
    // The ordered lines left the cart; refresh the header badge.
    await setCartCount((await api.cart().catch(() => null))?.item_count ?? 0);
    return NextResponse.json({ data: order }, { status: 201 });
  });
}
