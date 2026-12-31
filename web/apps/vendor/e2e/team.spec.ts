import { expect, test, type Page } from '@playwright/test';
import { expectNoHorizontalOverflow, freshPhone, OTHER_OWNER, signInWithPassword, signInWithSms } from './helpers';

/*
 * Vendor website part 3b (VENDOR_WEB.md §6), with the second demo business (Herat Bazaar): its owner invites a new
 * staff member, who accepts and is given a role at the store; the money and ratings pages; and a handicraft product
 * with its details. The first owner's sign-ins are used up by the other spec files (5 SMS codes an hour), so this
 * file uses the second owner, once per test.
 */
test.describe.configure({ mode: 'serial' });

const run = String(Date.now()).slice(-6);
const staffPhone = freshPhone();
/** How the API shows that number (E.164). */
const shown = `+93${staffPhone.slice(1)}`;
let business = '';

const nav = (page: Page, name: string) => page.getByTestId('vendor-nav').getByRole('link', { name, exact: true }).click();

test('an owner invites staff, who accept, get a store role and are removed again; money and ratings read well', async ({ page, browser }) => {
  await signInWithPassword(page, OTHER_OWNER);
  await expect(page).toHaveURL(/\/en\/b\/[0-9a-f-]{36}$/);
  business = page.url().split('/').pop()!;

  await test.step('the owner invites a new staff member; the same number twice is refused', async () => {
    await nav(page, 'Team');
    await expect(page.getByRole('heading', { name: 'Team', level: 1 })).toBeVisible();
    await expect(page.getByTestId('member-row').filter({ hasText: '(you)' })).toContainText('Owner');
    const invite = page.getByTestId('member-invite-form');
    await invite.locator('input[name=phone]').fill(staffPhone);
    await invite.locator('select[name=role]').selectOption('staff');
    await invite.getByRole('button', { name: 'Send invitation' }).click();
    await expect(invite.getByText('Invitation sent.')).toBeVisible();
    await expect(page.getByTestId('member-row').filter({ hasText: 'Invited — not accepted yet' })).toHaveCount(1);
    await invite.locator('input[name=phone]').fill(staffPhone);
    await invite.getByRole('button', { name: 'Send invitation' }).click();
    await expect(invite.getByRole('alert')).toHaveText('This number is already in the team or invited.');
  });

  await test.step('the invited person signs in, accepts and sees ratings but not the team or the money', async () => {
    const context = await browser.newContext();
    const staff = await context.newPage();
    await signInWithSms(staff, staffPhone);
    await expect(staff.getByTestId('invitations')).toContainText('Herat Bazaar');
    await staff.getByTestId('invitations').getByRole('button', { name: 'Accept' }).click();
    await expect(staff).toHaveURL(new RegExp(`/en/b/${business}$`));
    await expect(staff.getByTestId('vendor-nav').getByRole('link', { name: 'Ratings' })).toBeVisible();
    await expect(staff.getByTestId('vendor-nav').getByRole('link', { name: /^(Team|Money|Drivers)$/ })).toHaveCount(0);
    expect((await staff.goto(`/en/b/${business}/team`))?.status()).toBe(404);
    expect((await staff.goto(`/en/b/${business}/money`))?.status()).toBe(404);
    await staff.goto(`/en/b/${business}/ratings`);
    await expect(staff.getByText('No ratings yet.')).toBeVisible();
    await context.close();
  });

  await test.step('the owner gives the new member a role at the store, then takes it away', async () => {
    await page.reload();
    await expect(page.getByTestId('member-row').filter({ hasText: 'Invited — not accepted yet' })).toHaveCount(0);
    await nav(page, 'Stores');
    await page.getByTestId('store-row').first().getByRole('link').first().click();
    const assign = page.getByTestId('store-staff-form');
    await assign.locator('select[name=member]').selectOption({ label: `${shown} (Staff)` });
    await assign.locator('select[name=role]').selectOption('cashier');
    await assign.getByRole('button', { name: 'Assign' }).click();
    const row = page.getByTestId('store-staff-row').filter({ hasText: shown });
    await expect(row).toContainText('Cashier');
    await row.getByRole('button', { name: 'Remove from this store' }).click();
    await expect(page.getByTestId('store-staff-row').filter({ hasText: shown })).toHaveCount(0);
  });

  await test.step('the owner removes the member from the business', async () => {
    await nav(page, 'Team');
    const row = page.getByTestId('member-row').filter({ hasText: shown });
    await expect(row).toContainText('Active');
    await row.getByRole('button', { name: 'Remove from the business' }).click();
    await expect(page.getByTestId('member-row').filter({ hasText: shown })).toHaveCount(0);
  });

  await test.step('money: the ledger’s amounts, and nothing to ask for before a sale has settled', async () => {
    await nav(page, 'Money');
    await expect(page.getByTestId('money-available')).toContainText('0');
    await expect(page.getByText('Nothing is available to pay out right now.')).toBeVisible();
    await expect(page.getByTestId('payout-form')).toHaveCount(0);
    await expect(page.getByText('No payouts yet.')).toBeVisible();
  });

  await test.step('ratings: feedback from customers, never Stars', async () => {
    await nav(page, 'Ratings');
    await expect(page.getByText('This is feedback, not Stars.')).toBeVisible();
    await expect(page.getByText('No ratings yet.')).toBeVisible();
  });

  await test.step('a handicraft product asks for its details and keeps them', async () => {
    await nav(page, 'Products');
    await page.getByTestId('new-product').click();
    await page.getByLabel('Category').selectOption('handicrafts');
    await page.getByRole('button', { name: 'Continue' }).click();
    const form = page.getByTestId('product-create-form');
    await expect(form.getByTestId('vertical-fields')).toContainText('Handicraft details');
    await form.getByLabel('English').first().fill(`E2E rug ${run}`);
    await form.locator('input[name="details.materials"]').fill('wool، natural dyes');
    await form.locator('select[name="details.origin_province"]').selectOption({ label: 'Herat' });
    // Not confirmed as handmade: the API refuses, naming the box
    await form.getByRole('button', { name: 'Create product' }).click();
    await expect(form.getByRole('alert')).toBeVisible();
    await expect(page).toHaveURL(/\/products\/new/);
    await form.getByLabel('I confirm it is made by hand').check();
    await form.getByRole('button', { name: 'Create product' }).click();
    await expect(page).toHaveURL(new RegExp(`/en/b/${business}/products/[0-9a-f-]{36}$`));

    const details = page.getByTestId('product-details-form');
    await expect(details.locator('input[name="details.materials"]')).toHaveValue('wool, natural dyes');
    await expect(details.locator('select[name="details.origin_province"]')).toHaveValue('AF-HER');
    await expect(details.getByLabel('I confirm it is made by hand')).toBeChecked();
    await details.locator('input[name="details.technique"]').fill('hand-knotted');
    await details.getByRole('button', { name: 'Save' }).click();
    await expect(details.getByText('Saved.')).toBeVisible();
    await page.reload();
    await expect(page.getByTestId('product-details-form').locator('input[name="details.technique"]')).toHaveValue('hand-knotted');
  });

  await test.step('a grocery product is an ordinary product: no extra details, edited like any other', async () => {
    await nav(page, 'Products');
    await page.getByTestId('new-product').click();
    await page.getByLabel('Category').selectOption('grocery');
    await page.getByRole('button', { name: 'Continue' }).click();
    const form = page.getByTestId('product-create-form');
    await expect(form.getByTestId('vertical-fields')).toHaveCount(0);
    await form.getByLabel('English').first().fill(`E2E saffron ${run}`);
    await form.getByRole('button', { name: 'Create product' }).click();
    await expect(page).toHaveURL(new RegExp(`/en/b/${business}/products/[0-9a-f-]{36}$`));

    const details = page.getByTestId('product-details-form');
    await expect(details.getByLabel('English').first()).toHaveValue(`E2E saffron ${run}`);
    await details.getByLabel('English').first().fill(`E2E Herat saffron ${run}`);
    await details.getByRole('button', { name: 'Save' }).click();
    await expect(details.getByText('Saved.')).toBeVisible();
    await page.reload();
    await expect(page.getByTestId('product-details-form').getByLabel('English').first()).toHaveValue(`E2E Herat saffron ${run}`);
  });

  await test.step('a property form asks "sale or rent" in words that stand alone (en, ps)', async () => {
    for (const [locale, text] of [['en', 'Sale or rent'], ['ps', 'پلور یا کرایه']] as const) {
      await page.goto(`/${locale}/b/${business}/products/new?category=real-estate`);
      const purpose = page.getByRole('combobox', { name: text, exact: true });
      await expect(purpose).toBeVisible();
      await expect(purpose).toHaveValue('sale');
    }
  });
});

test('team, money and ratings fit a phone in Pashto @mobile', async ({ page }) => {
  await signInWithPassword(page, OTHER_OWNER, 'ps');
  await expect(page).toHaveURL(/\/ps\/b\/[0-9a-f-]{36}$/);
  const b = page.url().split('/').pop()!;
  for (const section of ['team', 'money', 'ratings']) {
    await page.goto(`/ps/b/${b}/${section}`);
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    await expectNoHorizontalOverflow(page);
  }
});
