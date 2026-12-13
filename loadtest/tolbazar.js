// TolBazar load test (Phase 14). One flow per run, at a fixed arrival rate:
//   k6 run -e FLOW=search|checkout|bid -e RATE=20 -e DURATION=30s -e DATA=loadtest.json -e SUMMARY=out.json tolbazar.js
// BASE_URL defaults to the throwaway API that loadtest/run.sh starts. DATA comes from LoadTestSeeder
// (customer tokens, offers, live auctions). Each iteration sends X-Forwarded-For with its own address,
// so per-IP limits act as they would for many separate customers (the API trusts the header only from
// TRUSTED_PROXIES, which run.sh sets to 127.0.0.1).
import http from 'k6/http';
import exec from 'k6/execution';
import { check } from 'k6';
import { Counter, Rate, Trend } from 'k6/metrics';

const FLOW = __ENV.FLOW || 'search';
const RATE = Number(__ENV.RATE || 10);
const BASE = (__ENV.BASE_URL || 'http://127.0.0.1:8003') + '/api/v1';
const data = JSON.parse(open(__ENV.DATA || 'loadtest.json'));

export const options = {
  scenarios: {
    [FLOW]: {
      executor: 'constant-arrival-rate',
      rate: RATE,
      timeUnit: '1s',
      duration: __ENV.DURATION || '30s',
      preAllocatedVUs: Math.max(10, RATE * 2),
      maxVUs: Math.max(50, RATE * 10),
    },
  },
  summaryTrendStats: ['avg', 'p(50)', 'p(95)', 'p(99)', 'max'],
  discardResponseBodies: false,
};

// "Unexpected" = anything a working system should not return here (5xx, timeouts, 401, wrong 4xx).
const unexpected = new Rate('unexpected_responses');
const lostRace = new Counter('bids_outbid_before_commit'); // BID_BELOW_MINIMUM / ALREADY_HIGHEST_BIDDER: correct refusals
const flowTime = new Trend('flow_duration', true);

const TERMS = ['', 'tea', 'phone', 'rug', 'rice', 'shirt', 'oil', 'چای', 'ګرځنده', 'قالین'];
const SORTS = ['relevance', 'price_asc', 'price_desc', 'newest'];

function ip() {
  const n = exec.scenario.iterationInTest;
  return `10.${(n >> 16) & 255}.${(n >> 8) & 255}.${n & 255}`;
}
function headers(token, extra = {}) {
  const h = { Accept: 'application/json', 'Accept-Language': 'ps-AF', 'X-Forwarded-For': ip(), ...extra };
  if (token) h.Authorization = `Bearer ${token}`;
  return { headers: h, timeout: '30s' };
}
function json(method, path, body, params) {
  params.headers['Content-Type'] = 'application/json';
  return http.request(method, BASE + path, body === null ? null : JSON.stringify(body), params);
}
function ok(res, expected, name) {
  const good = expected.includes(res.status);
  unexpected.add(!good, { step: name });
  if (!good && __ENV.DEBUG) console.warn(`${name}: ${res.status} ${String(res.body).slice(0, 300)}`);
  check(res, { [`${name} ${expected.join('/')}`]: () => good });
  return good;
}
// Customers are used in turn, so one customer's cart is never shared by two running iterations.
function customer() {
  return data.users[exec.scenario.iterationInTest % data.users.length];
}
function pick(list) {
  return list[Math.floor(Math.random() * list.length)];
}
function uuid() {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0;
    return (c === 'x' ? r : (r & 3) | 8).toString(16);
  });
}

function search() {
  const q = encodeURIComponent(pick(TERMS));
  const res = http.get(`${BASE}/products?q=${q}&sort=${pick(SORTS)}`, { ...headers(null), tags: { name: 'GET /products' } });
  ok(res, [200], 'search');
  if (res.status === 200) {
    const items = res.json('data') || [];
    if (items.length) {
      const p = pick(items);
      if (p.product) ok(http.get(`${BASE}/products/${p.product.uuid}`, { ...headers(null), tags: { name: 'GET /products/{product}' } }), [200], 'product');
    }
  }
}

