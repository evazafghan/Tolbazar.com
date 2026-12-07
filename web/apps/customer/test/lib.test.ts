import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import type { DeliveryJobStatus, VendorOrderStatus } from '@tolbazar/api-client';
import { NextRequest } from 'next/server';
import { describe, expect, it } from 'vitest';
import { sameOrigin } from '@/lib/bff';
import { href, safeNext } from '@/lib/locale';
import { trackingLive, trackingState } from '@/lib/orders';
import { alternates } from '@/lib/seo';
import { proxy } from '@/proxy';

const req = (url: string, headers: Record<string, string> = {}) => new NextRequest(url, { headers });

describe('safeNext (post-login redirect)', () => {
  it.each([
    ['/en/wishlist', '/en/wishlist'],
    ['/fa/p/0193?x=1', '/fa/p/0193?x=1'],
    ['//evil.example/ps', '/ps'],
    ['https://evil.example', '/ps'],
    ['/de/x', '/ps'],
    ['/ps/\\evil', '/ps'],
    [undefined, '/ps'],
  ])('%s -> %s', (next, expected) => {
    expect(safeNext(next, 'ps')).toBe(expected);
  });
});

describe('sameOrigin (CSRF check on BFF writes)', () => {
  it('accepts only requests from this host', () => {
    expect(sameOrigin(req('http://shop.test/bff/cart/add', { origin: 'http://shop.test', host: 'shop.test' }))).toBe(true);
    expect(sameOrigin(req('http://shop.test/bff/cart/add', { origin: 'https://evil.example', host: 'shop.test' }))).toBe(false);
    expect(sameOrigin(req('http://shop.test/bff/cart/add', { host: 'shop.test' }))).toBe(false);
    expect(sameOrigin(req('http://shop.test/bff/cart/add', { origin: 'null', host: 'shop.test' }))).toBe(false);
  });
});

describe('locale proxy', () => {
  const location = (url: string, headers: Record<string, string> = {}) => proxy(req(url, headers)).headers.get('location');

  it('leaves locale paths alone', () => {
    expect(location('http://x.test/fa/cart')).toBeNull();
  });
  it('redirects to the remembered, then negotiated, then default locale', () => {
    expect(location('http://x.test/', { cookie: 'tb_locale=fa', 'accept-language': 'en' })).toBe('http://x.test/fa');
    expect(location('http://x.test/cart?a=1', { 'accept-language': 'en-GB,en;q=0.9' })).toBe('http://x.test/en/cart?a=1');
    expect(location('http://x.test/search', { 'accept-language': 'de' })).toBe('http://x.test/ps/search');
  });
});

describe('links and SEO', () => {
  it('builds localized links and hreflang alternates', () => {
    expect(href.search('fa', { q: 'چای', page: 2, sort: undefined })).toBe('/fa/search?q=%DA%86%D8%A7%DB%8C&page=2');
    expect(href.signIn('en', '/en/wishlist')).toBe('/en/signin?next=%2Fen%2Fwishlist');
    expect(alternates('fa', '/p/1')).toEqual({
      canonical: '/fa/p/1',
      languages: { 'ps-AF': '/ps/p/1', 'fa-AF': '/fa/p/1', en: '/en/p/1', 'x-default': '/ps/p/1' },
    });
  });
});

describe('proxy matcher', () => {
  it('does not localize media served on the site origin', async () => {
    const { config } = await import('@/proxy');
    const re = new RegExp(`^${config.matcher[0]}$`);
    expect(re.test('/storage/media/products/a/b/md.webp')).toBe(false);
    expect(re.test('/cart')).toBe(true);
  });
});

describe('trackingState (customer delivery tracking)', () => {
  const vo = (status: VendorOrderStatus) => ({ uuid: 'x', status });
  const job = (status: DeliveryJobStatus) => ({ uuid: 'j', mode: 'platform' as const, status });
  it.each([
    [vo('ready'), null, 'waiting'],
    [vo('ready'), job('offering'), 'waiting'],
    [vo('ready'), job('assigned'), 'assigned'],
    [vo('out_for_delivery'), job('picked_up'), 'onTheWay'],
    [vo('delivered'), job('delivered'), 'delivered'],
    [vo('ready'), job('failed'), 'failed'],
    [vo('cancelled'), job('cancelled'), 'cancelled'],
  ] as const)('%o + %o -> %s', (vendor_order, j, expected) => {
    const state = trackingState({ vendor_order, job: j });
    expect(state).toBe(expected);
    expect(trackingLive(state)).toBe(['waiting', 'assigned', 'onTheWay'].includes(expected));
  });

  it('reads the recorded tracking response', () => {
    const recorded = JSON.parse(readFileSync(resolve(__dirname, '../../../packages/api-client/fixtures/en/tracking.json'), 'utf8'));
    expect(trackingState(recorded.data)).toBe('onTheWay');
  });
});
