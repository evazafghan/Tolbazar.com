import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem, readJson } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';

type Ctx = { params: Promise<{ auction: string }> };
const KEY = /^[A-Za-z0-9_-]{16,64}$/;

/** Place a bid. The page keeps the same `key` when it retries the same bid (Idempotency-Key). */
export async function POST(req: NextRequest, { params }: Ctx) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const { auction } = await params;
    const { amount, key } = await readJson<{ amount: number; key: string }>(req);
    if (!isUuid(auction) || !Number.isSafeInteger(amount) || (amount as number) < 1 || typeof key !== 'string' || !KEY.test(key)) {
      return problem(422, 'VALIDATION_FAILED');
    }
    return NextResponse.json({ data: await api.placeBid(auction, amount as number, key) }, { status: 201 });
  });
}
