import { expect, test, type Page } from '@playwright/test';
import { expectNoHorizontalOverflow, kabulLocal, OTHER_OWNER, OWNER, signInWithPassword, signInWithSms, solidPng, STAFF } from './helpers';

/*
 * Vendor website part 2 (VENDOR_WEB.md §6): a store opened step by step, a product taken to review with a photo and
 * a variant, its price and stock in the store, a discount, and other businesses' records answering 404 (rule 8).
 */
test.describe.configure({ mode: 'serial' });

const run = String(Date.now()).slice(-6);
/** One store and one product of the second demo business: the first owner must never reach them. */
const foreign = { store: '', product: '' };

const businessId = (page: Page) => page.url().match(/\/b\/([0-9a-f-]{36})/)![1]!;
const nav = (page: Page, name: string) => page.getByTestId('vendor-nav').getByRole('link', { name }).click();

test('another business’s stores and products are noted for the isolation checks', async ({ page }) => {
  await signInWithPassword(page, OTHER_OWNER);
  await expect(page).toHaveURL(/\/en\/b\/[0-9a-f-]{36}$/);
  await nav(page, 'Stores');
  foreign.store = (await page.getByTestId('store-row').first().getByRole('link').first().getAttribute('href'))!.split('/').pop()!;
  await nav(page, 'Products');
  foreign.product = (await page.getByTestId('product-row').first().getByRole('link').first().getAttribute('href'))!.split('/').pop()!;
  expect(foreign.store).toMatch(/^[0-9a-f-]{36}$/);
  expect(foreign.product).toMatch(/^[0-9a-f-]{36}$/);
});

