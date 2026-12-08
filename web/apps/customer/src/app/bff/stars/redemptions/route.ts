import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem, readJson } from '@/lib/bff';
import { customerApi, isUuid } from '@/lib/customer';

const KEY = /^[A-Za-z0-9_-]{16,64}$/;

/** Swap Stars for a reward's coupon. The page keeps the same `key` when it retries (Idempotency-Key). */
export async function POST(req: NextRequest) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const { reward, key } = await readJson<{ reward: string; key: string }>(req);
    if (!isUuid(reward) || typeof key !== 'string' || !KEY.test(key)) return problem(422, 'VALIDATION_FAILED');
    return NextResponse.json({ data: await api.redeemReward(reward, key) }, { status: 201 });
  });
}
