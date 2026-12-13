import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { catalogs, createTranslator, type Locale } from '@tolbazar/i18n';
import { NextRequest } from 'next/server';
import { describe, expect, it } from 'vitest';
import { href, label, problemMessage } from '@/lib/locale';
import { businessNav } from '@/lib/nav';
import { can, MATRIX } from '@/lib/roles';
import { decodeSession, encodeSession, idleMaxAge, SESSION_COOKIE } from '@/lib/session-cookie';
import { afghaniToMinor, minorToInput, normalizeDigits } from '@/lib/text';
import { proxy } from '@/proxy';

const root = resolve(__dirname, '../../../..');
const t = createTranslator('en');

describe('roles', () => {
  it('match the API role matrix (VendorAccess::MATRIX) exactly', () => {
    const php = readFileSync(resolve(root, 'backend/app/Modules/Vendor/Services/VendorAccess.php'), 'utf8');
    const block = /MATRIX = \[([\s\S]*?)\n {4}\];/.exec(php)?.[1] ?? '';
    const parsed: Record<string, string[]> = {};
    for (const m of block.matchAll(/'([a-z_.]+)' => \[([^\]]*)\]/g)) {
      parsed[m[1]!] = [...m[2]!.matchAll(/'([a-z]+)'/g)].map((r) => r[1]!);
    }
    expect(Object.keys(parsed).length).toBeGreaterThan(20);
    expect(MATRIX).toEqual(parsed);
  });

  it('let staff handle orders but not money, legal details or the team', () => {
    expect(can('staff', 'orders.fulfil')).toBe(true);
    expect(can('staff', 'finance.view')).toBe(false);
    expect(can('manager', 'business.update_legal')).toBe(false);
    expect(can('manager', 'members.manage')).toBe(true);
    expect(can('owner', 'finance.payouts')).toBe(true);
    expect(can(undefined, 'business.view')).toBe(false);
  });

  it('hide sections a role cannot use', () => {
    const b = '01a26e1b-d80f-7f5c-8a8a-0c6fb040d2f8';
    expect(businessNav('ps', b, 'staff').map((i) => i.key)).toEqual(['home', 'business']);
    expect(businessNav('ps', b, undefined)).toEqual([]);
    expect(businessNav('fa', b, 'owner')[0]?.href).toBe(`/fa/b/${b}`);
  });
});

describe('session cookie', () => {
  it('slides a 12-hour idle window but never past the token expiry', () => {
    const now = Date.UTC(2026, 11, 13, 8);
    const exp = now / 1000 + 7 * 86400;
    const v = encodeSession('1|abc', exp);
    expect(decodeSession(v, now)).toEqual({ token: '1|abc', exp });
    expect(idleMaxAge(exp, 720, now)).toBe(720 * 60);
    expect(idleMaxAge(now / 1000 + 600, 720, now)).toBe(600);
    expect(decodeSession(encodeSession('x', now / 1000 - 1), now)).toBeNull();
    expect(decodeSession('garbage', now)).toBeNull();
  });
});

describe('proxy', () => {
  const req = (url: string, headers: Record<string, string> = {}) => new NextRequest(url, { headers });

  it('adds the locale, sends visitors without a session to sign in, and never caches pages', () => {
    expect(proxy(req('http://v.test/apply', { 'accept-language': 'fa' })).headers.get('location')).toBe('http://v.test/fa/apply');
    expect(proxy(req('http://v.test/ps/b/x')).headers.get('location')).toBe('http://v.test/ps/signin');
    expect(proxy(req('http://v.test/ps', { cookie: `${SESSION_COOKIE}=1.expired` })).headers.get('location')).toBe('http://v.test/ps/signin?expired=1');
    const signIn = proxy(req('http://v.test/en/signin'));
    expect(signIn.headers.get('location')).toBeNull();
    expect(signIn.headers.get('cache-control')).toBe('no-store');
  });

  it('refreshes the idle window on each request with a live session', () => {
    const exp = Math.floor(Date.now() / 1000) + 7 * 86400;
    const res = proxy(req('http://v.test/ps', { cookie: `${SESSION_COOKIE}=${encodeSession('t', exp)}` }));
    expect(res.headers.get('location')).toBeNull();
    const set = res.headers.get('set-cookie') ?? '';
    expect(set).toContain(`${SESSION_COOKIE}=`);
    expect(set).toMatch(/Max-Age=43200/);
    expect(set).toMatch(/HttpOnly/i);
    expect(set).toMatch(/SameSite=strict/i);
  });
});

