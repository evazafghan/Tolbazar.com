import { expect, test } from '@playwright/test';
import { expectNoHorizontalOverflow, freshPhone, INVITED_MANAGER, OTHER_OWNER, OWNER, signInWithPassword, signInWithSms, STAFF } from './helpers';

/** Smallest well-formed one-page PDF (the API checks the content, not the name). */
const PDF = Buffer.from(
  '%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n' +
    '3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 300 144]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n',
);

test.describe.configure({ mode: 'serial' });

/** Business applied for in the first test; others check they cannot open it (CLAUDE.md rule 8). */
let applied = '';

test('an applicant signs in by SMS, sets a password, applies, uploads a licence and sends it for review', async ({ page }) => {
  await signInWithSms(page, freshPhone());
  // No business and no invitation: straight to applying, password first
  await expect(page).toHaveURL(/\/en\/apply$/);
  const pw = page.getByTestId('password-form');
  await pw.locator('input[name=password]').fill('Shop-pass-2026');
  await pw.locator('input[name=password_confirmation]').fill('Shop-pass-2026');
  await pw.getByRole('button', { name: 'Set password' }).click();

  const form = page.getByTestId('apply-form');
  await expect(form).toBeVisible();
  // Server-side checks name the field: a bad phone is refused by the API and marked
  await form.getByLabel('Legal name').fill('E2E Rahimi Brothers Trading');
  await form.getByLabel('English').fill('E2E Rahimi Brothers');
  await form.getByLabel('Business type').selectOption('company');
  await form.getByLabel('Mobile number').fill('12345');
  await form.getByLabel('Province').selectOption({ label: 'Kabul' });
  await form.getByRole('button', { name: 'Save and continue' }).click();
  await expect(form.getByRole('alert')).toContainText('Afghan mobile number');
  await expect(form.getByLabel('Mobile number')).toHaveAttribute('aria-invalid', 'true');
  await expect(form.getByLabel('Legal name')).toHaveValue('E2E Rahimi Brothers Trading'); // typed values kept

  await form.getByLabel('Mobile number').fill('0791234567');
  await form.getByRole('button', { name: 'Save and continue' }).click();
  await expect(page).toHaveURL(/\/en\/b\/[0-9a-f-]{36}\/business$/);
  applied = page.url().match(/\/b\/([0-9a-f-]{36})\//)![1]!;
  await expect(page.getByTestId('business-name')).toHaveText('E2E Rahimi Brothers');

  // Sending without a document is refused with a clear message
  await page.getByTestId('submit-form').getByRole('button', { name: 'Send application' }).click();
  await expect(page.getByTestId('submit-form').getByRole('alert')).toContainText('at least one verification document');

  const upload = page.getByTestId('upload-form');
  await upload.getByLabel('Document').selectOption('business_licence');
  await upload.locator('input[name=file]').setInputFiles({ name: 'licence.pdf', mimeType: 'application/pdf', buffer: PDF });
  await upload.getByRole('button', { name: 'Upload document' }).click();
  await expect(page.getByTestId('document-row')).toHaveCount(1);
  await expect(page.getByTestId('document-row')).toContainText('Business licence');

  // The document opens through the site (the browser never holds the API token)
  const href = await page.getByTestId('document-row').getByRole('link').getAttribute('href');
  // Fetched by the page itself: the session cookie is Secure + SameSite=Strict, so only the browser sends it.
  const fetchFromPage = (url: string) =>
    page.evaluate(async (u) => {
      const r = await fetch(u);
      return { status: r.status, type: r.headers.get('content-type'), cache: r.headers.get('cache-control') };
    }, url);
  expect(await fetchFromPage(href!)).toEqual({ status: 200, type: 'application/pdf', cache: 'no-store' });

  await page.getByTestId('submit-form').getByRole('button', { name: 'Send application' }).click();
  await expect(page.getByTestId('submit-form')).toHaveCount(0);
  await expect(page.getByText('Waiting for review').first()).toBeVisible();
  // Legal details are locked while under review
  await expect(page.getByTestId('details-form').getByLabel('Legal name')).toBeDisabled();

  await page.goto(`/en/b/${applied}`);
  await expect(page.getByTestId('status-explained')).toContainText('reviewing your application');
});

test('an owner trying the SMS route is moved to password + code, then lands on their business', async ({ page }) => {
  await signInWithSms(page, OTHER_OWNER);
  const pw = page.getByTestId('signin-password');
  await expect(pw).toBeVisible();
  await expect(page.getByText('Owners and managers sign in with a password')).toBeVisible();
  await expect(pw.locator('input[name=login]')).toHaveValue(OTHER_OWNER);

  await signInWithPassword(page, OWNER);
  await expect(page).toHaveURL(/\/en\/b\/[0-9a-f-]{36}$/);
  await expect(page.getByTestId('status-explained')).toContainText('approved');
  await expect(page.getByTestId('vendor-nav').getByRole('link')).toHaveText(['Overview', 'Business and documents', 'Orders', 'Deliveries', 'Stores', 'Products', 'Discounts', 'Drivers', 'Ratings', 'Money', 'Team']);

  // Another business's pages answer 404, the same as the API (rule 8)
  const res = await page.goto(`/en/b/${applied}`);
  expect(res?.status()).toBe(404);
  const status = await page.evaluate(async (u) => (await fetch(u)).status, `/files/${applied}/01a26e1b-d824-7672-aeb1-64948b508a6d`);
  expect(status).toBe(404);
});

test('staff see their business read-only: no documents, no editing', async ({ page }) => {
  await signInWithSms(page, STAFF);
  await expect(page).toHaveURL(/\/en\/b\/[0-9a-f-]{36}$/);
  await page.getByTestId('vendor-nav').getByRole('link', { name: 'Business and documents' }).click();
  await expect(page.getByRole('heading', { name: 'Business details' })).toBeVisible();
  await expect(page.getByTestId('details-form')).toHaveCount(0);
  await expect(page.getByTestId('upload-form')).toHaveCount(0);
  await expect(page.getByRole('heading', { name: 'Verification documents' })).toHaveCount(0);
});

test('an invited manager sets a password, accepts the invitation and must then use password sign-in', async ({ page }) => {
  await signInWithSms(page, INVITED_MANAGER);
  await expect(page).toHaveURL(/\/en$/);
  const invite = page.getByTestId('invitations').getByRole('listitem');
  await expect(invite).toContainText('invites you as Manager');
  // Accepting without a password is refused with what to do
  await invite.getByRole('button', { name: 'Accept' }).click();
  await expect(invite.getByRole('alert')).toContainText('Set a password');

  await page.getByTestId('account-link').click();
  const pw = page.getByTestId('password-form');
  await pw.locator('input[name=password]').fill('Manager-pass-2026');
  await pw.locator('input[name=password_confirmation]').fill('Manager-pass-2026');
  await pw.getByRole('button', { name: 'Set password' }).click();
  await expect(page.getByRole('heading', { name: 'Change password' })).toBeVisible();

  await page.goto('/en');
  await page.getByTestId('invitations').getByRole('button', { name: 'Accept' }).click();
  await expect(page).toHaveURL(/\/en\/b\/[0-9a-f-]{36}$/);
  await expect(page.getByText('Manager').first()).toBeVisible();

  // Signing out everywhere ends this session too
  await page.getByTestId('account-link').click();
  await page.getByTestId('sign-out-all').getByRole('button').click();
  await expect(page).toHaveURL(/\/en\/signin$/);
  await page.goto('/en');
  await expect(page).toHaveURL(/\/en\/signin/);
});

test('applying from a phone in Pashto: right to left, no sideways scroll @mobile', async ({ page }) => {
  await signInWithSms(page, freshPhone(), 'ps');
  await expect(page).toHaveURL(/\/ps\/apply$/);
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expectNoHorizontalOverflow(page);
  const pw = page.getByTestId('password-form');
  await pw.locator('input[name=password]').fill('Shop-pass-2026');
  await pw.locator('input[name=password_confirmation]').fill('Shop-pass-2026');
  await pw.locator('button[type=submit]').click();
  const form = page.getByTestId('apply-form');
  await expect(form).toBeVisible();
  await expectNoHorizontalOverflow(page);
  await form.locator('input[name=legal_name]').fill('E2E هټۍ');
  await form.locator('input[name="display_name.ps"]').fill('د ازموینې هټۍ');
  await form.locator('select[name=type]').selectOption('sole_trader');
  await form.locator('input[name=phone]').fill('۰۷۹۱۲۳۴۵۶۷'); // Pashto digits are read as 0791234567
  await form.locator('select[name=province_code]').selectOption({ index: 1 });
  await form.locator('button[type=submit]').click();
  await expect(page).toHaveURL(/\/ps\/b\/[0-9a-f-]{36}\/business$/);
  await expect(page.getByTestId('business-name')).toHaveText('د ازموینې هټۍ');
  await expect(page.getByTestId('details-form').locator('input[name=phone]')).toHaveValue('+93791234567');
  await expectNoHorizontalOverflow(page);
});
