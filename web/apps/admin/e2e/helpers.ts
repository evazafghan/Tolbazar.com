import { createHmac } from 'node:crypto';
import { expect, type Page } from '@playwright/test';

/** DEMO staff (backend/database/seeders/DemoStaffSeeder.php): public, dev/test-only credentials. */
export const STAFF_PASSWORD = 'demo-staff-password';
const TOTP_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
export const staff = (handle: 'super' | 'ops' | 'finance' | 'support' | 'moderator') => `${handle}@staff.demo.tolbazar.test`;

function base32(s: string): Buffer {
  const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  let bits = '';
  for (const c of s.replace(/=+$/, '')) bits += alphabet.indexOf(c).toString(2).padStart(5, '0');
  const bytes = [];
  for (let i = 0; i + 8 <= bits.length; i += 8) bytes.push(parseInt(bits.slice(i, i + 8), 2));
  return Buffer.from(bytes);
}

/** RFC 6238 code (SHA-1, 30 s, 6 digits). `step` +1 uses the next window, which the API accepts once. */
export function totp(step = 0, now = Date.now()): string {
  const counter = Math.floor(now / 1000 / 30) + step;
  const msg = Buffer.alloc(8);
  msg.writeBigUInt64BE(BigInt(counter));
  const h = createHmac('sha1', base32(TOTP_SECRET)).update(msg).digest();
  const o = h[h.length - 1]! & 0xf;
  const n = ((h[o]! & 0x7f) << 24) | (h[o + 1]! << 16) | (h[o + 2]! << 8) | h[o + 3]!;
  return String(n % 1_000_000).padStart(6, '0');
}

/**
 * Signs in through the real two-step form. The API refuses a TOTP step it has already seen for that account, so each
 * sign-in of the same account uses a later window (`step`).
 */
export async function signIn(page: Page, handle: Parameters<typeof staff>[0], locale = 'en', step = 0) {
  await page.goto(`/${locale}/signin`);
  const pw = page.getByTestId('signin-password');
  await pw.locator('input[name=login]').fill(staff(handle));
  await pw.locator('input[name=password]').fill(STAFF_PASSWORD);
  await pw.locator('button[type=submit]').click();
  const code = page.getByTestId('signin-code');
  await expect(code).toBeVisible();
  await code.locator('input[name=code]').fill(totp(step));
  await code.locator('button[type=submit]').click();
  await expect(page).toHaveURL(new RegExp(`/${locale}$`));
}

/** No sideways page scroll (RTL layouts included). */
export async function expectNoHorizontalOverflow(page: Page) {
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  expect(overflow).toBeLessThanOrEqual(1);
}