test('an owner opens a store, lists a product, stocks it, discounts it, and cannot reach another business', async ({ page, context }) => {
  await signInWithPassword(page, OWNER);
  await expect(page).toHaveURL(/\/en\/b\/[0-9a-f-]{36}$/);
  const b = businessId(page);
  await expect(page.getByTestId('vendor-nav').getByRole('link')).toHaveText(['Overview', 'Business and documents', 'Orders', 'Deliveries', 'Stores', 'Products', 'Discounts', 'Drivers', 'Ratings', 'Money', 'Team']);

  await test.step('a new store opens only once it has hours', async () => {
    await nav(page, 'Stores');
    // Only the section I am in is marked current (not the overview above it)
    await expect(page.getByTestId('vendor-nav').locator('[aria-current=page]')).toHaveText(['Stores']);
    const form = page.getByTestId('store-create-form');
    await form.getByLabel('English').first().fill(`E2E branch ${run}`);
    await form.getByLabel('Web address').fill(`e2e-branch-${run}`);
    await form.getByLabel('Mobile number').fill('0791234567');
    await form.getByLabel('Province').selectOption({ label: 'Kabul' });
    await form.locator('input[name=address_text]').fill('Shahr-e Naw, street 4');
    await form.getByLabel('Latitude').fill('34.5281');
    await form.getByLabel('Longitude').fill('69.1723');
    await form.getByRole('button', { name: 'Create store' }).click();
    await expect(page).toHaveURL(new RegExp(`/en/b/${b}/stores/[0-9a-f-]{36}$`));
    await expect(page.getByRole('heading', { level: 1 })).toHaveText(`E2E branch ${run}`);
    await expect(page.getByText('Not open yet')).toBeVisible();

    const open = page.getByTestId('store-open-form');
    await open.getByRole('button', { name: 'Open the store' }).click();
    await expect(open.getByText('Still needed: opening hours for all seven days.')).toBeVisible();

    const hours = page.getByTestId('hours-form');
    await expect(hours.getByTestId('hours-row')).toHaveCount(7);
    await hours.getByTestId('hours-row').nth(6).getByLabel('Closed').check(); // Friday
    await hours.getByRole('button', { name: 'Save opening hours' }).click();
    await expect(hours.getByText('Saved.')).toBeVisible();

    await page.getByTestId('store-open-form').getByRole('button', { name: 'Open the store' }).click();
    await expect(page.getByTestId('store-pause-form')).toBeVisible();
    await expect(page.getByText('Customers can see and order from this store.')).toBeVisible();
  });

  await test.step('own delivery is set in afghanis and read back', async () => {
    const d = page.getByTestId('delivery-form');
    await d.getByLabel('We deliver orders ourselves').check();
    await d.locator('input[name=flat_fee_amount]').fill('۱۰۰'); // Dari digits are read
    await d.getByLabel('Furthest distance (km)').fill('8');
    await d.getByLabel('Delivery time from (minutes)').fill('30');
    await d.getByLabel('Delivery time up to (minutes)').fill('90');
    await d.getByRole('button', { name: 'Save' }).click();
    await expect(d.getByText('Saved.')).toBeVisible();
    await page.reload();
    await expect(page.getByTestId('delivery-form').locator('input[name=flat_fee_amount]')).toHaveValue('100');
    await expect(page.getByText(/How customers get orders: .*Own delivery/)).toBeVisible();
  });
  const store = page.url().split('/').pop()!;

  await test.step('a product goes to review with a photo and a second variant', async () => {
    await nav(page, 'Products');
    await page.getByTestId('new-product').click();
    await page.getByLabel('Category').selectOption({ index: 1 });
    await page.getByRole('button', { name: 'Continue' }).click();
    const form = page.getByTestId('product-create-form');
    await form.getByLabel('English').first().fill(`E2E kettle ${run}`);
    await form.getByLabel('Stock code (SKU)').fill(`E2E-K-${run}`);
    await form.getByRole('button', { name: 'Create product' }).click();
    await expect(page).toHaveURL(new RegExp(`/en/b/${b}/products/[0-9a-f-]{36}$`));
    await expect(page.getByText('Draft', { exact: true })).toBeVisible();

    const submit = page.getByTestId('product-submit-form');
    await submit.getByRole('button', { name: 'Send for review' }).click();
    await expect(submit.getByText('Still needed: at least one photo.')).toBeVisible();

    const img = page.getByTestId('image-form');
    await img.locator('input[name=image]').setInputFiles({ name: 'kettle.png', mimeType: 'image/png', buffer: solidPng() });
    await img.getByRole('button', { name: 'Add photo' }).click();
    await expect(page.getByTestId('product-image')).toHaveCount(1);
    // The photo loads from the media origin the CSP allows
    await expect.poll(() => page.getByTestId('product-image').locator('img').evaluate((i: HTMLImageElement) => i.naturalWidth)).toBeGreaterThan(0);

    const v = page.getByTestId('variant-form');
    await v.getByLabel('Options').fill('colour: white');
    await v.getByLabel('Stock code (SKU)').fill(`E2E-K-${run}-W`);
    await v.getByRole('button', { name: 'Add variant' }).click();
    await expect(page.getByTestId('variant-row')).toHaveCount(2);
    await v.getByLabel('Options').fill('white');
    await v.getByRole('button', { name: 'Add variant' }).click();
    await expect(v.getByRole('alert')).toContainText('name: value pairs');

    await page.getByTestId('product-submit-form').getByRole('button', { name: 'Send for review' }).click();
    await expect(page.getByText('Waiting for review').first()).toBeVisible();
    await expect(page.getByTestId('product-details-form')).toHaveCount(0); // locked while reviewed
  });

  await test.step('the store sells it: price in afghanis, stock moves, a stale count is refused', async () => {
    await page.goto(`/en/b/${b}/stores/${store}/stock`);
    const add = page.getByTestId('offer-create-form');
    await add.locator('select[name=variant_uuid]').selectOption({ label: `E2E kettle ${run} — E2E-K-${run}` });
    await add.locator('input[name=price_amount]').fill('1,250.50');
    await add.getByLabel('How many you have now').fill('5');
    await add.getByRole('button', { name: 'Add to the store' }).click();
    const row = page.getByTestId('offer-row').filter({ hasText: `E2E kettle ${run}` });
    await expect(row).toContainText('5');
    await row.getByRole('link', { name: 'Price and stock' }).click();
    await expect(page.getByTestId('on-hand')).toHaveText('5');

    const move = page.getByTestId('stock-move-form');
    await move.getByLabel('What happened').selectOption('damage');
    await move.getByLabel('How many').fill('2');
    await move.getByRole('button', { name: 'Save movement' }).click();
    await expect(move.getByRole('alert')).toContainText('Give a reason');
    await move.getByLabel('Reason').fill('Dropped in transit');
    await move.getByRole('button', { name: 'Save movement' }).click();
    await expect(page.getByTestId('on-hand')).toHaveText('3');
    await expect(page.getByTestId('movement-row').first()).toContainText('Dropped in transit');

    // A count typed on a page that is now out of date (stock changed in another tab) is refused, not applied.
    const other = await context.newPage();
    await other.goto(page.url());
    const otherMove = other.getByTestId('stock-move-form');
    await otherMove.getByLabel('How many').fill('4');
    await otherMove.getByRole('button', { name: 'Save movement' }).click();
    await expect(other.getByTestId('on-hand')).toHaveText('7');
    await other.close();
    const count = page.getByTestId('stock-count-form');
    await count.getByLabel('Total counted').fill('10');
    await count.getByRole('button', { name: 'Save count' }).click();
    await expect(count.getByRole('alert')).toContainText('The stock changed while you were counting');
    await page.reload();
    await expect(page.getByTestId('on-hand')).toHaveText('7');
    await page.getByTestId('stock-count-form').getByLabel('Total counted').fill('10');
    await page.getByTestId('stock-count-form').getByRole('button', { name: 'Save count' }).click();
    await expect(page.getByTestId('on-hand')).toHaveText('10');

    const offer = page.getByTestId('offer-form');
    await expect(offer.locator('input[name=price_amount]')).toHaveValue('1250.50');
    await offer.getByLabel('Price before (crossed out)').fill('1000');
    await offer.getByRole('button', { name: 'Save' }).click();
    await expect(offer.getByRole('alert')).toContainText('must be higher than the price');
  });

  await test.step('a discount on the product, then removed', async () => {
    await nav(page, 'Discounts');
    const form = page.getByTestId('discount-create-form');
    await form.getByLabel('English').first().fill(`E2E sale ${run}`);
    await form.getByLabel('Applies to').selectOption({ label: `E2E kettle ${run}` });
    await form.getByLabel('How much').fill('12.5');
    await form.getByLabel('Starts').fill(kabulLocal(-5));
    await form.getByLabel('Ends').fill(kabulLocal(-10));
    await form.getByRole('button', { name: 'Create discount' }).click();
    await expect(form.getByRole('alert')).toContainText('The end must be after the start');
    await form.getByLabel('Ends').fill(kabulLocal(60 * 24));
    await form.getByRole('button', { name: 'Create discount' }).click();
    const row = page.getByTestId('discount-row').filter({ hasText: `E2E sale ${run}` });
    await expect(row).toContainText('12.5%');
    await expect(row).toContainText(`Product: E2E kettle ${run}`);
    await row.getByText('Change').click();
    await row.getByRole('button', { name: 'Remove' }).click();
    await expect(page.getByTestId('discount-row').filter({ hasText: `E2E sale ${run}` })).toHaveCount(0);
  });

  await test.step('another business’s store, stock and product answer 404 inside my business', async () => {
    for (const path of [`/en/b/${b}/stores/${foreign.store}`, `/en/b/${b}/stores/${foreign.store}/stock`, `/en/b/${b}/products/${foreign.product}`]) {
      const res = await page.goto(path);
      expect(res?.status(), path).toBe(404);
    }
  });
});

