import { expect, test } from '@playwright/test';
import { expectNoHorizontalOverflow, signIn } from './helpers';

/*
 * Phase 12 ratings in the browser (RATING_SYSTEM.md). Rating itself needs a completed order
 * (72 h after hand-over), which the API's feature tests cover (scenarios 18 and 19); here the
 * pages a new customer and a store visitor see. Ratings are feedback, never Stars.
 */
test('a new customer sees nothing to rate yet and a store shows its ratings section', async ({ page }) => {
  await signIn(page, '/en/account');
  await page.getByTestId('account-ratings').click();
  await expect(page).toHaveURL(/\/en\/ratings$/);
  await expect(page.getByRole('heading', { level: 1, name: 'Your ratings' })).toBeVisible();
  await expect(page.getByTestId('ratings-open-empty')).toContainText('Nothing to rate right now');
  await expect(page.getByText('You have not rated anything yet.')).toBeVisible();
  await expect(page.getByText(/Ratings are feedback, not Stars/)).toBeVisible();
  await expectNoHorizontalOverflow(page);

  await page.goto('/en/s/herat-bazaar');
  const section = page.getByRole('region', { name: 'Customer ratings' });
  await expect(section).toBeVisible();
  await expect(section).toContainText('No ratings yet.');
  await expectNoHorizontalOverflow(page);
});

test('the ratings page asks a visitor to sign in first', async ({ page }) => {
  await page.goto('/ps/ratings');
  await expect(page).toHaveURL(/\/ps\/signin\?next=%2Fps%2Fratings$/);
});
