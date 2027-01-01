import { expect, test } from '@playwright/test';
import { signIn, storeOffers } from './helpers';

// A phone in Kabul (Kart-e Char), close to the demo Pamir Grocery store, which delivers itself.
test.use({ geolocation: { latitude: 34.52, longitude: 69.15 }, permissions: ['geolocation'] });

test('guests are sent to sign in before checkout', async ({ page }) => {
  await page.goto('/en/checkout');
  await expect(page).toHaveURL(/\/en\/signin\?next=%2Fen%2Fcheckout$/);
});

test('customer checks out from two stores: store delivery and pickup, then cancels one part', async ({ page }) => {
  await signIn(page);

  // Pamir Grocery delivers (flat 50 AFN, 500 AFN minimum); Herat Bazaar is pickup only.
  const [grocery] = await storeOffers('pamir-grocery');
  const [herat] = await storeOffers('herat-bazaar');
  const qty = Math.min(Math.ceil(50000 / grocery!.price), grocery!.max ?? 999);
  // Added from the page itself, as the product pages do (same-origin BFF call with the session cookie).
  for (const [offer, q] of [[grocery!.offer, qty], [herat!.offer, 1]] as const) {
    const status = await page.evaluate(
      async ([o, n]) => (await fetch('/bff/cart/add?locale=en', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ offer: o, qty: n }) })).status,
      [offer, q] as const,
    );
    expect(status).toBe(200);
  }

  await page.goto('/en/cart');
  await page.getByRole('link', { name: 'Checkout' }).click();
  await expect(page).toHaveURL(/\/en\/checkout$/);

  // No saved address yet: the form is open. Location comes from the device.
  await page.getByLabel('Recipient name').fill('Test Customer');
  await page.getByLabel('Recipient mobile number').fill('0790000123');
  await page.getByLabel('Province').selectOption('AF-KAB');
  await page.getByLabel('Landmark and directions').fill('Behind the blue mosque, second gate');
  await page.getByRole('button', { name: 'Use my current location' }).click();
  await expect(page.getByText('Location set')).toBeVisible();
  await page.getByRole('button', { name: 'Save address' }).click();
  await expect(page.getByRole('radio', { name: /Test Customer/ })).toBeChecked();

  const stores = page.getByTestId('checkout-store');
  await expect(stores).toHaveCount(2);
  const pamir = stores.filter({ hasText: 'Pamir Grocery' });
  await expect(pamir.getByRole('radio', { name: /Store delivery/ })).toBeChecked();
  await expect(pamir).toContainText('AFN 50');
  const heratGroup = stores.filter({ hasText: 'Herat Bazaar' });
  await expect(heratGroup.getByRole('radio', { name: /Pick up at the store/ })).toBeChecked();
  await expect(heratGroup.getByRole('radio', { name: /Store delivery/ })).toBeDisabled();
  await expect(page.getByText('Cash when you receive it')).toBeVisible();
  const total = (await page.getByTestId('checkout-total').textContent())!;

  // Switching Pamir to pickup removes the delivery fee; switching back restores it. While the new
  // price is on its way (held here, as on a slow connection) the old quote must not be placeable:
  // it still has the previous method and total.
  let release!: () => void;
  const held = new Promise<void>((r) => (release = r));
  await page.route('**/bff/checkout/quote**', async (route) => {
    await held;
    await route.continue();
  });
  await pamir.getByRole('radio', { name: /Pick up at the store/ }).check();
  await expect(page.getByRole('button', { name: 'Place order' })).toBeDisabled();
  await expect(page.getByTestId('checkout-summary')).toHaveAttribute('aria-busy', 'true');
  release();
  await expect(page.getByTestId('checkout-total')).not.toHaveText(total);
  await expect(page.getByRole('button', { name: 'Place order' })).toBeEnabled();
  await page.unroute('**/bff/checkout/quote**');
  await pamir.getByRole('radio', { name: /Store delivery/ }).check();
  await expect(page.getByTestId('checkout-total')).toHaveText(total);

  await page.getByLabel('Note for the stores (optional)').fill('Please call before arriving');
  await page.getByRole('button', { name: 'Place order' }).click();
  await expect(page).toHaveURL(/\/en\/orders\/[0-9a-f-]{36}\?placed=1$/);
  await expect(page.getByText('Thank you! Your order has been placed.')).toBeVisible();
  await expect(page.getByTestId('order-total')).toHaveText(total);
  await expect(page.getByTestId('cart-count').first()).toBeHidden();

  const parts = page.getByTestId('vendor-order');
  await expect(parts).toHaveCount(2);
  const pickupPart = parts.filter({ hasText: 'Herat Bazaar' });
  await expect(pickupPart.getByTestId('pickup-code')).toHaveText(/^\d{6}$/);
  await expect(pickupPart).toContainText('Waiting for the store');

  // A second tab with the same order open: its cancel form goes stale once the first tab cancels.
  const stale = await page.context().newPage();
  await stale.goto(page.url());
  const stalePart = stale.getByTestId('vendor-order').filter({ hasText: 'Herat Bazaar' });
  await stalePart.getByRole('button', { name: 'Cancel this part' }).click();
  await stalePart.getByRole('radio', { name: 'Ordered by mistake' }).check();

  // Cancel the pickup part before the store accepts it; the delivery part stays.
  await pickupPart.getByRole('button', { name: 'Cancel this part' }).click();
  await pickupPart.getByRole('radio', { name: 'Ordered by mistake' }).check();
  await pickupPart.getByRole('button', { name: 'Cancel order' }).click();
  await expect(pickupPart.getByText('Cancelled', { exact: true }).first()).toBeVisible();
  await expect(pickupPart.getByTestId('pickup-code')).toHaveCount(0);
  await expect(parts.filter({ hasText: 'Pamir Grocery' })).toContainText('Waiting for the store');

  // The stale tab's cancel is refused. Its page refreshes to "Cancelled" (no actions left), and the reason
  // must still be shown rather than vanish with the buttons.
  await stalePart.getByRole('button', { name: 'Cancel order' }).click();
  await expect(stalePart.getByText('Cancelled', { exact: true }).first()).toBeVisible();
  await expect(stalePart.getByRole('alert')).toHaveText('This order can no longer be cancelled.');
  await stale.close();

  await page.goto('/en/orders');
  await expect(page.getByTestId('order-row')).toHaveCount(1);
  await expect(page.getByTestId('order-row')).toContainText('In progress');
});
