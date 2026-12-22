import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { catalogs, createTranslator, type Locale } from '@tolbazar/i18n';
import type { Category, DeliveryJob, StoreOrder } from '@tolbazar/api-client';
import { NextRequest } from 'next/server';
import { describe, expect, it } from 'vitest';
import { href, label, problemMessage } from '@/lib/locale';
import { businessNav } from '@/lib/nav';
import { DEED_TYPES, FEATURES, FUELS, ORDINARY, PROPERTY_TYPES, PURPOSES, TRANSMISSIONS, VERTICALS, isListable, splitList } from '@/lib/verticals';
import {
  actionAbility,
  canAssign,
  canRedispatch,
  CANCEL_REASONS,
  JOB_STATUSES,
  mapUrl,
  ORDER_ACTIONS,
  ORDER_STATUSES,
  REJECT_REASONS,
  VEHICLES,
} from '@/lib/orders';
import { can, MATRIX } from '@/lib/roles';
import { decodeSession, encodeSession, idleMaxAge, SESSION_COOKIE } from '@/lib/session-cookie';
import {
  afghaniToMinor,
  isoToKabulInput,
  kabulInputToIso,
  minorToInput,
  normalizeDigits,
  optionsToText,
  parseCoordinate,
  parseKm,
  parseOptions,
  percentToBps,
} from '@/lib/text';
import { proxy } from '@/proxy';

