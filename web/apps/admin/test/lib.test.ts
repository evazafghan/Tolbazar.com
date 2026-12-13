import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import type { AdminMe, WorkQueueKey } from '@tolbazar/api-client';
import { catalogs, createTranslator, type Locale } from '@tolbazar/i18n';
import { NextRequest } from 'next/server';
import { describe, expect, it } from 'vitest';
import { AREAS, actionId, actionPath, at, findAction, listUrl, offered, queueTarget } from '@/lib/areas';
import { afghaniToMinor, buildBody, inputNames, kabulLocalToIso, META_KEYS, parseOptions, percentToBps, type FormField } from '@/lib/forms';
import { day, kabulRange, percentBps } from '@/lib/format';
import { href, label, problemMessage } from '@/lib/locale';
import { navigation } from '@/lib/nav';
import { decodeSession, encodeSession, idleMaxAge, SESSION_COOKIE } from '@/lib/session-cookie';
import { proxy } from '@/proxy';

const root = resolve(__dirname, '../../../..');
const fixture = (name: string) => JSON.parse(readFileSync(resolve(root, `web/packages/api-client/fixtures/en/${name}.json`), 'utf8'));
const spec = JSON.parse(readFileSync(resolve(root, 'backend/openapi/openapi.json'), 'utf8')) as { paths: Record<string, Record<string, unknown>> };
const t = createTranslator('en');
type Op = { requestBody?: { content?: { 'application/json'?: { schema?: { properties?: Record<string, unknown>; required?: string[] } } } } };
/** The spec operation for a path (spec parameters match any segment) and method. */
const operation = (path: string, method: string): Op | undefined => {
  const p = path.replace('{id}', '01a258ef-0000-7000-8000-000000000000');
  const match = Object.keys(spec.paths).find((k) => new RegExp(`^${k.replace(/\{[^}]+\}/g, '[^/]+')}$`).test(p));
  return match ? (spec.paths[match]?.[method.toLowerCase()] as Op | undefined) : undefined;
};
/** Every form field is a body property the API documents, and every documented required property is a required field. */
const expectFieldsInSpec = (op: Op | undefined, fields: readonly FormField[], where: string) => {
  const schema = op?.requestBody?.content?.['application/json']?.schema;
  if (!schema?.properties || Object.keys(schema.properties).length === 0) return; // body not described (e.g. GeoJSON zones)
  for (const f of fields) expect(Object.keys(schema.properties), `${where} ${f.name}`).toContain(f.name);
  for (const r of schema.required ?? []) expect(fields.find((f) => f.name === r)?.required, `${where} requires ${r}`).toBe(true);
};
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
    expect(k).toEqual(['dashboard', 'products', 'auctions', 'disputes', 'flagged-bids', 'ratings']);
  });
  it('sends finance staff without reports.view to the finance report', () => {
    const nav = navigation('en', ['dashboard.view', 'finance.view']).flatMap((g) => g.items);
    expect(nav.find((i) => i.key === 'reports')?.href).toBe('/en/reports?tab=finance');
    expect(nav.map((i) => i.key)).toContain('vendor-payouts');
  });
  it('shows a super admin every section', () => {
    expect(keys(me.permissions)).toEqual(
      expect.arrayContaining(['users', 'audit', 'reports', 'businesses', 'refunds', 'stars-rules', 'stars-wallet', 'journal', 'categories', 'delivery-zones']),
    );
  });
  it('keeps setup screens to their own permissions', () => {
    expect(keys(['dashboard.view', 'delivery.rules'])).toEqual(['dashboard', 'delivery-fee-rules', 'delivery-zones']);
    expect(keys(['dashboard.view', 'categories.manage'])).toEqual(['dashboard', 'categories']);
    expect(keys(['dashboard.view', 'stars.manage'])).toContain('stars-wallet');
  });
});

