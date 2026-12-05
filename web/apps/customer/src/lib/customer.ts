import 'server-only';
import type { NextRequest } from 'next/server';
import { sessionApi } from './api';
import { bffLocale, problem } from './bff';

/**
 * For BFF routes that need a signed-in customer: the per-request API, or a 401 problem
 * (the page then sends the visitor to sign in).
 */
export async function customerApi(req: NextRequest) {
  const { api, token } = await sessionApi(bffLocale(req));
  return token ? { api, denied: null } : { api: null, denied: problem(401, 'UNAUTHENTICATED') };
}

const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
export const isUuid = (v: unknown): v is string => typeof v === 'string' && UUID.test(v);
