import { NextResponse, type NextRequest } from 'next/server';
import { sessionApi } from '@/lib/api';
import { setCartCount } from '@/lib/session';
import { bff, bffLocale, problem } from '@/lib/bff';

/** Empty the cart. */
export async function DELETE(req: NextRequest) {
  return bff(req, async () => {
    const { api, token, cartToken } = await sessionApi(bffLocale(req));
    if (!token && !cartToken) return problem(404, 'CART_NOT_FOUND');
    const cart = await api.clearCart();
    await setCartCount(cart.item_count);
    return NextResponse.json({ data: cart });
  });
}