describe('area registry', () => {
  it('only names API paths and methods that exist', () => {
    for (const area of AREAS) {
      expect(spec.paths[area.list]?.get, `${area.key} list`).toBeDefined();
      for (const a of area.actions) {
        const op = operation(a.path, a.method ?? 'POST');
        expect(op, `${area.key}.${a.key} ${a.path}`).toBeTruthy();
        if (a.form) expectFieldsInSpec(op, a.form, `${area.key}.${a.key}`);
      }
      if (area.create) {
        const op = operation(area.create.path, 'POST');
        expect(op, `${area.key} create`).toBeTruthy();
        expectFieldsInSpec(op, area.create.fields, `${area.key} create`);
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
          ...(area.create ? [`admin.create.${area.create.label}`] : []),
          ...[...(area.create?.fields ?? []), ...area.actions.flatMap((a) => a.form ?? [])].flatMap((f) => [
            `admin.field.${f.label}`,
            ...(f.hint ? [`admin.hint.${f.hint}`] : []),
            ...(f.options ?? []).map((o) => `${f.optionLabels}.${o}`),
          ]),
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
      'stars-campaigns': 'admin-stars-campaigns', 'stars-adjustments': 'admin-stars-adjustments', 'flagged-bids': 'admin-flagged-bids',
      journal: 'admin-journal', 'cod-remittances': 'admin-cod-remittances', 'seller-commission-payments': 'admin-seller-commission-payments',
      'stars-reconciliation': 'admin-stars-reconciliation', 'delivery-fee-rules': 'admin-delivery-fee-rules', 'delivery-zones': 'admin-delivery-zones',
      categories: 'admin-categories',
    };
    for (const area of AREAS) {
      expect(fixtures[area.key], `${area.key} fixture`).toBeDefined();
      const row = fixture(fixtures[area.key]!).data[0];
      if (area.actions.length || area.detail) expect(typeof at(row, 'uuid'), `${area.key} uuid`).toBe('string');
      for (const a of area.actions) expect(actionId(a, row), `${area.key}.${a.key} id`).toMatch(/^[0-9a-f-]{36}$/);
      for (const c of area.columns) {
        const parent = c.path.includes('.') ? at(row, c.path.slice(0, c.path.lastIndexOf('.'))) : row;
        expect(parent !== null && typeof parent === 'object' && c.path.split('.').at(-1)! in (parent as object), `${area.key} ${c.path}`).toBe(true);
      }
      const state = at(row, area.statusPath ?? 'status');
      if (area.actions.some((a) => a.when)) expect(['string', 'boolean'], `${area.key} status`).toContain(typeof state);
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
    const journal = AREAS.find((a) => a.key === 'journal')!;
    expect(listUrl(journal, undefined, '01a258ef-0000-7000-8000-000000000000').url).toBe('/admin/finance/journal?before=01a258ef-0000-7000-8000-000000000000');
    expect(listUrl(journal, undefined, 'x&type=y').url).toBe('/admin/finance/journal');
  });

  it('offers row actions by state, hides reversed entries and acts on the right id', () => {
    const reverse = findAction('journal', 'reverse')!.action;
    const [reversal, original] = [
      { uuid: 'a', reverses: 'b', reversed_by: null },
      { uuid: 'b', reverses: null, reversed_by: 'a' },
    ];
    expect(offered(reverse, reversal)).toBe(false);
    expect(offered(reverse, original)).toBe(false);
    expect(offered(reverse, { uuid: 'c', reverses: null, reversed_by: null })).toBe(true);
    const suspend = findAction('flagged-bids', 'suspend-seller')!.action;
    const bid = fixture('admin-flagged-bids').data[0];
    expect(actionId(suspend, bid)).toBe(bid.seller_profile.uuid);
    expect(offered(suspend, bid, 'seller_profile.status')).toBe(true);
    expect(offered(findAction('flagged-bids', 'reinstate-seller')!.action, bid, 'seller_profile.status')).toBe(false);
    const zone = fixture('admin-delivery-zones').data[0];
    expect(offered(findAction('delivery-zones', 'deactivate')!.action, zone, 'is_active')).toBe(true);
    expect(offered(findAction('delivery-zones', 'activate')!.action, zone, 'is_active')).toBe(false);
  });
});

describe('typed forms', () => {
  it('turns afghanis into minor units and percentages into basis points without floats', () => {
    expect(afghaniToMinor('1,250.5')).toBe(125050);
    expect(afghaniToMinor('0.07')).toBe(7);
    expect(afghaniToMinor('19.99')).toBe(1999);
    expect(afghaniToMinor('-5')).toBeNull();
    expect(afghaniToMinor('1.234')).toBeNull();
    expect(afghaniToMinor('1e3')).toBeNull();
    expect(percentToBps('12.5')).toBe(1250);
    expect(percentToBps('0.01')).toBe(1);
    expect(percentToBps('200')).toBe(20000);
    expect(percentToBps('abc')).toBeNull();
  });

  it('reads datetime inputs as Kabul time and parses attribute choices', () => {
    expect(kabulLocalToIso('2026-12-10T08:30')).toBe('2026-12-10T08:30:00+04:30');
    expect(new Date(kabulLocalToIso('2026-12-10T08:30')!).toISOString()).toBe('2026-12-10T04:00:00.000Z');
    expect(kabulLocalToIso('tomorrow')).toBeNull();
    expect(parseOptions('red | سور | سرخ | Red\nblue | | | Blue')).toEqual([
      { value: 'red', label: { ps: 'سور', fa: 'سرخ', en: 'Red' } },
      { value: 'blue', label: { en: 'Blue' } },
    ]);
    expect(parseOptions('Bad Value | x')).toBeNull();
    expect(parseOptions('ok')).toBeNull();
  });

  it('never names a field like the hidden keys the server reads (a zone `area` once shadowed the area key)', () => {
    for (const area of AREAS) {
      for (const fields of [area.create?.fields ?? [], ...area.actions.map((a) => a.form ?? [])]) {
        for (const name of inputNames(fields)) expect(META_KEYS as readonly string[], `${area.key} ${name}`).not.toContain(name);
      }
    }
  });

  it('builds API bodies from registry fields only, naming the first bad field', () => {
    const create = AREAS.find((a) => a.key === 'commission-rules')!.create!;
    const values: Record<string, string> = {
      stream: 'product',
      scope: 'category',
      scope_uuid: '01A258EF-0000-7000-8000-000000000000',
      rate_bps: '7.5',
      note: 'Electronics launch rate',
      valid_from: '2026-12-11T00:00',
      injected: 'x',
    };
    const ok = buildBody(create.fields, (n) => values[n] ?? '');
    expect(ok).toEqual({
      ok: true,
      body: {
        stream: 'product',
        scope: 'category',
        scope_uuid: '01a258ef-0000-7000-8000-000000000000',
        rate_bps: 750,
        note: 'Electronics launch rate',
        valid_from: '2026-12-11T00:00:00+04:30',
      },
    });
    expect(buildBody(create.fields, (n) => ({ ...values, rate_bps: '101' })[n] ?? '')).toEqual({ ok: false, field: 'rate_bps' });
    expect(buildBody(create.fields, (n) => ({ ...values, scope: 'everyone' })[n] ?? '')).toEqual({ ok: false, field: 'scope' });
    expect(buildBody(create.fields, (n) => ({ ...values, note: '' })[n] ?? '')).toEqual({ ok: false, field: 'note' });

    const reward = AREAS.find((a) => a.key === 'stars-rewards')!.create!;
    const r = buildBody(reward.fields, (n) => ({ 'name.ps': 'ډالۍ', 'name.en': 'Gift', cost_stars: '500', value_amount: '100', valid_days: '30' })[n] ?? '');
    expect(r).toEqual({ ok: true, body: { name: { ps: 'ډالۍ', en: 'Gift' }, cost_stars: 500, value_amount: 10000, valid_days: 30 } });

    const zone = AREAS.find((a) => a.key === 'delivery-zones')!.create!;
    const z = buildBody(
      zone.fields,
      (n) =>
        ({ province_code: 'AF-KAB', 'name.ps': 'کابل', 'name.fa': 'کابل', 'name.en': 'Kabul', area: '{"type":"Polygon","coordinates":[]}', is_active: 'on' })[
          n
        ] ?? '',
    );
    expect(z.ok && z.body).toEqual({
      province_code: 'AF-KAB',
      name: { ps: 'کابل', fa: 'کابل', en: 'Kabul' },
      area: { type: 'Polygon', coordinates: [] },
      is_active: true,
    });
    expect(buildBody(zone.fields, (n) => ({ province_code: 'kabul' })[n] ?? '')).toEqual({ ok: false, field: 'province_code' });
    expect(buildBody(zone.fields, (n) => ({ province_code: 'AF-KAB', 'name.en': 'K', area: '[1]' })[n] ?? '')).toEqual({ ok: false, field: 'area' });

    const campaign = AREAS.find((a) => a.key === 'stars-campaigns')!.create!;
    const c = buildBody(
      campaign.fields,
      (n) =>
        ({
          'name.en': 'Eid',
          rules: '01a258ef-0000-7000-8000-000000000001, 01a258ef-0000-7000-8000-000000000002',
          multiplier_bps: '200',
          starts_at: '2026-12-20T00:00',
          ends_at: '2026-12-23T00:00',
        })[n] ?? '',
    );
    expect(c.ok && c.body.rules).toHaveLength(2);
    expect(c.ok && c.body.multiplier_bps).toBe(20000);
    expect(
      buildBody(campaign.fields, (n) => ({ 'name.en': 'Eid', rules: 'not-a-uuid', starts_at: '2026-12-20T00:00', ends_at: '2026-12-23T00:00' })[n] ?? ''),
    ).toEqual({ ok: false, field: 'rules' });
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
