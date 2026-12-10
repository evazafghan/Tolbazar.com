import { readdirSync, readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { expect, type Page } from '@playwright/test';

export const API = process.env.E2E_API_URL ?? 'http://127.0.0.1:8001/api/v1';

/** A product with a discount and stock (from the seeded demo catalogue). */
export async function demoProduct(locale = 'en'): Promise<{ uuid: string; name: string; offer: string; store: string }> {
  const res = await fetch(`${API}/products?sort=price_asc&in_stock=1&per_page=60`, { headers: { 'Accept-Language': locale } });
  const { data } = (await res.json()) as { data: Array<{ offer_uuid: string; product: { uuid: string; name: string }; store: { slug: string }; price: { compare_at: unknown } }> };
  const l = data.find((x) => x.price.compare_at && x.store.slug === 'pamir-grocery') ?? data[0]!;
  return { uuid: l.product.uuid, name: l.product.name, offer: l.offer_uuid, store: l.store.slug };
}

/** No horizontal scrolling at phone width (a common RTL bug). */
export async function expectNoHorizontalOverflow(page: Page) {
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  expect(overflow).toBeLessThanOrEqual(0);
}

/**
 * Reads the latest OTP sent to `phone` from the API's development SMS log
 * (SMS_DRIVER=log, queue sync in e2e/backend.sh). Never available in production.
 */
export function latestOtp(phone: string): string {
  const dir = process.env.E2E_SMS_LOG_DIR ?? resolve(dirname(fileURLToPath(import.meta.url)), '../../../../backend/storage/logs');
  const intl = `+93${phone.replace(/^0/, '')}`;
  const lines = readdirSync(dir)
    .filter((f) => f.startsWith('sms-'))
    .sort()
    .flatMap((f) => readFileSync(resolve(dir, f), 'utf8').split('\n'))
    .filter((l) => l.includes(`"to":"${intl}"`));
  const code = lines.at(-1)?.match(/(\d{6})\./)?.[1];
  if (!code) throw new Error(`no SMS logged for ${intl}`);
  return code;
}

/** A fresh Afghan mobile number per run so OTP resend limits never collide. */
export function freshPhone(): string {
  return `079${String(Date.now()).slice(-7)}`;
}

/** The seeded DEMO customer holding Stars (DemoCatalogSeeder::stars). */
export const DEMO_STARS_PHONE = '0799009002';

/** Signs a customer in through the sign-in page (development SMS log for the code); a fresh one by default. */
export async function signIn(page: Page, next = '/en', phone = freshPhone()): Promise<string> {
  await page.goto(`/en/signin?next=${encodeURIComponent(next)}`);
  await page.getByLabel('Mobile number').fill(phone);
  await page.getByRole('button', { name: 'Send code' }).click();
  await expect(page.getByLabel('Verification code')).toBeVisible();
  await page.getByLabel('Verification code').fill(latestOtp(phone));
  await page.getByRole('button', { name: 'Verify and sign in' }).click();
  await expect(page).toHaveURL(new RegExp(`${next.replace(/[?]/g, '\\?')}$`));
  return phone;
}

/** In-stock demo offers of a store, most expensive first. */
export async function storeOffers(slug: string): Promise<Array<{ offer: string; name: string; price: number; max: number | null }>> {
  const res = await fetch(`${API}/stores/${slug}/products?in_stock=1&per_page=60`, { headers: { 'Accept-Language': 'en' } });
  const { data } = (await res.json()) as {
    data: Array<{ offer_uuid: string; product: { name: string }; price: { current: { amount: number } }; max_per_order: number | null }>;
  };
  return data
    .map((l) => ({ offer: l.offer_uuid, name: l.product.name, price: l.price.current.amount, max: l.max_per_order }))
    .sort((a, b) => b.price - a.price);
}
