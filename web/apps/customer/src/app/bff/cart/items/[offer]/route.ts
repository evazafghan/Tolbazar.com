import { NextResponse, type NextRequest } from 'next/server';
import { sessionApi } from '@/lib/api';
import { setCartCount } from '@/lib/session';
import { bff, bffLocale, problem, readJson } from '@/lib/bff';

type Ctx = { params: Promise<{ offer: string }> };

/** Set the quantity of a line (0 removes it). */
export async function PUT(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { offer } = await params;
    const { qty } = await readJson<{ qty: number }>(req);
    if (!Number.isInteger(qty) || (qty as number) < 0 || (qty as number) > 999) return problem(422, 'VALIDATION_FAILED');
    const { api, token, cartToken } = await sessionApi(bffLocale(req));
    if (!token && !cartToken) return problem(404, 'CART_NOT_FOUND');
    const cart = await api.setCartItem(offer, qty as number);
    await setCartCount(cart.item_count);
    return NextResponse.json({ data: cart });
  });
}

export async function DELETE(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { offer } = await params;
    const { api, token, cartToken } = await sessionApi(bffLocale(req));
    if (!token && !cartToken) return problem(404, 'CART_NOT_FOUND');
    const cart = await api.removeCartItem(offer);
    await setCartCount(cart.item_count);
    return NextResponse.json({ data: cart });
  });
}
