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
  // The same for the screens outside the queues (they showed "Something went wrong" before).
  for (const path of ['/en/audit', '/en/users', '/en/orders', `/en/users/${'0'.repeat(8)}-0000-7000-8000-${'0'.repeat(12)}`]) {
    await page.goto(path);
    await expect(page.locator('main [role=alert]'), path).toHaveText('Your role cannot do this.');
  }
  await page.goto('/ps/audit');
  await expect(page.locator('main [role=alert]')).toHaveText('ستاسو رول دا کار نه شي کولی.');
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

  await page.getByRole('link', { name: 'Finance', exact: true }).click();
  await expect(page.getByTestId('finance-report')).toBeVisible();
});

test('ops reviews a document, sets up a delivery zone, fee rule and category, and freezes a Stars wallet', async ({ page }) => {
  await signIn(page, 'ops', 'en', 1); // second ops sign-in: the next TOTP window

  // Documents of the (now approved) demo business: the file opens through the admin app, then a reviewer decides.
  await page.goto('/en/q/businesses?filter=approved');
  await page.locator('tr', { hasText: 'Demo pending shop' }).getByTestId('documents-link').click();
  const doc = page.locator('tr', { hasText: 'Business licence' });
  // Fetched by the page itself, so the browser sends the HttpOnly session cookie.
  const open = (url: string) =>
    page.evaluate(async (u) => {
      const r = await fetch(u);
      return { status: r.status, type: r.headers.get('content-type'), start: (await r.text()).slice(0, 8) };
    }, url);
  expect(await open((await doc.getByTestId('document-file').getAttribute('href'))!)).toEqual({ status: 200, type: 'application/pdf', start: '%PDF-1.4' });
  expect((await open('/files/business/not-a-uuid/x')).status).toBe(404);
  await doc.getByTestId('document-reject').click();
  await doc.getByTestId('document-reject-form').locator('textarea').fill('The photo is blurred');
  await doc.getByTestId('document-reject-form').getByRole('button', { name: 'Confirm' }).click();
  await expect(doc).toContainText('Rejected');
  await expect(doc).toContainText('The photo is blurred');
  await doc.getByTestId('document-approve').locator('button').click();
  await expect(doc).toContainText('Approved');

  // A delivery zone from GeoJSON, then a fee rule for it. Fees are typed in afghanis; a bad rate is refused in place.
  await page.goto('/en/q/delivery-zones');
  await page.getByTestId('create').click();
  const zf = page.getByTestId('create-form');
  await zf.locator('input[name=province_code]').fill('AF-KAB');
  await zf.locator('input[name="name.ps"]').fill('ازمويښتي سيمه');
  await zf.locator('input[name="name.fa"]').fill('منطقهٔ آزمایشی');
  await zf.locator('input[name="name.en"]').fill('E2E zone');
  await zf.locator('textarea[name=area]').fill('{"type":"Polygon","coordinates":[[[69.05,34.45],[69.30,34.45],[69.30,34.62],[69.05,34.62],[69.05,34.45]]]}');
  await zf.getByRole('button', { name: 'Save' }).click();
  const zone = page.locator('tr', { hasText: 'E2E zone' });
  await expect(zone).toContainText('Active');
  const zoneId = await zone.getAttribute('data-row');

  await page.goto('/en/q/delivery-fee-rules');
  await page.getByTestId('create').click();
  const rf = page.getByTestId('create-form');
  await rf.locator('input[name=zone]').fill(zoneId!);
  await rf.locator('input[name=base_amount]').fill('50');
  await rf.locator('input[name=per_km_amount]').fill('15.5');
  await rf.locator('input[name=platform_commission_bps]').fill('lots');
  await rf.getByRole('button', { name: 'Save' }).click();
  await expect(rf.locator('[role=alert]')).toBeVisible();
  await expect(rf.locator('input[name=platform_commission_bps]')).toHaveAttribute('aria-invalid', 'true');
  await expect(rf.locator('input[name=base_amount]')).toHaveValue('50'); // what was typed is kept
  await rf.locator('input[name=platform_commission_bps]').fill('12.5');
  await rf.getByRole('button', { name: 'Save' }).click();
  const rule = page.locator('tr', { hasText: 'E2E zone' });
  await expect(rule).toContainText('12.5%');
  await rule.getByTestId('action-deactivate').locator('button').click();
  await expect(rule).toContainText('Inactive');

  // A category, then an attribute with choices on it.
  await page.goto('/en/q/categories');
  await page.getByTestId('create').click();
  const cf = page.getByTestId('create-form');
  await cf.locator('input[name=slug]').fill('e2e-crafts');
  await cf.locator('input[name="name.ps"]').fill('ازمويښتي لاسي صنايع');
  await cf.locator('input[name="name.en"]').fill('E2E crafts');
  await cf.locator('select[name=vertical]').selectOption('handicrafts');
  await cf.getByRole('button', { name: 'Save' }).click();
  const cat = page.locator('tr', { hasText: 'e2e-crafts' });
  await expect(cat).toContainText('Handicrafts');
  await cat.getByTestId('action-add-attribute').click();
  const af = cat.getByTestId('action-add-attribute-form');
  await af.locator('input[name=code]').fill('material');
  await af.locator('input[name="name.en"]').fill('Material');
  await af.locator('select[name=type]').selectOption('select');
  await af.locator('textarea[name=options]').fill('wool | وړۍ | پشم | Wool\nsilk | ورېښم | ابریشم | Silk');
  await af.getByRole('button', { name: 'Save' }).click();
  await expect(cat.getByRole('status')).toHaveText('Done.');

  // A customer's Stars wallet (loyalty points): freeze with a reason, then unfreeze.
  await page.goto('/en/users?q=%2B93799009002');
  await page.locator('tr[data-user] a').first().click();
  const customer = page.url().split('/').at(-1)!;
  await page.goto(`/en/stars/wallet?customer=${customer}`);
  await expect(page.getByTestId('wallet-figures')).toBeVisible();
  await page.getByTestId('wallet-freeze').click();
  await page.getByTestId('wallet-freeze-form').locator('textarea').fill('Suspicious Stars activity');
  await page.getByTestId('wallet-freeze-form').getByRole('button', { name: 'Confirm' }).click();
  await expect(page.locator('main')).toContainText('Frozen');
  await expect(page.locator('main')).toContainText('Suspicious Stars activity');
  await page.getByTestId('wallet-unfreeze').locator('button').click();
  await expect(page.getByTestId('wallet-freeze')).toBeVisible();
  await page.goto('/en/stars/wallet?customer=not-an-id');
  await expect(page.locator('main [role=alert]')).toBeVisible();
});

