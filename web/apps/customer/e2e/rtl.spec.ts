import { expect, test, type Page } from '@playwright/test';
import { demoProduct, expectNoHorizontalOverflow } from './helpers';

// Product photos are masked (their boxes still count): the API stores AVIF renditions only
// when its PHP build supports AVIF, so the same photo can decode slightly differently in CI.
const productImages = (page: Page) => page.locator('picture');
/** Auction countdowns tick every second (and depend on when the demo data was seeded). */
const countdowns = (page: Page) => page.locator('[data-testid=auction-card] time');

const cases = [
  { locale: 'ps', dir: 'rtl', lang: 'ps-AF' },
  { locale: 'fa', dir: 'rtl', lang: 'fa-AF' },
  { locale: 'en', dir: 'ltr', lang: 'en' },
] as const;

for (const { locale, dir, lang } of cases) {
  test.describe(`${locale} (${dir})`, () => {
    test('sets lang/dir, mirrors the app bar and never scrolls sideways', async ({ page }) => {
      const p = await demoProduct(locale);
      for (const path of ['', '/categories', '/search?q=a', `/p/${p.uuid}`, `/s/${p.store}`, '/cart', '/signin']) {
        await page.goto(`/${locale}${path}`);
        await expect(page.locator('html')).toHaveAttribute('dir', dir);
        await expect(page.locator('html')).toHaveAttribute('lang', lang);
        await expectNoHorizontalOverflow(page);
      }
      await page.goto(`/${locale}`);
      const width = page.viewportSize()!.width;
      const brand = await page.getByRole('link', { name: /TolBazar|ټول بازار/ }).first().boundingBox();
      // The wordmark sits at the start edge: right in RTL, left in LTR.
      if (dir === 'rtl') expect(brand!.x).toBeGreaterThan(width / 2);
      else expect(brand!.x + brand!.width).toBeLessThan(width / 2);
    });

    test('uses Arabic-script typography only for ps/fa', async ({ page }) => {
      await page.goto(`/${locale}`);
      const { lineHeight, fontSize, family } = await page.evaluate(() => {
        const s = getComputedStyle(document.querySelector('h1')!.parentElement!.parentElement!);
        return { lineHeight: parseFloat(s.lineHeight), fontSize: parseFloat(s.fontSize), family: s.fontFamily };
      });
      if (dir === 'rtl') {
        expect(lineHeight / fontSize).toBeCloseTo(1.7, 1);
        expect(family).toMatch(/^Vazirmatn/);
      } else {
        expect(lineHeight / fontSize).toBeCloseTo(1.5, 1);
        expect(family).toMatch(/^Inter/);
      }
      // Self-hosted fonts actually load (including the Afghani-sign subset on ps/fa prices).
      await page.waitForFunction(() => document.fonts.status === 'loaded');
      const loaded = await page.evaluate(() => [...document.fonts].filter((f) => f.status === 'loaded').map((f) => f.family));
      expect(loaded).toContain(dir === 'rtl' ? 'Vazirmatn' : 'Inter');
    });

    test('visual: home', async ({ page }) => {
      await page.goto(`/${locale}`);
      await page.waitForFunction(() => document.fonts.status === 'loaded');
      await expect(page).toHaveScreenshot(`home-${locale}.png`, { mask: [productImages(page), countdowns(page)] });
    });

    test('visual: product page', async ({ page }) => {
      const p = await demoProduct(locale);
      await page.goto(`/${locale}/p/${p.uuid}`);
      await page.waitForFunction(() => document.fonts.status === 'loaded');
      await expect(page).toHaveScreenshot(`product-${locale}.png`, { mask: [page.getByTestId('sale-ends'), productImages(page)] });
    });
  });
}

test('language switcher keeps the page and remembers the choice', async ({ page }) => {
  const p = await demoProduct();
  await page.goto(`/ps/p/${p.uuid}`);
  await page.getByRole('link', { name: 'English' }).click();
  await expect(page).toHaveURL(new RegExp(`/en/p/${p.uuid}$`));
  await expect(page.getByRole('heading', { level: 1 })).toHaveText(p.name);
  await page.goto('/');
  await expect(page).toHaveURL(/\/en$/);
});
