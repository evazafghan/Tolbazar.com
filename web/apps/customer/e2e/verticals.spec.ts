import { expect, test } from '@playwright/test';
import { expectNoHorizontalOverflow, signIn } from './helpers';

/*
 * Phase 12 verticals in the browser (RATING_SYSTEM.md Part B), on the DEMO listings: vehicles and
 * property are enquiry-only (store phone after sign-in, no cart); handicrafts are sold as usual.
 */
test('vehicle filters, details and the store phone instead of a cart', async ({ page }) => {
  await page.goto('/en/search?category=vehicles');
  const filters = page.getByTestId('vehicle-filters');
  await expect(filters).toBeVisible();
  await filters.getByLabel('Make').fill('toyota');
  await filters.getByLabel('Year from').fill('2010');
  await page.getByRole('button', { name: 'Apply' }).click();
  await expect(page).toHaveURL(/make=toyota/);
  await page.getByRole('link', { name: /Toyota Corolla 2015/ }).first().click();

  const details = page.getByTestId('vertical-details');
  await expect(details.getByRole('heading', { name: 'Vehicle details' })).toBeVisible();
  await expect(details).toContainText('Corolla');
  await expect(details).toContainText('Automatic');
  await expect(details).toContainText('120,000 km');
  await expect(page.getByRole('button', { name: 'Add to cart' })).toHaveCount(0);
  await expectNoHorizontalOverflow(page);

  // A visitor signs in first; then the store's number is a phone link.
  const product = new URL(page.url()).pathname;
  await page.getByRole('button', { name: 'Show the store phone number' }).click();
  await expect(page).toHaveURL(/\/en\/signin\?next=/);
  await signIn(page, product);
  await page.getByRole('button', { name: 'Show the store phone number' }).click();
  const call = page.getByRole('link', { name: /Call Kabul Motors/ });
  await expect(call).toHaveAttribute('href', /^tel:\+93/);
});

test('property filters and details, in Pashto without overflow', async ({ page }) => {
  await page.goto('/en/search?category=real-estate&purpose=rent&rooms_min=3');
  await expect(page.getByTestId('property-filters')).toBeVisible();
  await page.getByRole('link', { name: /Flat for rent in Karte Char/ }).first().click();
  const details = page.getByTestId('vertical-details');
  await expect(details.getByRole('heading', { name: 'Property details' })).toBeVisible();
  await expect(details).toContainText('Rent');
  await expect(details).toContainText('120 m²');
  await expect(details).toContainText('Solar power');

  await page.goto(page.url().replace('/en/', '/ps/'));
  await expect(page.getByTestId('vertical-details').getByRole('heading', { name: 'د ملکیت جزئیات' })).toBeVisible();
  await expectNoHorizontalOverflow(page);

  await page.goto('/en/search?category=real-estate&purpose=sale');
  await expect(page.getByRole('link', { name: /Flat for rent/ })).toHaveCount(0);
});

test('a handicraft shows its details and is still bought through the cart', async ({ page }) => {
  await page.goto('/en/search?q=rug');
  await page.getByRole('link', { name: /Hand-woven rug/ }).first().click();
  const details = page.getByTestId('vertical-details');
  await expect(details.getByRole('heading', { name: 'Handicraft details' })).toBeVisible();
  await expect(details).toContainText('wool');
  await expect(details).toContainText('Made by hand');
  await expect(page.getByRole('button', { name: 'Add to cart' }).first()).toBeVisible();
  await expect(page.getByTestId('contact-store')).toHaveCount(0);
});