test('finance proposes a commission rule; it waits for a second admin', async ({ page }) => {
  await signIn(page, 'finance');
  await page.goto('/en/q/commission-rules');
  await page.getByTestId('create').click();
  const f = page.getByTestId('create-form');
  await f.locator('select[name=scope]').selectOption('global');
  await f.locator('input[name=rate_bps]').fill('7.5');
  await f.locator('textarea[name=note]').fill('E2E launch rate');
  await f.getByRole('button', { name: 'Save' }).click();
  const row = page.locator('tr', { hasText: 'E2E launch rate' });
  await expect(row).toContainText('7.5%');
  await expect(row).toContainText('Pending');
  // The journal and cash screens are there for finance; operations staff do not see them.
  await page.goto('/en/q/journal');
  await expect(page.locator('main h1')).toHaveText('Finance journal');
  await page.goto('/en/q/cod-remittances');
  await expect(page.getByTestId('create')).toBeVisible();
});

test('Pashto and Dari are right-to-left on a phone, without sideways scrolling @mobile', async ({ page }) => {
  await signIn(page, 'finance', 'ps', 1); // finance signed in once on desktop already
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expectNoHorizontalOverflow(page);
  for (const path of ['/ps/reports?tab=finance', '/fa/q/vendor-payouts', '/fa/q/refunds', '/ps/q/journal', '/ps']) {
    await page.goto(path);
    await expect(page.locator('main h1')).toBeVisible();
    await expectNoHorizontalOverflow(page);
  }
  // An open create form fits a phone too.
  await page.goto('/fa/q/commission-rules');
  await page.getByTestId('create').click();
  await expect(page.getByTestId('create-form')).toBeVisible();
  await expectNoHorizontalOverflow(page);
  await page.goto('/ps');
  await page.getByTestId('nav-menu').locator('summary').click();
  await expect(page.getByTestId('nav-menu').locator('[data-nav="vendor-payouts"]')).toBeVisible();
});
