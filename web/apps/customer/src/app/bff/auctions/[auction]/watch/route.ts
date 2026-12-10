import { type NextRequest } from 'next/server';
import { bff, problem } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';

type Ctx = { params: Promise<{ auction: string }> };

async function toggle(req: NextRequest, { params }: Ctx, on: boolean) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const { auction } = await params;
    if (!isUuid(auction)) return problem(404, 'NOT_FOUND');
    await (on ? api.watchAuction(auction) : api.unwatchAuction(auction));
    return new Response(null, { status: 204 });
  });
}

export const PUT = (req: NextRequest, ctx: Ctx) => toggle(req, ctx, true);
export const DELETE = (req: NextRequest, ctx: Ctx) => toggle(req, ctx, false);
