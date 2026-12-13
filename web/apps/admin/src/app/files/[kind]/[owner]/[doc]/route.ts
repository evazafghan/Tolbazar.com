import { ApiError } from '@tolbazar/api-client';
import { NextResponse, type NextRequest } from 'next/server';
import { adminApi } from '@/lib/api';
import { readToken } from '@/lib/session';

const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
/** Types a browser may show inline; anything else downloads. */
const INLINE = new Set(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);

/**
 * A business or driver document, streamed from the API with the staff token (the browser never holds the token).
 * The API checks businesses.review / drivers.review and that the document belongs to that owner.
 */
export async function GET(_: NextRequest, { params }: { params: Promise<{ kind: string; owner: string; doc: string }> }) {
  const { kind, owner, doc } = await params;
  const noStore = { 'Cache-Control': 'no-store' };
  if ((kind !== 'business' && kind !== 'driver') || !UUID.test(owner) || !UUID.test(doc)) {
    return NextResponse.json({ code: 'NOT_FOUND' }, { status: 404, headers: noStore });
  }
  const token = await readToken();
  if (!token) return NextResponse.json({ code: 'UNAUTHENTICATED' }, { status: 401, headers: noStore });
  try {
    const api = await adminApi('en', token);
    const file = kind === 'business' ? await api.businessDocument(owner, doc) : await api.driverDocument(owner, doc);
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
