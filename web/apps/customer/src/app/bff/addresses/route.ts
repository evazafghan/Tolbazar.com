import { NextResponse, type NextRequest } from 'next/server';
import type { NewAddress } from '@tolbazar/api-client';
import { bff, readJson } from '@/lib/bff';
import { customerApi } from '@/lib/customer';

/** The customer's saved addresses. */
export async function GET(req: NextRequest) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    return NextResponse.json({ data: await api.addresses() });
  });
}

/** Save a new address (validated by the API). */
export async function POST(req: NextRequest) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const body = await readJson<NewAddress>(req);
    return NextResponse.json({ data: await api.createAddress(body as NewAddress) }, { status: 201 });
  });
}
