import { expect, test } from '@playwright/test';

// The response headers the ZAP baseline scan (security/zap/rules.tsv) fails on, checked on every run.
test('pages are served with the security headers', async ({ request }) => {
  const res = await request.get('/ps');
  expect(res.status()).toBe(200);
  const h = res.headers();
  expect(h['content-security-policy']).toContain("frame-ancestors 'none'");
  expect(h['content-security-policy']).toContain("object-src 'none'");
  expect(h['x-content-type-options']).toBe('nosniff');
  expect(h['permissions-policy']).toContain('camera=()');
  expect(h['cross-origin-opener-policy']).toBe('same-origin');
  expect(h['cross-origin-resource-policy']).toBe('same-origin');
  expect(h['x-powered-by']).toBeUndefined();
});
