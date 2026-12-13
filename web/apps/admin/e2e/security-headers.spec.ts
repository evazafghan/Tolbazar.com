import { expect, test } from '@playwright/test';

// The response headers the ZAP baseline scan (security/zap/rules.tsv) fails on, checked on every run.
test('the sign-in page is served with the security headers', async ({ request }) => {
  const res = await request.get('/ps/signin');
  expect(res.status()).toBe(200);
  const h = res.headers();
  expect(h['content-security-policy']).toContain("frame-ancestors 'none'");
  expect(h['x-content-type-options']).toBe('nosniff');
  expect(h['referrer-policy']).toBe('no-referrer');
  expect(h['x-robots-tag']).toBe('noindex, nofollow');
  expect(h['cross-origin-opener-policy']).toBe('same-origin');
  expect(h['cross-origin-resource-policy']).toBe('same-origin');
  expect(h['x-powered-by']).toBeUndefined();
});
