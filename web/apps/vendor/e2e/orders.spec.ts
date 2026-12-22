import { expect, test, type Page } from '@playwright/test';
import {
  customerPickupCode,
  expectNoHorizontalOverflow,
  freshPhone,
  newCustomer,
  OTHER_OWNER,
  OWNER,
  placeCustomerOrder,
  signInWithPassword,
  signInWithSms,
  STAFF,
  type Customer,
} from './helpers';

/*
 * Vendor website part 3 (VENDOR_WEB.md §6): real customer orders reach the first demo business (Kabul Electronics);
 * its owner takes one through own delivery to one of the business's drivers, declines one and hands one over at the
 * store with the customer's code. Staff cannot cancel; another business's owner gets 404 for these orders (rule 8).
 */
test.describe.configure({ mode: 'serial' });

let customer: Customer;
const orders = { delivery: '', declined: '', pickup: '' };
let pickup: Awaited<ReturnType<typeof placeCustomerOrder>>;
let businessId = '';
/**
 * One signed-in owner page for the owner tests: the demo owner may only get 5 SMS codes an hour (OTP_MAX_PER_PHONE_PER_HOUR),
 * shared with the other spec files.
 */
let owner: Page;
test.afterAll(async () => owner?.close());

const nav = (page: Page, name: string) => page.getByTestId('vendor-nav').getByRole('link', { name }).click();
const openOrder = async (page: Page, number: string) => {
  await nav(page, 'Orders');
  await page.getByTestId('order-row').filter({ hasText: number }).getByRole('link', { name: number }).click();
  await expect(page.getByRole('heading', { level: 1 })).toHaveText(`Order ${number}`);
};

test('customers place orders with the first demo business', async ({ request }) => {
  customer = await newCustomer(request);
  const d = await placeCustomerOrder(request, customer, { storeSlug: 'kabul-electronics', productName: 'Smartphone A15', method: 'vendor_delivery' });
  const x = await placeCustomerOrder(request, customer, { storeSlug: 'kabul-electronics-karte-se', productName: 'Phone charger 25W', method: 'pickup' });
  pickup = await placeCustomerOrder(request, customer, { storeSlug: 'kabul-electronics-karte-se', productName: 'Electric kettle', method: 'pickup', qty: 2 });
  orders.delivery = d.number;
  orders.declined = x.number;
  orders.pickup = pickup.number;
});

test('an owner accepts an own-delivery order, makes it ready and gives it to their own driver', async ({ browser, baseURL }) => {
  owner = await browser.newPage({ baseURL });
  const page = owner;
  await signInWithPassword(page, OWNER);
  await expect(page).toHaveURL(/\/en\/b\/[0-9a-f-]{36}$/);
  businessId = page.url().split('/').pop()!;
  await expect(page.getByTestId('vendor-nav').getByRole('link')).toHaveText([
    'Overview', 'Business and documents', 'Orders', 'Deliveries', 'Stores', 'Products', 'Discounts', 'Drivers', 'Ratings', 'Money', 'Team',
  ]);

  await test.step('the new order is in the list, waiting to be accepted', async () => {
    await nav(page, 'Orders');
    const row = page.getByTestId('order-row').filter({ hasText: orders.delivery });
    await expect(row).toContainText('New — accept or decline');
    await expect(row).toContainText('Own delivery');
    await expect(row).toContainText(/Accept by/);
    // Filtering by status keeps it; another status hides it
    await page.getByLabel('Status').selectOption({ label: 'Cancelled' });
    await page.getByRole('button', { name: 'Show' }).click();
    await expect(page.getByTestId('order-row').filter({ hasText: orders.delivery })).toHaveCount(0);
  });

  await test.step('accept → preparing → ready, with the address the store delivers to', async () => {
    await openOrder(page, orders.delivery);
    await expect(page.getByTestId('delivery-address')).toContainText('TEST: next to the blue mosque');
    await expect(page.getByTestId('order-item')).toContainText('Smartphone A15');
    await expect(page.getByTestId('order-history')).toContainText('New — accept or decline');
    await page.getByTestId('order-accept-form').getByRole('button', { name: 'Accept order' }).click();
    await page.getByTestId('order-preparing-form').getByRole('button', { name: 'Start preparing' }).click();
    await page.getByTestId('order-ready-form').getByRole('button', { name: 'Ready for delivery' }).click();
    await expect(page.getByTestId('order-actions')).toHaveCount(1);
    await expect(page.getByTestId('order-ready-form')).toHaveCount(0);
    await expect(page.getByTestId('order-history')).toContainText('Being prepared');
    // (The delivery job itself is opened by the outbox worker, not run by e2e/backend.sh; giving the order to a driver opens it.)
    await expect(page.getByTestId('delivery-panel')).toContainText('Add your own drivers first.');
  });

  await test.step('a driver of the business is added and gets the order', async () => {
    await nav(page, 'Drivers');
    const add = page.getByTestId('driver-add-form');
    await add.getByLabel('Name').fill('E2E driver Aziz');
    await add.getByLabel('Mobile number').fill(freshPhone());
    await add.getByLabel('Vehicle').selectOption({ label: 'Motorcycle' });
    await add.getByRole('button', { name: 'Add a driver' }).click();
    await expect(add.getByText('Driver added.')).toBeVisible();
    await expect(page.getByTestId('driver-row').filter({ hasText: 'E2E driver Aziz' })).toContainText('Active');

    await openOrder(page, orders.delivery);
    const assign = page.getByTestId('assign-driver-form');
    await assign.getByLabel('Driver').selectOption({ label: 'E2E driver Aziz · Motorcycle' });
    await assign.getByRole('button', { name: 'Give to a driver' }).click();
    await expect(page.getByTestId('delivery-courier')).toHaveText('E2E driver Aziz (your driver)');
    await expect(page.getByTestId('delivery-panel')).toContainText('Driver on the way to the store');
    await expect(page.getByTestId('assign-driver-form').getByRole('button')).toHaveText('Give to another driver');
  });

  await test.step('the delivery shows in the deliveries list; a driver on a delivery cannot be stopped', async () => {
    await nav(page, 'Deliveries');
    await expect(page.getByTestId('delivery-row').filter({ hasText: orders.delivery })).toContainText('E2E driver Aziz');
    await nav(page, 'Drivers');
    const row = page.getByTestId('driver-row').filter({ hasText: 'E2E driver Aziz' });
    await row.getByTestId('driver-status-form').getByRole('button', { name: 'Stop using' }).click();
    await expect(row.getByRole('alert')).toHaveText('This driver is delivering an order now. Try again after it is done.');
  });
});

