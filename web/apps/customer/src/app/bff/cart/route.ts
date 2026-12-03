import { NextResponse, type NextRequest } from 'next/server';
import { sessionApi } from '@/lib/api';
import { bff, bffLocale } from '@/lib/bff';
import { clearCartToken, setCartCount } from '@/lib/session';
import type { Cart } from '@tolbazar/api-client';

const EMPTY = (formatted: string): Cart => ({
  uuid: null,
  groups: [],
  item_count: 0,
  subtotal: { amount: 0, currency: 'AFN', formatted },
  has_issues: false,
});

/** The visitor's cart. Visitors without a cart get an empty one (nothing is created). */
export async function GET(req: NextRequest) {
  return bff(req, async () => {
    const locale = bffLocale(req);
    const { api, token, cartToken } = await sessionApi(locale);
    if (!token && !cartToken) {
      return NextResponse.json({ data: EMPTY(req.nextUrl.searchParams.get('zero') ?? '0') });
    }
    try {
      const cart = await api.cart();
      await setCartCount(cart.item_count);
      return NextResponse.json({ data: cart });
    } catch (e) {
      // A pruned or merged guest cart: forget the stale token.
      if (!token && (e as { code?: string }).code === 'CART_NOT_FOUND') {
        await clearCartToken();
        await setCartCount(0);
        return NextResponse.json({ data: EMPTY(req.nextUrl.searchParams.get('zero') ?? '0') });
      }
      throw e;
    }
  });
}
