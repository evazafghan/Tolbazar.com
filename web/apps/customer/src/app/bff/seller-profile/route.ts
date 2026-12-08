import { NextResponse, type NextRequest } from 'next/server';
import { bff, problem, readJson } from '@/lib/bff';
import { customerApi } from '@/lib/customer';

/** Create or update the caller's seller profile. */
export async function PUT(req: NextRequest) {
  return bff(req, async () => {
    const { api, denied } = await customerApi(req);
    if (!api) return denied;
    const b = await readJson<{ display_name: string; province: string; bio: string | null }>(req);
    if (typeof b.display_name !== 'string' || typeof b.province !== 'string') return problem(422, 'VALIDATION_FAILED');
    const bio = typeof b.bio === 'string' && b.bio.trim() ? b.bio.trim() : null;
    return NextResponse.json({ data: await api.saveSellerProfile({ display_name: b.display_name, province: b.province, bio }) });
  });
}
