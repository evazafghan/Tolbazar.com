import { NextResponse, type NextRequest } from 'next/server';
import { sessionApi } from '@/lib/api';
import { bff, bffLocale, problem, readJson } from '@/lib/bff';

export async function POST(req: NextRequest) {
  return bff(req, async () => {
    const { phone } = await readJson<{ phone: string }>(req);
    if (typeof phone !== 'string' || phone.length > 32) return problem(422, 'VALIDATION_FAILED');
    const { api } = await sessionApi(bffLocale(req));
    return NextResponse.json({ data: await api.requestOtp(phone) }, { status: 202 });
  });
}
