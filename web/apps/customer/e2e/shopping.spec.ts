import { expect, test } from '@playwright/test';
import { demoProduct, freshPhone, latestOtp } from './helpers';

test('guest adds to cart, changes quantity and empties the cart', async ({ page }) => {
  const p = await demoProduct('en');
  await page.goto(`/en/p/${p.uuid}`);
  await page.getByRole('button', { name: 'Add to cart' }).first().click();
  await expect(page.getByRole('button', { name: 'Added to cart' }).first()).toBeVisible();
  await expect(page.getByTestId('cart-count').first()).toHaveText('1');

  await page.goto('/en/cart');
  const line = page.getByTestId('cart-line');
  await expect(line).toHaveCount(1);
  await expect(line).toContainText(p.name);
  await line.getByRole('button', { name: 'Increase quantity' }).click();
  await expect(line.locator('output')).toHaveText('2');
  // Minimum order for Pamir Grocery is 500 AFN, so a hint is shown until it is met.
  await expect(page.getByText(/more to reach this store's minimum order/)).toBeVisible();
  await expect(page.getByRole('button', { name: 'Checkout' })).toBeDisabled();

  await line.getByRole('button', { name: 'Decrease quantity' }).click();
  await expect(line.locator('output')).toHaveText('1');
  await line.getByRole('button', { name: 'Remove' }).click();
  await expect(page.getByText('Your cart is empty.')).toBeVisible();
});

test('signing in keeps the guest cart and enables the wishlist', async ({ page }) => {
  const p = await demoProduct('en');
  await page.goto(`/en/p/${p.uuid}`);
  await page.getByRole('button', { name: 'Add to cart' }).first().click();
  await expect(page.getByTestId('cart-count').first()).toHaveText('1');

  // Saving needs an account: the guest is sent to sign in and brought back.
  await page.getByRole('button', { name: 'Save to wishlist' }).click();
  await expect(page).toHaveURL(/\/en\/signin\?next=/);

  const phone = freshPhone();
  await page.getByLabel('Mobile number').fill(phone);
  await page.getByRole('button', { name: 'Send code' }).click();
  await expect(page.getByLabel('Verification code')).toBeVisible();
  const code = latestOtp(phone);
  const wrong = code.slice(0, 5) + String((Number(code[5]) + 1) % 10);
  await page.getByLabel('Verification code').fill(wrong);
  await page.getByRole('button', { name: 'Verify and sign in' }).click();
  await expect(page.getByText('That code is not correct.')).toBeVisible();
  await page.getByLabel('Verification code').fill(code);
  await page.getByRole('button', { name: 'Verify and sign in' }).click();
  await expect(page).toHaveURL(new RegExp(`/en/p/${p.uuid}$`));

  // The guest cart was merged into the new account's cart.
  await expect(page.getByTestId('cart-count').first()).toHaveText('1');
  const cookies = await page.context().cookies();
  // Production builds use __Host- prefixed, Secure cookies.
  expect(cookies.find((c) => c.name.endsWith('tb_session'))).toMatchObject({ httpOnly: true, sameSite: 'Lax', path: '/' });
  expect(cookies.find((c) => c.name.endsWith('tb_cart'))).toBeUndefined();

  await page.getByRole('button', { name: 'Save to wishlist' }).click();
  await expect(page.getByRole('button', { name: 'Remove from wishlist' })).toBeVisible();
  await page.goto('/en/wishlist');
  await expect(page.getByTestId('wishlist-item')).toHaveCount(1);
  await expect(page.getByTestId('wishlist-item')).toContainText(p.name);

  await page.goto('/en/account');
  await page.getByRole('button', { name: 'Sign out' }).click();
  await expect(page).toHaveURL(/\/en$/);
  await page.goto('/en/wishlist');
  await expect(page.getByText('Sign in to save products')).toBeVisible();
});

test('BFF refuses cross-site writes and never exposes tokens', async ({ page, request }) => {
  const p = await demoProduct('en');
  const res = await request.post('/bff/cart/add?locale=en', { data: { offer: p.offer, qty: 1 }, headers: { Origin: 'https://evil.example' } });
  expect(res.status()).toBe(403);
  expect((await res.json()).code).toBe('ORIGIN_MISMATCH');

  await page.goto('/en');
  const visible = await page.evaluate(() => document.cookie);
  expect(visible).not.toMatch(/tb_session|tb_cart=/);
});
