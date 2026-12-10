import { describe, expect, it, vi } from 'vitest';
import { ApiError, createApi } from '../src/index';

function fakeFetch(status: number, body: unknown) {
  return vi.fn(async () => new Response(body === null ? null : JSON.stringify(body), { status }));
}

describe('createApi', () => {
  it('sends locale, bearer and cart headers and encodes the query', async () => {
    const f = fakeFetch(200, { data: [], meta: { page: 1, per_page: 20, total: 0 } });
    const api = createApi({ baseUrl: 'https://api.test/api/v1/', locale: 'ps-AF', token: 'T', cartToken: 'C', fetch: f });
    await api.products({ q: 'چای سبز', in_stock: true, sort: 'price_asc', category: undefined });
    const [url, init] = f.mock.calls[0] as unknown as [string, RequestInit];
    expect(url).toBe('https://api.test/api/v1/products?q=%DA%86%D8%A7%DB%8C+%D8%B3%D8%A8%D8%B2&in_stock=1&sort=price_asc');
    expect(init.headers).toMatchObject({ 'Accept-Language': 'ps-AF', Authorization: 'Bearer T', 'X-Cart-Token': 'C' });
  });

  it('encodes path parameters', async () => {
    const f = fakeFetch(200, { data: {} });
    await createApi({ baseUrl: 'https://x/api/v1', locale: 'en', fetch: f }).store('a/b c');
    expect((f.mock.calls[0] as unknown as [string])[0]).toBe('https://x/api/v1/stores/a%2Fb%20c');
  });

  it('turns problem responses into ApiError with the stable code', async () => {
    const f = fakeFetch(409, { type: 't', title: 'Not enough stock', status: 409, code: 'INSUFFICIENT_STOCK', available: 2 });
    const err = await createApi({ baseUrl: 'https://x', locale: 'en', fetch: f }).setCartItem('u', 5).catch((e) => e);
    expect(err).toBeInstanceOf(ApiError);
    expect(err.code).toBe('INSUFFICIENT_STOCK');
    expect(err.problem.available).toBe(2);
  });

  it('handles 204 and non-JSON errors', async () => {
    expect(await createApi({ baseUrl: 'https://x', locale: 'en', fetch: fakeFetch(204, null) }).saveToWishlist('u')).toBeUndefined();
    const f = vi.fn(async () => new Response('<html>bad gateway</html>', { status: 502, statusText: 'Bad Gateway' }));
    const err = await createApi({ baseUrl: 'https://x', locale: 'en', fetch: f }).categories().catch((e) => e);
    expect(err.code).toBe('HTTP_502');
  });

  it('sends the Idempotency-Key when placing an order', async () => {
    const f = fakeFetch(201, { data: { uuid: 'o' } });
    const key = 'k'.repeat(16); // dummy; not a credential
    await createApi({ baseUrl: 'https://x', locale: 'en', token: 'T', fetch: f }).placeOrder({ quote_id: 'q', payment_method: 'cod' }, key);
    const [url, init] = f.mock.calls[0] as unknown as [string, RequestInit];
    expect(url).toBe('https://x/orders');
    expect(init.method).toBe('POST');
    expect(init.headers).toMatchObject({ 'Idempotency-Key': key, Authorization: 'Bearer T' });
    expect(JSON.parse(String(init.body))).toEqual({ quote_id: 'q', payment_method: 'cod' });
  });

  it('sends a bid with its Idempotency-Key and uploads auction photos as multipart', async () => {
    const f = fakeFetch(201, { data: { uuid: 'x' } });
    const api = createApi({ baseUrl: 'https://x', locale: 'en', token: 'T', fetch: f });
    const key = 'b'.repeat(16); // dummy; not a credential
    await api.placeBid('a1', 110000, key);
    let [url, init] = f.mock.calls[0] as unknown as [string, RequestInit];
    expect(url).toBe('https://x/auctions/a1/bids');
    expect(init.headers).toMatchObject({ 'Idempotency-Key': key, 'Content-Type': 'application/json' });
    expect(JSON.parse(String(init.body))).toEqual({ amount: 110000 });

    await api.addAuctionImage('a1', new Blob(['jpeg'], { type: 'image/jpeg' }), 'p.jpg');
    [url, init] = f.mock.calls[1] as unknown as [string, RequestInit];
    expect(url).toBe('https://x/me/auctions/a1/images');
    expect(init.body).toBeInstanceOf(FormData);
    expect((init.body as FormData).get('image')).toBeInstanceOf(Blob);
    expect(init.headers).not.toHaveProperty('Content-Type'); // fetch sets the multipart boundary

    await api.auctions({ status: 'ended', sort: 'newest', page: 2 });
    expect((f.mock.calls[2] as unknown as [string])[0]).toBe('https://x/auctions?status=ended&sort=newest&page=2');
  });
});
