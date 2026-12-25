import { expect, test } from '@playwright/test';
import { DEMO_STARS_PHONE, expectNoHorizontalOverflow, signIn, storeOffers } from './helpers';

/*
 * Phase 11 in the browser (STARS_ENGINE.md): scenario 17. The seeded DEMO customer holds 150 Stars;
 * the DEMO rewards are not the owner's reward economics.
 */
test('scenario 17 in the browser: redeem Stars for a coupon and pay part of an order with it', async ({ page }) => {
  await signIn(page, '/en/stars', DEMO_STARS_PHONE);
  await expect(page.getByRole('heading', { level: 1, name: 'TolBazar Stars' })).toBeVisible();
  await expect(page.getByTestId('stars-available')).toHaveText('150');
  const rewards = page.getByTestId('star-reward');
  await expect(rewards).toHaveCount(3);
  await expect(rewards.filter({ hasText: '300 AFN off' })).toContainText('100 more Stars needed');
  await expect(rewards.filter({ hasText: '50 AFN off' })).toContainText('All gone');
  await expect(page.getByTestId('stars-history')).toContainText('Added by TolBazar');

  await rewards.filter({ hasText: '100 AFN off' }).getByRole('button', { name: 'Redeem' }).click();
  await expect(page.getByRole('status').filter({ hasText: 'Your coupon is ready' })).toBeVisible();
  await expect(page.getByTestId('stars-available')).toHaveText('50');
  // Still shown once the page has refreshed to the new balance (50 < 100: this reward now says "50 more Stars needed")
  const reward = rewards.filter({ hasText: '100 AFN off' });
  await expect(reward).toContainText('50 more Stars needed');
  await expect(reward.getByRole('status')).toContainText('Your coupon is ready');
  const coupon = page.getByTestId('coupon');
  await expect(coupon).toHaveCount(1);
  await expect(coupon).toContainText('Ready to use');
  const code = (await coupon.locator('bdi').first().textContent())!;
  expect(code).toMatch(/^TB-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/);

  // A pickup order of at least the coupon's 500 AFN minimum.
  const [item] = await storeOffers('herat-bazaar');
  const qty = Math.ceil(60000 / item!.price);
  const status = await page.evaluate(
    async ([o, n]) => (await fetch('/bff/cart/add?locale=en', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ offer: o, qty: n }) })).status,
    [item!.offer, qty] as const,
  );
  expect(status).toBe(200);
  await page.goto('/en/checkout');
  await page.getByRole('radio', { name: "No address: I'll pick up" }).check();
  const total = (await page.getByTestId('checkout-total').textContent())!;
  const coupons = page.getByTestId('checkout-coupons');
  await expect(coupons.getByRole('radio', { name: 'No coupon' })).toBeChecked();
  await coupons.getByRole('radio', { name: /100 AFN off/ }).check();
  await expect(page.getByTestId('checkout-stars-discount')).toContainText('AFN 100');
  await expect(page.getByTestId('checkout-total')).not.toHaveText(total);
  const discounted = (await page.getByTestId('checkout-total').textContent())!;
  await expectNoHorizontalOverflow(page);

  await page.getByRole('button', { name: 'Place order' }).click();
  await expect(page).toHaveURL(/\/en\/orders\/[0-9a-f-]{36}\?placed=1$/);
  await expect(page.getByTestId('order-total')).toHaveText(discounted);
  await expect(page.getByTestId('vendor-order')).toContainText('Stars coupon');

  await page.goto('/en/stars');
  await expect(page.getByTestId('coupon')).toContainText('Used');
});

test('the Stars page reads right to left in Dari without overflow at phone width', async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 800 });
  await signIn(page, '/fa/stars');
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expect(page.getByRole('heading', { level: 1, name: 'ستاره‌های تول بازار' })).toBeVisible();
  await expect(page.getByTestId('stars-available')).toHaveText('۰');
  await expect(page.getByTestId('star-reward')).toHaveCount(3);
  await expectNoHorizontalOverflow(page);
});
