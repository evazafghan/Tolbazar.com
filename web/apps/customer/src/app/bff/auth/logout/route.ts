import { NextResponse, type NextRequest } from 'next/server';
import { sessionApi } from '@/lib/api';
import { bff, bffLocale } from '@/lib/bff';
import { clearCartCount, clearSession } from '@/lib/session';

export async function POST(req: NextRequest) {
  return bff(req, async () => {
    const { api, token } = await sessionApi(bffLocale(req));
    if (token) await api.logout().catch(() => undefined); // revoke server-side; ignore if already gone
    await clearSession();
    await clearCartCount();
    return NextResponse.json({ data: { signed_out: true } });
  });
}
