import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import type { AdminMe, WorkQueueKey } from '@tolbazar/api-client';
import { catalogs, createTranslator, type Locale } from '@tolbazar/i18n';
import { NextRequest } from 'next/server';
import { describe, expect, it } from 'vitest';
import { AREAS, actionPath, at, findAction, listUrl, queueTarget } from '@/lib/areas';
import { day, kabulRange, percentBps } from '@/lib/format';
import { href, label, problemMessage } from '@/lib/locale';
import { navigation } from '@/lib/nav';
import { decodeSession, encodeSession, idleMaxAge, SESSION_COOKIE } from '@/lib/session-cookie';
import { proxy } from '@/proxy';

const root = resolve(__dirname, '../../../..');
const fixture = (name: string) => JSON.parse(readFileSync(resolve(root, `web/packages/api-client/fixtures/en/${name}.json`), 'utf8'));
const spec = JSON.parse(readFileSync(resolve(root, 'backend/openapi/openapi.json'), 'utf8')) as { paths: Record<string, Record<string, unknown>> };
const t = createTranslator('en');
const has = (locale: Locale, key: string) => {
  let node: unknown = catalogs[locale];
  for (const p of key.split('.')) node = (node as Record<string, unknown> | undefined)?.[p];
  return typeof node === 'string';
};

describe('session cookie', () => {
  const now = Date.parse('2026-12-09T10:00:00Z');
  it('round-trips the token with its expiry and refuses expired or malformed values', () => {
    const v = encodeSession('12|abc.def', '2026-12-09T22:00:00Z');
    expect(decodeSession(v, now)).toEqual({ token: '12|abc.def', exp: Date.parse('2026-12-09T22:00:00Z') / 1000 });
    expect(decodeSession(v, Date.parse('2026-12-10T00:00:00Z'))).toBeNull();
    for (const bad of [undefined, '', 'token', '.abc', 'x.abc', '123.']) expect(decodeSession(bad, now), String(bad)).toBeNull();
  });
  it('slides 30 idle minutes but never past the token expiry', () => {
    expect(idleMaxAge(now / 1000 + 12 * 3600, 30, now)).toBe(1800);
    expect(idleMaxAge(now / 1000 + 600, 30, now)).toBe(600);
    expect(idleMaxAge(now / 1000 - 5, 30, now)).toBe(0);
  });
});

describe('proxy', () => {
  const req = (url: string, headers: Record<string, string> = {}) => new NextRequest(url, { headers });
  const session = encodeSession('tok', Math.floor(Date.now() / 1000) + 3600);

  it('adds the locale, then requires a session except on sign-in', () => {
    expect(proxy(req('http://a.test/users', { 'accept-language': 'fa' })).headers.get('location')).toBe('http://a.test/fa/users');
    expect(proxy(req('http://a.test/ps/users')).headers.get('location')).toBe('http://a.test/ps/signin');
    expect(proxy(req('http://a.test/ps/users', { cookie: `${SESSION_COOKIE}=1.expired` })).headers.get('location')).toBe('http://a.test/ps/signin?expired=1');
    expect(proxy(req('http://a.test/en/signin')).headers.get('location')).toBeNull();
  });
  it('slides the idle expiry and marks pages no-store', () => {
    const res = proxy(req('http://a.test/ps/users', { cookie: `${SESSION_COOKIE}=${session}` }));
    expect(res.headers.get('location')).toBeNull();
    expect(res.headers.get('cache-control')).toBe('no-store');
    const set = res.cookies.get(SESSION_COOKIE);
    expect(set?.value).toBe(session);
    expect(set?.httpOnly).toBe(true);
    expect(set?.sameSite).toBe('strict');
    expect(set?.maxAge).toBeLessThanOrEqual(1800);
  });
});

describe('navigation by permission', () => {
  const me = fixture('admin-me').data as AdminMe;
  const keys = (perms: string[]) => navigation('en', perms).flatMap((g) => g.items.map((i) => i.key));

  it('shows a moderator moderation only: no finance, users or reports', () => {
    const k = keys(['dashboard.view', 'products.review', 'auctions.moderate', 'ratings.moderate']);
    expect(k).toEqual(['dashboard', 'products', 'auctions', 'disputes', 'ratings']);
  });
  it('sends finance staff without reports.view to the finance report', () => {
    const nav = navigation('en', ['dashboard.view', 'finance.view']).flatMap((g) => g.items);
    expect(nav.find((i) => i.key === 'reports')?.href).toBe('/en/reports?tab=finance');
    expect(nav.map((i) => i.key)).toContain('vendor-payouts');
  });
  it('shows a super admin every section', () => {
    expect(keys(me.permissions)).toEqual(expect.arrayContaining(['users', 'audit', 'reports', 'businesses', 'refunds', 'stars-rules']));
  });
});

