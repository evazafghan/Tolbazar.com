#!/usr/bin/env node
// Records real API responses into fixtures/ for contract tests (test/contract.test.ts).
// Run against a backend seeded with DemoCatalogSeeder:
//   API_URL=http://127.0.0.1:8000/api/v1 pnpm record-fixtures
// Optional: TB_CUSTOMER_TOKEN=<customer token> also records the wishlist.
// Tokens and phone numbers are never written to the fixtures.
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const out = resolve(dirname(fileURLToPath(import.meta.url)), '../fixtures');
const api = (process.env.API_URL ?? 'http://127.0.0.1:8000/api/v1').replace(/\/$/, '');
const customer = process.env.TB_CUSTOMER_TOKEN;

async function req(method, path, { locale = 'en', body, headers = {} } = {}) {
  const res = await fetch(api + path, {
    method,
    headers: { Accept: 'application/json', 'Accept-Language': locale, ...(body ? { 'Content-Type': 'application/json' } : {}), ...headers },
    body: body ? JSON.stringify(body) : undefined,
  });
  const json = res.status === 204 ? null : await res.json();
  if (!res.ok && !path.includes('otp/verify')) throw new Error(`${method} ${path}: ${res.status} ${JSON.stringify(json)}`);
  return json;
}
function save(name, data) {
  const file = resolve(out, `${name}.json`);
  mkdirSync(dirname(file), { recursive: true });
  writeFileSync(file, JSON.stringify(data, null, 2) + '\n');
  console.log('recorded', name);
}

for (const locale of ['en', 'ps']) {
  const page = await req('GET', '/products?sort=newest&per_page=12', { locale });
  save(`${locale}/products`, page);
  save(`${locale}/categories`, await req('GET', '/categories', { locale }));
  const discounted = page.data.find((l) => l.price.compare_at) ?? page.data[0];
  save(`${locale}/product`, await req('GET', `/products/${discounted.product.uuid}`, { locale }));
  save(`${locale}/store`, await req('GET', `/stores/${discounted.store.slug}`, { locale }));
  save(`${locale}/store-products`, await req('GET', `/stores/${discounted.store.slug}/products`, { locale }));
}

// Guest cart with two stores; the token itself is not saved.
const created = await req('POST', '/cart');
const h = { headers: { 'X-Cart-Token': created.cart_token } };
save('en/cart-empty', { data: created.data });
const listings = (await req('GET', '/products?per_page=60')).data.filter((l) => l.in_stock);
const stores = [...new Map(listings.map((l) => [l.store.slug, l])).values()].slice(0, 2);
for (const l of stores) await req('PUT', `/cart/items/${l.offer_uuid}`, { ...h, body: { qty: 1 } });
save('en/cart', await req('GET', '/cart', { ...h, locale: 'en' }));
await req('DELETE', '/cart/items', h);

save('en/otp-requested', await req('POST', '/auth/otp/request', { body: { phone: '0790000999' } }));
save('en/problem', await req('POST', '/auth/otp/verify', { body: { phone: '0790000998', code: '000000', device: { app: 'web_customer' } } }));

if (customer) {
  const auth = { headers: { Authorization: `Bearer ${customer}` } };
  await req('PUT', `/me/wishlist/${listings[0].offer_uuid}`, auth);
  save('en/wishlist', await req('GET', '/me/wishlist', { ...auth, locale: 'en' }));
} else {
  console.log('skipped wishlist (set TB_CUSTOMER_TOKEN)');
}
