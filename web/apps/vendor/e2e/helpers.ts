import { readdirSync, readFileSync } from 'node:fs';
import { crc32, deflateSync } from 'node:zlib';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { expect, type Page } from '@playwright/test';

/** DEMO vendor accounts (backend/database/seeders/DemoVendorSeeder.php): public, dev/test-only. */
export const OWNER = '0799000001';
/** Owns the second demo business: used where an owner only starts signing in. */
export const OTHER_OWNER = '0799000002';
export const PASSWORD = 'demo-vendor-password';
export const STAFF = '0799008001';
export const INVITED_MANAGER = '0799008002';

/** How many SMS the API's development log holds for `phone` (SMS_DRIVER=log, sync queue in e2e/backend.sh). */
export function smsCount(phone: string): number {
  return smsLines(phone).length;
}
function smsLines(phone: string): string[] {
  const dir = process.env.E2E_SMS_LOG_DIR ?? resolve(dirname(fileURLToPath(import.meta.url)), '../../../../backend/storage/logs');
  const intl = `+93${phone.replace(/^0/, '')}`;
  return readdirSync(dir)
    .filter((f) => f.startsWith('sms-'))
    .sort()
    .flatMap((f) => readFileSync(resolve(dir, f), 'utf8').split('\n'))
    .filter((l) => l.includes(`"to":"${intl}"`));
}
/** Latest 6-digit code sent to `phone`, waiting until more than `after` messages are logged (a new one). */
export async function latestCode(phone: string, after = 0): Promise<string> {
  let code: string | undefined;
  await expect
    .poll(() => {
      const lines = smsLines(phone);
      code = lines.length > after ? lines.at(-1)?.match(/(?<!\d)(\d{6})(?!\d)/)?.[1] : undefined;
      return code;
    })
    .toBeTruthy();
  return code!;
}

/** A fresh Afghan mobile number per run, so SMS resend limits never collide. */
export function freshPhone(): string {
  return `078${String(Date.now()).slice(-7)}`;
}

/** SMS route: phone → code → the start page (or wherever it sends this person). */
export async function signInWithSms(page: Page, phone: string, locale = 'en') {
  await page.goto(`/${locale}/signin`);
  const before = smsCount(phone);
  const form = page.getByTestId('signin-phone');
  await form.locator('input[name=phone]').fill(phone);
  await form.locator('button[type=submit]').click();
  const otp = page.getByTestId('signin-otp');
  await expect(otp).toBeVisible();
  await otp.locator('input[name=code]').fill(await latestCode(phone, before));
  await otp.locator('button[type=submit]').click();
}

/** Password route: login + password → SMS second factor → signed in. */
export async function signInWithPassword(page: Page, login: string, locale = 'en') {
  await page.goto(`/${locale}/signin`);
  await page.getByTestId('use-password').click();
  const before = smsCount(login);
  const pw = page.getByTestId('signin-password');
  await pw.locator('input[name=login]').fill(login);
  await pw.locator('input[name=password]').fill(PASSWORD);
  await pw.locator('button[type=submit]').click();
  const code = page.getByTestId('signin-code');
  await expect(code).toBeVisible();
  await code.locator('input[name=code]').fill(await latestCode(login, before));
  await code.locator('button[type=submit]').click();
}

/** No sideways page scroll (RTL layouts included). */
export async function expectNoHorizontalOverflow(page: Page) {
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  expect(overflow).toBeLessThanOrEqual(1);
}

/** A real 400×400 PNG of one colour (the API checks image content and needs at least 300 px a side). */
export function solidPng(rgb: [number, number, number] = [40, 120, 90], size = 400): Buffer {
  const chunk = (type: string, data: Buffer) => {
    const len = Buffer.alloc(4);
    len.writeUInt32BE(data.length);
    const crc = Buffer.alloc(4);
    crc.writeUInt32BE(crc32(Buffer.concat([Buffer.from(type, 'ascii'), data])));
    return Buffer.concat([len, Buffer.from(type, 'ascii'), data, crc]);
  };
  const ihdr = Buffer.alloc(13);
  ihdr.writeUInt32BE(size, 0);
  ihdr.writeUInt32BE(size, 4);
  ihdr.writeUInt8(8, 8); // bit depth
  ihdr.writeUInt8(2, 9); // truecolour
  const row = Buffer.concat([Buffer.from([0]), Buffer.from(Array.from({ length: size }, () => rgb).flat())]);
  const raw = Buffer.concat(Array.from({ length: size }, () => row));
  return Buffer.concat([
    Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]),
    chunk('IHDR', ihdr),
    chunk('IDAT', deflateSync(raw)),
    chunk('IEND', Buffer.alloc(0)),
  ]);
}

/** Now plus `minutes`, as a `datetime-local` value in Kabul time (UTC+4:30). */
export function kabulLocal(minutes = 0): string {
  return new Date(Date.now() + (270 + minutes) * 60_000).toISOString().slice(0, 16);
}
