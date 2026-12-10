import { type NextRequest } from 'next/server';
import { bff, problem } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';

type Ctx = { params: Promise<{ auction: string; image: string }> };

export async function DELETE(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const { auction, image } = await params;
    if (!isUuid(auction) || !isUuid(image)) return problem(404, 'NOT_FOUND');
    await api.removeAuctionImage(auction, image);
    return new Response(null, { status: 204 });
  });
}
