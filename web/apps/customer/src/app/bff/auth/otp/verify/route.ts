import { NextResponse, type NextRequest } from 'next/server';
import { sessionApi } from '@/lib/api';
import { bff, bffLocale, problem, readJson } from '@/lib/bff';
import { clearCartToken, setCartCount, setSessionToken } from '@/lib/session';

/**
 * Exchange the SMS code for a web_customer token kept in an HttpOnly cookie, then merge the
 * guest cart into the account cart. The token is never returned to the browser.
 */
export async function POST(req: NextRequest) {
  return bff(req, async () => {
    const { phone, code } = await readJson<{ phone: string; code: string }>(req);
    if (typeof phone !== 'string' || typeof code !== 'string') return problem(422, 'VALIDATION_FAILED');
    const locale = bffLocale(req);
    const { api, cartToken } = await sessionApi(locale);
    const session = await api.verifyOtp(phone, code, { app: 'web_customer', platform: 'web', name: 'Web browser' });
    await setSessionToken(session.token, session.expires_at);

    let mergedLines = 0;
    if (cartToken) {
      const { api: authed } = await sessionApi(locale, { token: session.token, cartToken: null });
      try {
        mergedLines = (await authed.mergeCart(cartToken)).merged_lines;
      } catch {
        // A missing or expired guest cart is not a sign-in failure.
      }
      await clearCartToken();
    }
    // The account cart may already hold items from another device.
    const { api: account } = await sessionApi(locale, { token: session.token, cartToken: null });
    await setCartCount((await account.cart()).item_count);
    return NextResponse.json({ data: { is_new_user: session.is_new_user, merged_lines: mergedLines } });
  });
}