describe('area registry', () => {
  it('only names API paths and methods that exist', () => {
    for (const area of AREAS) {
      expect(spec.paths[area.list]?.get, `${area.key} list`).toBeDefined();
      for (const a of area.actions) {
        const p = a.path.replace('{id}', '01a258ef-0000-7000-8000-000000000000');
        const match = Object.keys(spec.paths).find((k) => new RegExp(`^${k.replace(/\{[^}]+\}/g, '[^/]+')}$`).test(p));
        expect(match && spec.paths[match]?.post, `${area.key}.${a.key} ${a.path}`).toBeTruthy();
      }
    }
  });

  it('has every label in all three languages', () => {
    for (const locale of ['en', 'ps', 'fa'] as const) {
      for (const area of AREAS) {
        const keys = [
          `admin.area.${area.title}`,
          ...area.columns.map((c) => `admin.col.${c.label}`),
          ...area.actions.map((a) => `admin.action.${a.label}`),
          ...area.actions.filter((a) => a.field).map((a) => `admin.field.${a.field}`),
          ...area.filters.map((f) => `admin.status.${f.label}`),
        ];
        for (const k of keys) expect(has(locale, k), `${locale} ${k}`).toBe(true);
      }
    }
  });

  it('reads every column from the recorded API responses', () => {
    const fixtures: Record<string, string> = {
      businesses: 'admin-businesses', products: 'admin-products', drivers: 'admin-drivers', delivery: 'admin-delivery-jobs',
      auctions: 'admin-auctions', disputes: 'admin-auction-disputes', ratings: 'admin-ratings', refunds: 'admin-refunds',
      'vendor-payouts': 'admin-vendor-payouts', 'driver-payouts': 'admin-driver-payouts', 'commission-rules': 'admin-commission-rules',
      reconciliations: 'admin-reconciliations', 'stars-rules': 'admin-stars-rules', 'stars-rewards': 'admin-stars-rewards',
      'stars-campaigns': 'admin-stars-campaigns', 'stars-adjustments': 'admin-stars-adjustments',
    };
    for (const area of AREAS) {
      const row = fixture(fixtures[area.key]!).data[0];
      expect(typeof at(row, 'uuid'), `${area.key} uuid`).toBe('string');
      for (const c of area.columns) {
        const parent = c.path.includes('.') ? at(row, c.path.slice(0, c.path.lastIndexOf('.'))) : row;
        expect(parent !== null && typeof parent === 'object' && c.path.split('.').at(-1)! in (parent as object), `${area.key} ${c.path}`).toBe(true);
      }
      const state = at(row, area.statusPath ?? 'status');
      if (area.actions.some((a) => a.when)) expect(typeof state, `${area.key} status`).toBe('string');
    }
  });

  it('maps dashboard queues to their screens', () => {
    const keys: WorkQueueKey[] = ['businesses', 'products', 'drivers', 'delivery_escalated', 'auctions', 'auction_disputes', 'ratings_held',
      'rating_reports', 'refunds', 'vendor_payouts', 'driver_payouts', 'commission_rules', 'finance_reconciliations', 'stars_approvals'];
    for (const k of keys) expect(queueTarget(k), k).toBeDefined();
    expect(queueTarget('rating_reports')).toMatchObject({ area: { key: 'ratings' }, filter: 'reported' });
    for (const k of [...keys, 'stars_reconciliation']) expect(has('ps', `admin.queue.${k}`), k).toBe(true);
  });

  it('builds paths only for UUIDs and known actions', () => {
    const found = findAction('refunds', 'pay')!;
    expect(found.action.idempotent).toBe(true);
    expect(actionPath(found.action, '01a258ef-b160-78f9-a409-465c4abcdef0')).toBe('/admin/refunds/01a258ef-b160-78f9-a409-465c4abcdef0/pay');
    expect(() => actionPath(found.action, '../../users/x')).toThrow();
    expect(findAction('refunds', 'delete')).toBeUndefined();
    expect(findAction('nope', 'approve')).toBeUndefined();
  });

  it('builds list URLs from the filter, defaulting to the first', () => {
    const ratings = AREAS.find((a) => a.key === 'ratings')!;
    expect(listUrl(ratings, 'reported').url).toBe('/admin/ratings?reported=1');
    expect(listUrl(ratings, 'bogus', 'abc').url).toBe('/admin/ratings?status=pending_moderation&cursor=abc');
    expect(listUrl(AREAS.find((a) => a.key === 'stars-rewards')!, undefined, 'x').url).toBe('/admin/stars/rewards');
  });
});

describe('wording and formatting', () => {
  it('finds problem messages admin-first, then shared, then generic', () => {
    expect(problemMessage(t, 'LAST_SUPER_ADMIN')).toBe('At least one super admin must remain.');
    expect(problemMessage(t, 'RATE_LIMITED')).toBe(t('error.RATE_LIMITED'));
    expect(problemMessage(t, 'SOMETHING_NEW')).toBe(t('error.generic'));
    expect(label(t, 'admin.role', 'admin_ops')).toBe('Operations');
    expect(label(t, 'admin.role', 'mystery')).toBe('mystery');
  });
  it('formats report days, rates and Kabul ranges', () => {
    expect(day('2026-12-09', 'en')).toBe('Dec 9');
    expect(percentBps(150, 'en')).toBe('1.5%');
    // 21:00 UTC is already the next day in Kabul (UTC+4:30).
    expect(kabulRange(7, new Date('2026-12-09T21:00:00Z'))).toEqual({ from: '2026-12-04', to: '2026-12-10' });
    expect(href.salesCsv('fa', '2026-12-01', '2026-12-09')).toBe('/export/sales?from=2026-12-01&to=2026-12-09&locale=fa');
  });
});
