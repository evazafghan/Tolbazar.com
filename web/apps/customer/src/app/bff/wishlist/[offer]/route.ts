import { type NextRequest } from 'next/server';
import { sessionApi } from '@/lib/api';
import { bff, bffLocale, problem } from '@/lib/bff';

type Ctx = { params: Promise<{ offer: string }> };

export async function PUT(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { api, token } = await sessionApi(bffLocale(req));
    if (!token) return problem(401, 'UNAUTHENTICATED');
    await api.saveToWishlist((await params).offer);
    return new Response(null, { status: 204 });
  });
}

export async function DELETE(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { api, token } = await sessionApi(bffLocale(req));
    if (!token) return problem(401, 'UNAUTHENTICATED');
    await api.removeFromWishlist((await params).offer);
    return new Response(null, { status: 204 });
  });
}
