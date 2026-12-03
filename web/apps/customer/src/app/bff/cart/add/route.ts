import { NextResponse, type NextRequest } from 'next/server';
import { sessionApi } from '@/lib/api';
import { bff, bffLocale, problem, readJson } from '@/lib/bff';
import { setCartCount, setCartToken } from '@/lib/session';

/**
 * Add `qty` of an offer to the cart (the API sets absolute quantities, so this reads the
 * current line first). Creates a guest cart on first use.
 */
export async function POST(req: NextRequest) {
  return bff(req, async () => {
    const body = await readJson<{ offer: string; qty: number }>(req);
    const qty = Number(body.qty ?? 1);
    if (typeof body.offer !== 'string' || !Number.isInteger(qty) || qty < 1 || qty > 999) {
      return problem(422, 'VALIDATION_FAILED');
    }
    const locale = bffLocale(req);
    const session = await sessionApi(locale);
    let { api } = session;
    if (!session.token && !session.cartToken) {
      const created = await api.createCart();
      if (!created.cart_token) return problem(502, 'UPSTREAM_UNAVAILABLE');
      await setCartToken(created.cart_token);
      ({ api } = await sessionApi(locale, { cartToken: created.cart_token }));
    }
    const cart = await api.cart();
    const current = cart.groups.flatMap((g) => g.items).find((i) => i.offer_uuid === body.offer)?.qty ?? 0;
    const updated = await api.setCartItem(body.offer, Math.min(999, current + qty));
    await setCartCount(updated.item_count);
    return NextResponse.json({ data: updated });
  });
}