const root = resolve(__dirname, '../../../..');
const t = createTranslator('en');
/** A recorded API response (web/packages/api-client/fixtures/en), its `data`. */
const fixture = (name: string): unknown =>
  (JSON.parse(readFileSync(join(root, 'web/packages/api-client/fixtures/en', `${name}.json`), 'utf8')) as { data: unknown }).data;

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

  it('split a materials list typed with Latin or Arabic commas', () => {
    expect(splitList('wool,  natural dyes ، silk;')).toEqual(['wool', 'natural dyes', 'silk']);
    expect(splitList(' , ')).toEqual([]);
  });

  it('hide sections a role cannot use', () => {
    const b = '01a26e1b-d80f-7f5c-8a8a-0c6fb040d2f8';
    expect(businessNav('ps', b, 'staff').map((i) => i.key)).toEqual(['home', 'business', 'orders', 'deliveries', 'stores', 'products', 'discounts', 'ratings']);
    expect(businessNav('ps', b, 'manager').map((i) => i.key)).toContain('drivers');
    expect(businessNav('ps', b, 'manager').map((i) => i.key)).toEqual(expect.arrayContaining(['ratings', 'money', 'team']));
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
    for (const m of src.matchAll(/\bf\('([a-z_]+)'\)/g)) used.add(`vendor.field.${m[1]}`);
    for (const m of src.matchAll(/k\('([A-Za-z]+)'\)/g)) used.add(`vendor.signin.${m[1]}`);
    for (const [fn, ns] of [['sf', 'storeField'], ['pf', 'productField'], ['df', 'delivery']]) {
      for (const m of src.matchAll(new RegExp(`\\b${fn}\\('([a-z_]+)'\\)`, 'g'))) used.add(`vendor.${ns}.${m[1]}`);
    }
    // Keys built from a value: every value they can take.
    const each = (prefix: string, values: string[]) => values.forEach((v) => used.add(`${prefix}.${v}`));
    each('vendor.weekday', ['0', '1', '2', '3', '4', '5', '6']);
    each('vendor.storeStatus', ['draft', 'active', 'paused', 'closed']);
    each('vendor.storeStatusHint', ['draft', 'active', 'paused', 'closed']);
    each('vendor.fulfilment', ['pickup', 'platform_delivery', 'vendor_delivery']);
    each('vendor.store.missing', ['business_approved', 'opening_hours', 'fulfillment_method']);
    each('vendor.productStatus', ['draft', 'pending_review', 'approved', 'rejected', 'archived']);
    each('vendor.product.missing', ['business_approved', 'active_category', 'variant', 'image', 'vertical_details', 'required_attributes']);
    each('vendor.product.action', ['submit', 'archive', 'restore', 'delete']);
    each('vendor.product.done', ['submit', 'archive', 'restore']);
    each('vendor.condition', ['new', 'used', 'refurbished']);
    each('vendor.movement', ['receive', 'return', 'damage', 'adjust', 'sale', 'transfer_in', 'transfer_out']);
    each('vendor.movementReason', ['initial_stock', 'stock_take']);
    each('vendor.discount.scope', ['business', 'store', 'category', 'product', 'variant']);
    each('vendor.orderStatus', [...ORDER_STATUSES, 'pending_payment']);
    each('vendor.orderAction', [...ORDER_ACTIONS]);
    each('vendor.orderDone', [...ORDER_ACTIONS]);
    each('vendor.rejectReason', [...REJECT_REASONS]);
    each('vendor.cancelReason', [...CANCEL_REASONS]);
    each('vendor.jobStatus', [...JOB_STATUSES]);
    each('vendor.actor', ['customer', 'vendor', 'system', 'admin', 'driver']);
    each('vendor.refundStatus', ['requested', 'approved', 'processing', 'completed', 'rejected']);
    each('vendor.driverStatus', ['active', 'inactive']);
    each('tracking.vehicle', [...VEHICLES]);
    each('vendor.memberStatus', ['invited', 'active']);
    each('vendor.storeRole', ['manager', 'cashier', 'packer']);
    each('vendor.payoutStatus', ['requested', 'approved', 'paid', 'rejected']);
    each('vendor.ratingStatus', ['published', 'pending_moderation', 'hidden', 'removed']);
    each('vendor.ratingCategory', ['quality', 'communication', 'packaging', 'preparation']);
    each('vendor.vertical', [...VERTICALS]);
    each('vertical.title', [...VERTICALS]);
    each('vertical.purposeValue', [...PURPOSES]);
    each('vertical.propertyTypeValue', [...PROPERTY_TYPES]);
    each('vertical.deedValue', [...DEED_TYPES]);
    each('vertical.feature', [...FEATURES]);
    each('vertical.fuelValue', [...FUELS]);
    each('vertical.transmissionValue', [...TRANSMISSIONS]);
    for (const s of ['draft', 'pending_review', 'approved', 'rejected', 'suspended']) {
      used.add(`vendor.home.status.${s}`);
      used.add(`vendor.status.${s}`);
    }
    for (const s of ['documents', 'submitted', 'approved']) used.add(`vendor.home.step.${s}`);
    const prefixes = ['vendor.role', 'vendor.status', 'vendor.type', 'vendor.doctype', 'vendor.storeStatus', 'vendor.storeStatusHint', 'vendor.fulfilment', 'vendor.productStatus', 'vendor.movement', 'vendor.movementReason', 'vendor.discount.scope', 'vendor.store.missing', 'vendor.product.missing', 'vendor.orderStatus', 'vendor.orderAction', 'vendor.orderDone', 'vendor.rejectReason', 'vendor.cancelReason', 'vendor.jobStatus', 'vendor.actor', 'vendor.refundStatus', 'vendor.driverStatus', 'vendor.memberStatus', 'vendor.storeRole', 'vendor.payoutStatus', 'vendor.ratingStatus', 'vendor.ratingCategory', 'vendor.vertical', 'vertical.title', 'vertical.purposeValue', 'vertical.propertyTypeValue', 'vertical.deedValue', 'vertical.feature', 'vertical.fuelValue', 'vertical.transmissionValue'];
    const flat = (o: object, p = ''): string[] =>
      Object.entries(o).flatMap(([k, v]) => (v && typeof v === 'object' ? flat(v, `${p}${k}.`) : [`${p}${k}`]));
    for (const locale of ['ps', 'fa', 'en'] as Locale[]) {
      const keys = new Set(flat(catalogs[locale]));
      const missing = [...used].filter((k) => !prefixes.includes(k) && !keys.has(k));
      expect(missing, locale).toEqual([]);
    }
  });
});

