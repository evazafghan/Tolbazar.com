import { ApiError } from '@tolbazar/api-client';
import { NextResponse, type NextRequest } from 'next/server';
import { UUID, vendorApi } from '@/lib/api';
import { readToken } from '@/lib/session';

/** Types a browser may show inline; anything else downloads. */
const INLINE = new Set(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);

/**
 * One of my business's verification documents, streamed from the API with my token (the browser never holds it).
 * The API checks membership (404 for another business) and documents.view (owner, manager).
 */
export async function GET(_: NextRequest, { params }: { params: Promise<{ business: string; doc: string }> }) {
  const { business, doc } = await params;
  const noStore = { 'Cache-Control': 'no-store' };
  if (!UUID.test(business) || !UUID.test(doc)) return NextResponse.json({ code: 'NOT_FOUND' }, { status: 404, headers: noStore });
  const token = await readToken();
  if (!token) return NextResponse.json({ code: 'UNAUTHENTICATED' }, { status: 401, headers: noStore });
  try {
    const file = await (await vendorApi('en', token)).documentFile(business, doc);
    const type = (file.type ?? 'application/octet-stream').split(';')[0]!.trim().toLowerCase();
    const headers: Record<string, string> = {
      ...noStore,
      'Content-Type': type,
      'Content-Disposition': INLINE.has(type) ? 'inline' : (file.disposition ?? 'attachment'),
      'X-Content-Type-Options': 'nosniff',
      // An uploaded file is untrusted: shown on its own, it loads nothing else.
      'Content-Security-Policy': "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'",
    };
    if (file.length) headers['Content-Length'] = file.length;
    return new NextResponse(file.body, { headers });
  } catch (e) {
    if (e instanceof ApiError) return NextResponse.json({ code: e.code }, { status: e.status, headers: noStore });
    throw e;
  }
}
