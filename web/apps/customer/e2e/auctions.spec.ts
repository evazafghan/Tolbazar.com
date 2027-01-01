import { fileURLToPath } from 'node:url';
import { expect, test } from '@playwright/test';
import { API, expectNoHorizontalOverflow, signIn } from './helpers';

/** The seeded demo auctions (DemoCatalogSeeder): two live, one scheduled. */
async function liveDemoAuction(): Promise<{ uuid: string; minimum: number }> {
  const res = await fetch(`${API}/auctions?status=live&sort=ending_soon`, { headers: { 'Accept-Language': 'en' } });
  const { data } = (await res.json()) as { data: Array<{ uuid: string; title: string; minimum_bid: { amount: number } }> };
  const a = data.find((x) => x.title.includes('smartphone')) ?? data[0]!;
  return { uuid: a.uuid, minimum: a.minimum_bid.amount };
}

test('guests browse live auctions in Pashto and are asked to sign in to bid', async ({ page }) => {
  await page.goto('/ps/auctions');
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expect(page.getByRole('heading', { level: 1, name: 'لیلامونه' })).toBeVisible();
  await expect(page.getByTestId('auction-card')).toHaveCount(2);
  await expectNoHorizontalOverflow(page);

  await page.getByRole('link', { name: 'به‌زودی' }).or(page.getByRole('link', { name: 'ژر پیلېږي' })).first().click();
  await expect(page).toHaveURL(/status=scheduled/);
  await expect(page.getByTestId('auction-card')).toHaveCount(1);

  const { uuid } = await liveDemoAuction();
  await page.goto(`/en/auctions/${uuid}`);
  await expect(page.getByText(/Ends in/)).toBeVisible(); // the countdown took over from the date
  await page.getByRole('link', { name: 'Sign in to bid' }).click();
  await expect(page).toHaveURL(new RegExp(`/en/signin\\?next=%2Fen%2Fauctions%2F${uuid}$`));
});

test('scenario 11 in the browser: a customer bids, leads, and sees the bid in history and My bids', async ({ page, browser }) => {
  const { uuid, minimum } = await liveDemoAuction();
  await signIn(page, `/en/auctions/${uuid}`);

  // Below the minimum: the API refuses with a clear message.
  await page.getByLabel('Your bid (AFN)').fill(String(minimum / 100 - 1));
  await page.getByRole('button', { name: 'Place bid' }).click();
  await expect(page.locator('main p[role=alert]')).toContainText('Bid at least the new minimum');

  await page.getByLabel('Your bid (AFN)').fill(String(minimum / 100));
  await page.getByRole('button', { name: 'Place bid' }).click();
  await expect(page.getByRole('status').filter({ hasText: 'Your bid is in' })).toBeVisible();
  await expect(page.getByText('You are the highest bidder').first()).toBeVisible();
  await expect(page.getByTestId('bid-history').getByText('You')).toBeVisible();

  // Bidding again while leading is refused.
  await page.getByLabel('Your bid (AFN)').fill(String(minimum / 100 + 500));
  await page.getByRole('button', { name: 'Place bid' }).click();
  await expect(page.locator('main p[role=alert]')).toContainText('already have the highest bid');

  await page.getByRole('button', { name: 'Watch' }).click();
  await expect(page.getByRole('button', { name: 'Watching' })).toHaveAttribute('aria-pressed', 'true');

  await page.goto('/en/my-auctions?tab=bids');
  await expect(page.getByTestId('auction-card')).toHaveCount(1);
  await expect(page.getByText(/Your highest bid/)).toBeVisible();
  await page.getByRole('link', { name: 'Watching' }).click();
  await expect(page.getByTestId('auction-card')).toHaveCount(1);

  // Another customer outbids them: the auction page says so (it showed only the new price before).
  await page.goto(`/en/auctions/${uuid}`);
  await expect(page.getByText('Outbid')).toHaveCount(0);
  const other = await (await browser.newContext()).newPage();
  await signIn(other, `/en/auctions/${uuid}`);
  await other.getByLabel('Your bid (AFN)').fill(String(minimum / 100 + 5000));
  await other.getByRole('button', { name: 'Place bid' }).click();
  await expect(other.getByText('You are the highest bidder').first()).toBeVisible();
  await other.context().close();
  await page.reload();
  await expect(page.getByText('Outbid')).toBeVisible();
  await expect(page.getByText('You are the highest bidder')).toHaveCount(0);
});

test('scenario 10 in the browser: a customer sets up a seller profile, lists an item with a photo and sends it for review', async ({ page }) => {
  await signIn(page, '/en/sell');
  await page.getByLabel('Name shown to buyers').fill('E2E Seller');
  await page.getByLabel('Province').selectOption('AF-KAB');
  await page.getByRole('button', { name: 'Save profile' }).click();

  await expect(page.getByRole('heading', { name: 'New auction' })).toBeVisible();
  await page.getByLabel('Item title').fill('E2E test camera');
  await page.getByLabel('Description').fill('Works well, small scratch on the side.');
  await page.getByLabel('Category').selectOption({ label: 'Electronics' });
  await page.getByLabel('Starting price (AFN)').fill('2000');
  await page.getByLabel('Minimum raise (AFN)').fill('100');
  await page.getByLabel('Reserve price (AFN, optional)').fill('3000');
  await page.getByRole('button', { name: 'Save draft' }).click();
  await expect(page).toHaveURL(/\/en\/sell\/[0-9a-f-]{36}$/);
  await expect(page.getByText('Draft saved')).toBeVisible();
  await expect(page.getByText(/AFN\s?3,000/)).toBeVisible(); // the seller sees their reserve

  // Sending without a photo is refused; with one it goes to review.
  await page.getByRole('button', { name: 'Send for review' }).click();
  await expect(page.locator('main p[role=alert]')).toContainText('at least one photo');
  await page.getByTestId('photo-input').setInputFiles(fileURLToPath(new URL('./fixtures/item.png', import.meta.url)));
  await expect(page.locator('img[src*="/auctions/"]')).toHaveCount(1);
  await page.getByRole('button', { name: 'Send for review' }).click();
  await expect(page.getByText('Sent for review')).toBeVisible();
  await expect(page.getByRole('button', { name: 'Send for review' })).toHaveCount(0);

  await page.goto('/en/my-auctions?tab=selling');
  await expect(page.getByTestId('auction-card')).toHaveCount(1);
  await expect(page.getByText('In review')).toBeVisible();
});