test('staff see stock and products but cannot change them', async ({ page }) => {
  await signInWithSms(page, STAFF);
  await expect(page).toHaveURL(/\/en\/b\/[0-9a-f-]{36}$/);
  await nav(page, 'Stores');
  await expect(page.getByTestId('store-create-form')).toHaveCount(0);
  await page.getByTestId('store-row').first().getByRole('link').first().click();
  await expect(page.getByTestId('hours-form')).toHaveCount(0);
  await expect(page.getByTestId('store-details-form')).toHaveCount(0);
  await page.getByRole('link', { name: 'Stock and prices' }).first().click();
  await expect(page.getByTestId('offer-create-form')).toHaveCount(0);
  await nav(page, 'Products');
  await expect(page.getByTestId('new-product')).toHaveCount(0);
  await page.getByTestId('product-row').first().getByRole('link').first().click();
  await expect(page.getByTestId('image-form')).toHaveCount(0);
  await expect(page.getByTestId('product-submit-form')).toHaveCount(0);
  await nav(page, 'Discounts');
  await expect(page.getByTestId('discount-create-form')).toHaveCount(0);
});

test('store, stock, product and discount pages fit a phone in Pashto @mobile', async ({ page }) => {
  await signInWithPassword(page, OWNER, 'ps');
  await expect(page).toHaveURL(/\/ps\/b\/[0-9a-f-]{36}$/);
  const b = businessId(page);
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await page.goto(`/ps/b/${b}/stores`);
  await expectNoHorizontalOverflow(page);
  const store = (await page.getByTestId('store-row').first().getByRole('link').first().getAttribute('href'))!;
  for (const path of [store, `${store}/stock`, `/ps/b/${b}/products`, `/ps/b/${b}/products/new`, `/ps/b/${b}/discounts`]) {
    await page.goto(path);
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    await expectNoHorizontalOverflow(page);
  }
});