describe('catalogue input', () => {
  it('offers every category kind the API knows: ordinary ones and the three with details, each exactly once', () => {
    // The API's category kinds (OpenAPI `vertical`); `satisfies` fails the typecheck if one is renamed there.
    const api = ['general', 'real_estate', 'vehicles', 'handicrafts', 'food', 'grocery'] satisfies Category['vertical'][];
    for (const v of api) expect(isListable(v), v).toBe(true);
    expect([...ORDINARY, ...VERTICALS].sort()).toEqual([...api].sort());
    expect(isListable('auction')).toBe(false);
  });

  it('reads percentages as basis points, exactly', () => {
    expect(percentToBps('10')).toBe(1000);
    expect(percentToBps('12.5')).toBe(1250);
    expect(percentToBps('۱۲٫۵')).toBe(1250);
    expect(percentToBps('0.01')).toBe(1);
    expect(percentToBps('1.234')).toBeNull();
  });

  it('turns Kabul times into UTC and back (UTC+4:30, no daylight saving)', () => {
    expect(kabulInputToIso('2026-12-13T10:00')).toBe('2026-12-13T05:30:00Z');
    expect(kabulInputToIso('2026-06-01T02:00')).toBe('2026-05-31T21:30:00Z');
    expect(kabulInputToIso('۲۰۲۶-۱۲-۱۳T۱۰:۰۰')).toBe('2026-12-13T05:30:00Z');
    expect(kabulInputToIso('2026-02-30T10:00')).toBeNull();
    expect(kabulInputToIso('2026-12-13 10:00')).toBeNull();
    expect(isoToKabulInput('2026-12-13T05:30:00Z')).toBe('2026-12-13T10:00');
    expect(isoToKabulInput(null)).toBe('');
  });

  it('reads coordinates and distances typed by hand', () => {
    expect(parseCoordinate('34.5281')).toBe(34.5281);
    expect(parseCoordinate('۶۹٫۱۷')).toBe(69.17);
    expect(parseCoordinate('34,5')).toBeNull();
    expect(parseKm('12.5')).toBe(12.5);
    expect(parseKm('12.55')).toBeNull();
  });

  it('reads variant options as name: value pairs', () => {
    expect(parseOptions('color: black, size: L')).toEqual({ color: 'black', size: 'L' });
    expect(parseOptions('رنګ: تور، اندازه: L')).toEqual({ رنګ: 'تور', اندازه: 'L' });
    expect(parseOptions('black')).toBeNull();
    expect(parseOptions('a: 1, b: 2, c: 3, d: 4, e: 5, f: 6')).toBeNull();
    expect(optionsToText({ color: 'black', size: 'L' })).toBe('color: black, size: L');
  });

  it('link every catalogue page under its business', () => {
    expect(href.stock('ps', 'b', 's')).toBe('/ps/b/b/stores/s/stock');
    expect(href.offer('en', 'b', 's', 'o')).toBe('/en/b/b/stores/s/stock/o');
    expect(href.newProduct('fa', 'b')).toBe('/fa/b/b/products/new');
  });
});

describe('orders', () => {
  const order = (over: Partial<StoreOrder>): StoreOrder => ({ ...(fixture('vendor-order') as StoreOrder), ...over });
  const job = fixture('vendor-order-delivery') as DeliveryJob;

  it('ask managers, not staff, to cancel and settle returns', () => {
    expect(actionAbility('accept')).toBe('orders.fulfil');
    expect(actionAbility('pickup-confirm')).toBe('orders.fulfil');
    expect(actionAbility('cancel')).toBe('orders.cancel');
    expect(actionAbility('accept-return')).toBe('orders.cancel');
    expect(can('staff', actionAbility('cancel'))).toBe(false);
  });

  it('offer own drivers only for ready own-delivery orders not yet picked up', () => {
    expect(canAssign(order({}), null)).toBe(true);
    expect(canAssign(order({}), job)).toBe(true);
    expect(canAssign(order({}), { ...job, status: 'picked_up' })).toBe(false);
    expect(canAssign(order({ status: 'preparing' }), null)).toBe(false);
    expect(canAssign(order({ fulfillment_method: 'platform_delivery' }), null)).toBe(false);
  });

  it('ask TolBazar for a courier again only after a failed delivery', () => {
    const platform = order({ fulfillment_method: 'platform_delivery' });
    expect(canRedispatch(platform, { ...job, mode: 'platform', status: 'failed' })).toBe(true);
    expect(canRedispatch(platform, { ...job, mode: 'platform', status: 'offering' })).toBe(false);
    expect(canRedispatch(order({}), { ...job, status: 'failed' })).toBe(false);
  });

  it('link the delivery address to a map', () => {
    expect(mapUrl(34.54, 69.18)).toBe('https://www.openstreetmap.org/?mlat=34.540000&mlon=69.180000#map=17/34.540000/69.180000');
  });
});
