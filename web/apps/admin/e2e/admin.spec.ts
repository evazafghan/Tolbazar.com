import { expect, test } from '@playwright/test';
import { expectNoHorizontalOverflow, signIn, staff, STAFF_PASSWORD, totp } from './helpers';

test('sign-in needs the password and the authenticator code; a wrong code is refused', async ({ page }) => {
  await page.goto('/en/users');
  await expect(page).toHaveURL(/\/en\/signin$/);

  const pw = page.getByTestId('signin-password');
  await pw.locator('input[name=login]').fill(staff('support'));
  await pw.locator('input[name=password]').fill('wrong-password');
  await pw.locator('button[type=submit]').click();
  await expect(page.locator('main [role=alert]')).toHaveText('The login or password is wrong.');
  await expect(pw.locator('input[name=login]')).toHaveValue(staff('support')); // kept; the password is not

  await pw.locator('input[name=password]').fill(STAFF_PASSWORD);
  await pw.locator('button[type=submit]').click();
  const code = page.getByTestId('signin-code');
  await code.locator('input[name=code]').fill(totp() === '000000' ? '111111' : '000000');
  await code.locator('button[type=submit]').click();
  await expect(page.locator('main [role=alert]')).toHaveText('The code is wrong.');

  await code.locator('input[name=code]').fill(totp());
  await code.locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/en$/);
  await expect(page.getByTestId('staff-identity')).toContainText('Support');

  // The token is only in an HttpOnly cookie.
  // Production build: the __Host- prefix pins it to this host, Secure and path /.
  const cookie = (await page.context().cookies()).find((c) => c.name === '__Host-tb_admin');
  expect(cookie?.httpOnly).toBe(true);
  expect(cookie?.sameSite).toBe('Strict');
  expect(await page.evaluate(() => document.cookie)).not.toContain('tb_admin');

  await page.getByRole('button', { name: 'Sign out' }).click();
  await expect(page).toHaveURL(/\/en\/signin$/);
  await page.goto('/en');
  await expect(page).toHaveURL(/\/en\/signin$/);
});

test('navigation follows the role: a moderator sees moderation, not finance or users', async ({ page }) => {
  await signIn(page, 'moderator');
  const nav = page.locator('aside').getByTestId('admin-nav');
  for (const key of ['dashboard', 'products', 'auctions', 'ratings']) await expect(nav.locator(`[data-nav="${key}"]`)).toBeVisible();
  for (const key of ['reports', 'users', 'audit', 'vendor-payouts', 'refunds', 'businesses']) await expect(nav.locator(`[data-nav="${key}"]`)).toHaveCount(0);
  await expect(page.getByTestId('kpis')).toHaveCount(0); // no reports.view, no sales figures

  // Typing the address of a finance screen does not help: the API refuses and the page says so.
  await page.goto('/en/q/vendor-payouts');
  await expect(page.locator('main [role=alert]')).toHaveText('Your role cannot do this.');
});

test('ops reviews a business from the dashboard queue and approves it', async ({ page }) => {
  await signIn(page, 'ops');
  await expect(page.getByTestId('kpis')).toBeVisible();
  const queue = page.locator('[data-queue="businesses"]');
  await expect(queue).toContainText('1');
  await queue.getByRole('link').click();
  await expect(page).toHaveURL(/\/en\/q\/businesses\?filter=pending_review$/);

  const row = page.locator('tr', { hasText: 'Demo pending shop' });
  // Rejecting needs a reason; cancel instead.
  await row.getByTestId('action-reject').click();
  await expect(row.getByTestId('action-reject-form').locator('textarea')).toHaveAttribute('required', '');
  await row.getByRole('button', { name: 'Go back' }).click();

  await row.getByTestId('action-approve').locator('button').click();
  await expect(page.locator('tr', { hasText: 'Demo pending shop' })).toHaveCount(0);
  await page.goto('/en/q/businesses?filter=approved');
  await expect(page.locator('tr', { hasText: 'Demo pending shop' })).toContainText('Approved');

  // The queue is empty now.
  await page.goto('/en');
  await expect(page.locator('[data-queue="businesses"]')).toHaveCount(0);
});

test('support suspends and reinstates a customer, with a reason; the audit log shows it', async ({ page }) => {
  await signIn(page, 'support', 'en', 1);
  await page.locator('aside').getByTestId('admin-nav').locator('[data-nav="users"]').click();
  await page.getByRole('searchbox').fill('+93799009002');
  await page.getByRole('button', { name: 'Search' }).click();
  await page.locator('tr[data-user] a').first().click();

  await page.getByTestId('suspend-user').click();
  await page.getByTestId('suspend-user-form').locator('textarea').fill('Repeated fake orders');
  await page.getByTestId('suspend-user-form').getByRole('button', { name: 'Confirm' }).click();
  await expect(page.getByTestId('user-details')).toContainText('Suspended');

  await page.getByTestId('reinstate-user').click();
  await page.getByTestId('reinstate-user-form').locator('textarea').fill('Checked with the stores');
  await page.getByTestId('reinstate-user-form').getByRole('button', { name: 'Confirm' }).click();
  await expect(page.getByTestId('user-details')).toContainText('Active');
  // Support has no audit.view.
  await expect(page.locator('aside').getByTestId('admin-nav').locator('[data-nav="audit"]')).toHaveCount(0);
});

test('a super admin sees the audit trail and downloads the sales report', async ({ page }) => {
  await signIn(page, 'super');
  await page.goto('/en/audit?action=admin.user_');
  await expect(page.locator('tbody tr').first()).toContainText('admin.user_reinstated');
  await expect(page.locator('tbody')).toContainText('admin.user_suspended');

  await page.goto('/en/reports');
  await expect(page.getByTestId('sales-totals')).toBeVisible();
  const [download] = await Promise.all([page.waitForEvent('download'), page.getByTestId('sales-csv').click()]);
  const csv = await (await download.createReadStream()).toArray();
  expect(Buffer.concat(csv).toString('utf8').split('\n')[0]).toBe('date,store_orders,orders,cancelled,goods,completed_goods,delivery_fees,discounts,currency');

  await page.getByRole('link', { name: 'Finance' }).click();
  await expect(page.getByTestId('finance-report')).toBeVisible();
});

test('Pashto and Dari are right-to-left on a phone, without sideways scrolling @mobile', async ({ page }) => {
  await signIn(page, 'finance', 'ps');
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expectNoHorizontalOverflow(page);
  for (const path of ['/ps/reports?tab=finance', '/fa/q/vendor-payouts', '/fa/q/refunds', '/ps']) {
    await page.goto(path);
    await expect(page.locator('main h1')).toBeVisible();
    await expectNoHorizontalOverflow(page);
  }
  await page.getByTestId('nav-menu').locator('summary').click();
  await expect(page.getByTestId('nav-menu').locator('[data-nav="vendor-payouts"]')).toBeVisible();
});
