import type { AuctionInput } from '@tolbazar/api-client';
import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem, readJson } from '@/lib/bff';
import { customerApi } from '@/lib/customer';

const TEXT = (v: unknown) => !!v && typeof v === 'object' && Object.entries(v).every(([k, s]) => ['ps', 'fa', 'en'].includes(k) && typeof s === 'string');

/** Create a draft auction (the API validates every field; this only checks shapes). */
export async function POST(req: NextRequest) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const b = await readJson<AuctionInput>(req);
    const ints = [b.starting_price, b.min_increment, b.duration_hours].every((n) => Number.isSafeInteger(n));
    if (!TEXT(b.title) || !TEXT(b.description) || !ints || typeof b.category_uuid !== 'string' || typeof b.province !== 'string') {
      return problem(422, 'VALIDATION_FAILED');
    }
    return NextResponse.json({ data: await api.createAuction(b as AuctionInput) }, { status: 201 });
  });
}
