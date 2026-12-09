import { type NextRequest } from 'next/server';
import { sessionApi } from '@/lib/api';
import { bff, bffLocale, problem } from '@/lib/bff';
import { isUuid } from '@/lib/customer';

type Ctx = { params: Promise<{ product: string }> };

/** Store phone numbers of an enquiry-only product (signed in; never cached). */
export async function GET(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { product } = await params;
    if (!isUuid(product)) return problem(404, 'NOT_FOUND');
    const { api, token } = await sessionApi(bffLocale(req));
    if (!token) return problem(401, 'UNAUTHENTICATED');
    return Response.json({ data: await api.productContact(product) }, { headers: { 'Cache-Control': 'private, no-store' } });
  });
}