describe('text and money input', () => {
  it('reads Pashto/Dari and Arabic digits', () => {
    expect(normalizeDigits('۰۷۹۹۱۲۳۴۵۶')).toBe('0799123456');
    expect(normalizeDigits('٠١٢')).toBe('012');
  });

  it('turns afghanis into minor units without floats, and back', () => {
    expect(afghaniToMinor('1,250.5')).toBe(125050);
    expect(afghaniToMinor('۱۲۵۰٫۵')).toBe(125050);
    expect(afghaniToMinor('0.07')).toBe(7);
    expect(afghaniToMinor('1.005')).toBeNull();
    expect(afghaniToMinor('-5')).toBeNull();
    expect(afghaniToMinor('abc')).toBeNull();
    expect(minorToInput(125050)).toBe('1250.50');
    expect(minorToInput(1200)).toBe('12');
    expect(minorToInput(null)).toBe('');
    for (const v of [0, 7, 99, 100, 125050, 999999999]) expect(afghaniToMinor(minorToInput(v))).toBe(v);
  });
});

describe('messages', () => {
  it('prefer vendor wording, then shared wording, then the API title for client errors', () => {
    expect(problemMessage(t, 'PASSWORD_LOGIN_REQUIRED')).toBe(t('vendor.error.PASSWORD_LOGIN_REQUIRED'));
    expect(problemMessage(t, 'OTP_INVALID')).toBe(t('error.OTP_INVALID'));
    expect(problemMessage(t, 'SOME_NEW_CODE', { status: 409, title: 'Localized title from the API' })).toBe('Localized title from the API');
    expect(problemMessage(t, 'SERVER_ERROR', { status: 500, title: 'Server Error' })).toBe(t('error.generic'));
    expect(problemMessage(t, undefined)).toBe(t('error.generic'));
    expect(label(t, 'vendor.role', 'manager')).toBe('Manager');
    expect(label(t, 'vendor.role', 'unknown')).toBe('unknown');
  });

  it('builds business URLs under the locale', () => {
    expect(href.details('ps', 'abc')).toBe('/ps/b/abc/business');
    expect(href.documentFile('b1', 'd1')).toBe('/files/b1/d1');
  });

  /** Every vendor.* key the site uses exists in all three languages (template keys: every value they can take). */
  it('exist for every key the site uses, in ps, fa and en', () => {
    const files = (dir: string): string[] =>
      readdirSync(dir).flatMap((f) => {
        const p = join(dir, f);
        return statSync(p).isDirectory() ? files(p) : /\.tsx?$/.test(f) ? [p] : [];
      });
    const src = files(resolve(__dirname, '../src')).map((f) => readFileSync(f, 'utf8')).join('\n');
    const used = new Set<string>();
    for (const m of src.matchAll(/['`]((?:vendor|error|lang|common)\.[A-Za-z_.]+[A-Za-z_])['`]/g)) used.add(m[1]!);
    for (const m of src.matchAll(/f\('([a-z_]+)'\)/g)) used.add(`vendor.field.${m[1]}`);
    for (const m of src.matchAll(/k\('([A-Za-z]+)'\)/g)) used.add(`vendor.signin.${m[1]}`);
    for (const s of ['draft', 'pending_review', 'approved', 'rejected', 'suspended']) {
      used.add(`vendor.home.status.${s}`);
      used.add(`vendor.status.${s}`);
    }
    for (const s of ['documents', 'submitted', 'approved']) used.add(`vendor.home.step.${s}`);
    const prefixes = ['vendor.role', 'vendor.status', 'vendor.type', 'vendor.doctype'];
    const flat = (o: object, p = ''): string[] =>
      Object.entries(o).flatMap(([k, v]) => (v && typeof v === 'object' ? flat(v, `${p}${k}.`) : [`${p}${k}`]));
    for (const locale of ['ps', 'fa', 'en'] as Locale[]) {
      const keys = new Set(flat(catalogs[locale]));
      const missing = [...used].filter((k) => !prefixes.includes(k) && !keys.has(k));
      expect(missing, locale).toEqual([]);
    }
  });
});
