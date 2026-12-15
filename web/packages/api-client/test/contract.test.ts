import { readdirSync, readFileSync, existsSync } from 'node:fs';
import { resolve } from 'node:path';
import { describe, expect, it } from 'vitest';
import { z } from 'zod';
import * as s from '../src/schemas';
import * as a from '../src/admin';
import * as v from '../src/vendor';

const dir = resolve(__dirname, '../fixtures');
const load = (name: string) => JSON.parse(readFileSync(resolve(dir, `${name}.json`), 'utf8')) as unknown;
const data = <T extends z.ZodType>(schema: T) => z.strictObject({ data: schema });

const contracts: Record<string, z.ZodType> = {
  'vendor-me': data(v.vendorMe),
  'two-factor-challenge': data(v.twoFactorChallenge),
  'vendor-business': data(v.business),
  'vendor-businesses': data(z.array(v.business)),
  'vendor-documents': data(z.array(v.businessDocument)),
  'vendor-invitations': data(z.array(v.invitation)),
  'vendor-store': data(v.vendorStore),
  'vendor-stores': data(z.array(v.vendorStore)),
  'vendor-store-hours': data(z.array(v.storeHour)),
  'vendor-delivery-settings': data(v.deliverySettings),
  category: data(v.categoryDetail),
  'vendor-product': data(v.vendorProduct),
  'vendor-products': v.productPage,
  'vendor-offer': data(v.offer),
  'vendor-offers': v.offerPage,
  'vendor-movements': v.movementPage,
  'vendor-discounts': data(z.array(v.discount)),
  'vendor-orders': v.vendorOrderPage,
  'vendor-order': data(v.vendorOrder.required({ note: true, delivery_address: true, history: true })),
  'vendor-order-delivery': data(v.deliveryJob),
  'vendor-delivery-jobs': data(z.array(v.deliveryJob)),
  'vendor-drivers': data(z.array(v.vendorDriver)),
  'vendor-members': data(z.array(v.member)),
  'vendor-store-staff': data(z.array(v.storeStaff)),
  'vendor-statement': data(v.statement),
  'vendor-payouts': data(z.array(v.payout)),
  'vendor-ratings': v.storeRatingForVendorPage,
  'vendor-product-vehicle': data(v.vendorProduct),
  'admin-me': data(a.adminMe),
  'admin-dashboard': data(a.adminDashboard),
  'admin-sales-report': data(a.salesReport),
  'admin-finance-report': data(a.financeReport),
  'admin-users': a.adminUserPage,
  'admin-user': data(a.adminUser),
  'admin-orders': a.adminOrderPage,
  'admin-order': data(a.adminOrder),
  'admin-audit-logs': a.auditPage,
  products: s.listingPage,
  'store-products': s.listingPage,
  categories: data(z.array(s.category)),
  product: data(s.productDetail),
  'product-vehicle': data(s.productDetail),
  'product-contact': data(s.productContact),
  'auction-vehicle': data(s.auctionDetail),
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
  auctions: s.auctionPage,
  auction: data(s.auctionDetail),
  'auction-bids': data(z.array(s.auctionBid)),
  'bid-placed': data(s.bidPlaced),
  'my-auction-bids': data(z.array(s.myAuctionBid)),
  'auction-watchlist': data(z.array(s.auctionSummary)),
  'seller-profile': data(s.sellerProfile),
  seller: data(s.sellerProfile),
  'my-auction': data(s.auctionDetail),
  'my-auctions': data(z.array(s.auctionSummary)),
  'auction-transactions': data(z.array(s.auctionTransaction)),
  'auction-transactions-seller': data(z.array(s.auctionTransaction)),
  'auction-problem': s.problem,
  'stars-wallet': data(s.starsWallet),
  'star-transactions': s.starTransactionPage,
  'star-rewards': data(z.array(s.starReward)),
  'star-redemption': data(s.starRedemption),
  coupons: data(z.array(s.coupon)),
  'quote-coupon': data(s.quote),
  'stars-problem': s.problem,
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

  it('records Stars: a wallet adding up, a redemption with its coupon and a quote paid partly by it', () => {
    const w = s.starsWallet.parse((load('en/stars-wallet') as { data: unknown }).data);
    expect(w.available).toBe(w.total_earned - w.total_redeemed - w.total_expired - w.pending);
    const r = s.starRedemption.parse((load('en/star-redemption') as { data: unknown }).data);
    expect(r.coupon.code).toMatch(/^TB-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/);
    const q = s.quote.parse((load('en/quote-coupon') as { data: unknown }).data);
    expect(q.coupon?.issue).toBeNull();
    expect(q.totals.total.amount).toBe(q.totals.subtotal.amount + q.totals.delivery_fee.amount - q.totals.stars_discount.amount);
    expect(s.problem.parse(load('en/stars-problem')).code).toBe('STARS_INSUFFICIENT');
  });

  it('records ratings: opportunities, a store rating with its reply, the public summary adding up', () => {
    const opps = z.array(s.ratingOpportunity).parse((load('en/rating-opportunities') as { data: unknown }).data);
    expect(opps.map((o) => o.subject)).toEqual(['store', 'driver']);
    expect(opps[1]?.driver?.name).toBe('Wahid');
    const r = s.myRating.parse((load('en/rating') as { data: unknown }).data);
    expect(r.status).toBe('published');
    expect(r.can_edit).toBe(true);
    const mine = s.myRatingPage.parse(load('en/my-ratings'));
    expect(mine.data.map((m) => m.subject.type).sort()).toEqual(['driver', 'store']);
    const page = s.storeRatingPage.parse(load('en/store-ratings'));
    const d = page.meta.summary.distribution;
    expect(d['1'] + d['2'] + d['3'] + d['4'] + d['5']).toBe(page.meta.summary.count);
    expect(page.data[0]?.rater.name).toBe('Ahmad K.');
    expect(page.data[0]?.response?.body).toBeTruthy();
    expect(JSON.stringify(page)).not.toMatch(/\+93|phone/);
    expect(s.problem.parse(load('en/rating-problem')).code).toBe('RATING_EXISTS');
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
  it('records an auction with masked bidders, a hidden reserve and a won sale with contact details', () => {
    const a = s.auctionDetail.parse((load('en/auction') as { data: unknown }).data);
    expect(a.status).toBe('live');
    expect(a.reserve.amount).toBeUndefined();
    expect(a.minimum_bid?.amount).toBe((a.current_price?.amount ?? 0) + a.min_increment.amount);
    const bids = z.array(s.auctionBid).parse((load('en/auction-bids') as { data: unknown }).data);
    expect(bids.every((b) => /^Bidder \d+$/.test(b.bidder))).toBe(true);
    const draft = s.auctionDetail.parse((load('en/my-auction') as { data: unknown }).data);
    expect(draft.reserve.amount?.amount).toBe(150000);
    const [won] = z.array(s.auctionTransaction).parse((load('en/auction-transactions') as { data: unknown }).data);
    expect(won?.role).toBe('buyer');
    expect(won?.counterparty?.phone).toBe('+93700000000');
    expect(won?.commission).toBeUndefined();
    expect(s.problem.parse(load('en/auction-problem')).code).toBe('AUCTION_CLOSED');
  });
});
