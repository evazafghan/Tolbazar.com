import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';

type Ctx = { params: Promise<{ auction: string }> };
const TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_BYTES = 10 * 1024 * 1024;

/** Upload one photo to a draft (multipart `image`); the API checks the real content. */
export async function POST(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const { auction } = await params;
    if (!isUuid(auction)) return problem(404, 'NOT_FOUND');
    const form = await req.formData().catch(() => null);
    const file = form?.get('image');
    if (!(file instanceof Blob) || file.size === 0) return problem(422, 'VALIDATION_FAILED');
    if (!TYPES.includes(file.type)) return problem(422, 'IMAGE_TYPE_NOT_ALLOWED');
    if (file.size > MAX_BYTES) return problem(422, 'VALIDATION_FAILED');
    const name = file instanceof File && file.name ? file.name : 'photo';
    return NextResponse.json({ data: await api.addAuctionImage(auction, file, name) }, { status: 201 });
  });
}