test('an owner declines one pickup order and hands another over with the customer’s code', async ({ request }) => {
  const page = owner;

  await test.step('declining needs a reason', async () => {
    await openOrder(page, orders.declined);
    const reject = page.getByTestId('order-reject-form');
    await reject.locator('select[name=reason_code]').selectOption({ label: 'Other reason' });
    await reject.getByRole('button', { name: 'Decline order' }).click();
    await expect(reject.getByRole('alert')).toBeVisible();
    await reject.locator('select[name=reason_code]').selectOption({ label: 'Out of stock' });
    await reject.getByRole('button', { name: 'Decline order' }).click();
    await expect(page.getByText('Nothing to do on this order now.')).toBeVisible();
    await expect(page.getByTestId('order-history')).toContainText('Declined');
  });

  await test.step('ready for pickup, a wrong code is refused, the right one completes the handover', async () => {
    await openOrder(page, orders.pickup);
    await expect(page.getByTestId('delivery-panel')).toHaveCount(0);
    await page.getByTestId('order-accept-form').getByRole('button', { name: 'Accept order' }).click();
    await page.getByTestId('order-ready-for-pickup-form').getByRole('button', { name: 'Ready for the customer to collect' }).click();
    const confirm = page.getByTestId('order-pickup-confirm-form');
    const code = await customerPickupCode(request, pickup);
    const wrong = code === '000000' ? '111111' : '000000';
    await confirm.getByLabel('Customer’s pickup code').fill(wrong);
    await confirm.getByRole('button', { name: 'Confirm handover' }).click();
    await expect(confirm.getByRole('alert')).toHaveText('That code is not right. Ask the customer to read it again.');
    // Pashto digits typed on a phone keyboard are read too
    await confirm.getByLabel('Customer’s pickup code').fill(code.replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[Number(d)]!));
    await confirm.getByRole('button', { name: 'Confirm handover' }).click();
    await expect(page.getByTestId('order-history')).toContainText('Picked up');
  });
});

test('staff fulfil orders but do not cancel them or manage drivers', async ({ page }) => {
  await signInWithSms(page, STAFF);
  await expect(page).toHaveURL(/\/en\/b\/[0-9a-f-]{36}$/);
  await expect(page.getByTestId('vendor-nav').getByRole('link', { name: 'Drivers' })).toHaveCount(0);
  await openOrder(page, orders.delivery);
  // Ready own-delivery order: the only step is cancelling, which staff may not take.
  await expect(page.getByText('Your role cannot change this order. A manager or the owner can.')).toBeVisible();
  await expect(page.getByTestId('assign-driver-form')).toBeVisible();
  // Ratings yes; the team and the money no (hidden, and 404 when typed)
  await expect(page.getByTestId('vendor-nav').getByRole('link', { name: 'Ratings' })).toBeVisible();
  await expect(page.getByTestId('vendor-nav').getByRole('link', { name: /^(Team|Money)$/ })).toHaveCount(0);
  expect((await page.goto(`/en/b/${businessId}/team`))?.status()).toBe(404);
  expect((await page.goto(`/en/b/${businessId}/money`))?.status()).toBe(404);
  await page.goto(`/en/b/${businessId}/ratings`);
  await expect(page.getByTestId('rating-reply-form')).toHaveCount(0);
});

test('another business’s owner gets 404 for these orders', async ({ page }) => {
  await signInWithPassword(page, OTHER_OWNER);
  await expect(page).toHaveURL(/\/en\/b\/[0-9a-f-]{36}$/);
  const other = page.url().split('/').pop()!;
  await page.getByTestId('vendor-nav').getByRole('link', { name: 'Orders' }).click();
  await expect(page.getByTestId('order-row').filter({ hasText: orders.delivery })).toHaveCount(0);
  // The first business's order inside my business, and my session on the first business: both 404.
  expect((await page.goto(`/en/b/${other}/orders/${pickup.uuid}`))?.status()).toBe(404);
  expect((await page.goto(`/en/b/${businessId}/orders`))?.status()).toBe(404);
  for (const section of ['team', 'money', 'ratings']) expect((await page.goto(`/en/b/${businessId}/${section}`))?.status(), section).toBe(404);
});

test('orders read well on a phone, in Pashto @mobile', async ({ page }) => {
  await signInWithSms(page, STAFF, 'ps');
  await expect(page).toHaveURL(/\/ps\/b\/[0-9a-f-]{36}$/);
  const b = page.url().split('/').pop()!;
  await page.goto(`/ps/b/${b}/orders`);
  await expect(page.getByRole('heading', { level: 1 })).toHaveText('فرمایشونه');
  await expectNoHorizontalOverflow(page);
  await page.getByTestId('order-row').first().getByRole('link').first().click();
  await expect(page.getByTestId('order-item').first()).toBeVisible();
  await expectNoHorizontalOverflow(page);
});
