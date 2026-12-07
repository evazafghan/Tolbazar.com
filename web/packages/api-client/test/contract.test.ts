import { readdirSync, readFileSync, existsSync } from 'node:fs';
import { resolve } from 'node:path';
import { describe, expect, it } from 'vitest';
import { z } from 'zod';
import * as s from '../src/schemas';

const dir = resolve(__dirname, '../fixtures');
const load = (name: string) => JSON.parse(readFileSync(resolve(dir, `${name}.json`), 'utf8')) as unknown;
const data = <T extends z.ZodType>(schema: T) => z.strictObject({ data: schema });

const contracts: Record<string, z.ZodType> = {
  products: s.listingPage,
  'store-products': s.listingPage,
  categories: data(z.array(s.category)),
  product: data(s.productDetail),
  store: data(s.store),
  cart: data(s.cart),
  'cart-empty': data(s.cart),
  wishlist: data(z.array(s.wishlistItem)),
  'otp-requested': data(s.otpRequested),
  problem: s.problem,
  provinces: data(z.array(s.province)),
  addresses: data(z.array(s.address)),
  quote: data(s.quote),
  order: data(s.order),
  orders: s.orderListPage,
  tracking: data(s.tracking),
};

describe('recorded API responses match the client contracts', () => {
  const locales = readdirSync(dir).filter((d) => !d.includes('.'));
  const cases = locales.flatMap((l) =>
    Object.keys(contracts)
      .filter((name) => existsSync(resolve(dir, l, `${name}.json`)))
      .map((name) => [`${l}/${name}`, name] as const),
  );

  it('has fixtures for every contract', () => {
    const recorded = new Set(cases.map(([, name]) => name));
    expect([...Object.keys(contracts)].filter((c) => !recorded.has(c))).toEqual([]);
  });

  it.each(cases)('%s', (file, name) => {
    const result = contracts[name]!.safeParse(load(file));
    expect(result.success ? [] : result.error.issues).toEqual([]);
  });

  it('records a cart with live prices and a problem with a stable code', () => {
    const cart = s.cart.parse((load('en/cart') as { data: unknown }).data);
    expect(cart.groups.length).toBe(2);
    expect(cart.subtotal.amount).toBe(cart.groups.reduce((a, g) => a + g.subtotal.amount, 0));
    expect(s.problem.parse(load('en/problem')).code).toBe('OTP_INVALID');
  });

  it('records a two-store checkout: vendor delivery with a fee and free pickup, totals adding up', () => {
    const q = s.quote.parse((load('en/quote') as { data: unknown }).data);
    expect(q.placeable).toBe(true);
    expect(q.groups.map((g) => g.fulfillment.method).sort()).toEqual(['pickup', 'vendor_delivery']);
    const sum = (k: 'subtotal' | 'delivery_fee' | 'total') => q.groups.reduce((a, g) => a + g[k].amount, 0);
    expect(q.totals.total.amount).toBe(sum('total'));
    expect(q.totals.delivery_fee.amount).toBe(sum('delivery_fee'));
    const o = s.order.parse((load('en/order') as { data: unknown }).data);
    expect(o.totals.total.amount).toBe(q.totals.total.amount);
    expect(o.vendor_orders.find((v) => v.fulfillment_method === 'pickup')?.pickup?.code).toMatch(/^\d{6}$/);
  });
});