function checkout() {
  const u = customer();
  const line = pick(data.offers);
  const p = headers(u.token);
  if (!ok(json('PUT', `/cart/items/${line.offer}`, { qty: 1 }, { ...p, tags: { name: 'PUT /cart/items/{offer}' } }), [200, 201], 'cart')) return;
  const cart = http.get(`${BASE}/cart`, { ...headers(u.token), tags: { name: 'GET /cart' } });
  if (!ok(cart, [200], 'cart view')) return;
  const groups = cart.json('data.groups') || [];
  // A store with a minimum order: buy enough of the item to reach it, as a customer would.
  for (const g of groups) {
    if (g.meets_min_order === false && g.items.length) {
      const item = g.items[0];
      const qty = Math.ceil(g.min_order.amount / item.unit_price.amount);
      if (!ok(json('PUT', `/cart/items/${item.offer_uuid}`, { qty }, { ...headers(u.token), tags: { name: 'PUT /cart/items/{offer}' } }), [200, 201], 'cart')) return;
    }
  }
  const stores = groups.map((g) => ({ store: g.store.uuid, method: 'pickup' }));
  const quote = json('POST', '/checkout/quote', { address_id: u.address, fulfillment: stores }, { ...headers(u.token), tags: { name: 'POST /checkout/quote' } });
  if (!ok(quote, [200], 'quote')) return;
  if (!quote.json('data.placeable')) {
    unexpected.add(true, { step: 'quote not placeable' });
    if (__ENV.DEBUG) console.warn(`quote not placeable: ${JSON.stringify(quote.json('data.issues'))}`);
    return;
  }
  const order = json('POST', '/orders', { quote_id: quote.json('data.quote_id'), payment_method: 'cod' },
    { ...headers(u.token, { 'Idempotency-Key': uuid() }), tags: { name: 'POST /orders' } });
  ok(order, [201], 'order');
}

function bid() {
  const u = customer();
  const a = pick(data.auctions);
  const detail = http.get(`${BASE}/auctions/${a}`, { ...headers(u.token), tags: { name: 'GET /auctions/{auction}' } });
  if (!ok(detail, [200], 'auction')) return;
  const min = detail.json('data.minimum_bid.amount');
  const step = detail.json('data.min_increment.amount');
  const amount = min + step * Math.floor(Math.random() * 3);
  const res = json('POST', `/auctions/${a}/bids`, { amount }, { ...headers(u.token, { 'Idempotency-Key': uuid() }), tags: { name: 'POST /auctions/{auction}/bids' } });
  // Several customers bid on the same few auctions at once: losing the race is the correct answer.
  const code = res.status === 201 ? null : res.json('code');
  if (code === 'BID_BELOW_MINIMUM' || code === 'ALREADY_HIGHEST_BIDDER') {
    lostRace.add(1);
    unexpected.add(false, { step: 'bid' });
    return;
  }
  ok(res, [201], 'bid');
}

const FLOWS = { search, checkout, bid };

export default function () {
  const t = Date.now();
  FLOWS[FLOW]();
  flowTime.add(Date.now() - t);
}

export function handleSummary(summary) {
  const out = {};
  if (__ENV.SUMMARY) out[__ENV.SUMMARY] = JSON.stringify(summary);
  out.stdout = `${FLOW} @ ${RATE}/s: ${summary.metrics.iterations ? summary.metrics.iterations.values.count : 0} flows, ` +
    `p95 request ${summary.metrics.http_req_duration ? summary.metrics.http_req_duration.values['p(95)'].toFixed(0) : '?'} ms, ` +
    `unexpected ${((summary.metrics.unexpected_responses ? summary.metrics.unexpected_responses.values.rate : 0) * 100).toFixed(2)}%\n`;
  return out;
}
