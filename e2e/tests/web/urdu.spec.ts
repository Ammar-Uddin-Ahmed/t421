import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { setFlag } from '../support';

/**
 * F-043 on both websites: Urdu is a machine draft behind the urdu flag (off by default). While off it is not offered at
 * all; while on it is right to left, marked DRAFT, falls back to English for untranslated text and passes the audit.
 */
const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

test.afterEach(() => setFlag('urdu', false));

test('F-043: Urdu is not offered while its flag is off', async ({ page }) => {
  setFlag('urdu', false);
  await page.goto('/?lang=en');
  await expect(page.locator('a[hreflang="ur"]')).toHaveCount(0);
  expect((await page.request.get('/lang/ur')).status()).toBe(404);
  await page.goto('/?lang=ur');
  await expect(page.locator('html')).toHaveAttribute('lang', 'en');
});

test('F-043: with the flag on, Urdu is right to left, marked DRAFT and accessible', async ({ page }) => {
  setFlag('urdu', true);
  await page.goto('/login?lang=en');
  await page.locator('a[hreflang="ur"]').click();
  await expect(page.locator('html')).toHaveAttribute('lang', 'ur');
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expect(page.locator('[data-draft-language]')).toContainText('DRAFT');
  await expect(page.getByRole('heading', { name: 'خوش آمدید' })).toBeVisible();
  await expect(page.locator('a[hreflang="en"]')).toBeVisible();
  await expect(page.locator('a[hreflang="ar"]')).toBeVisible();

  const results = await new AxeBuilder({ page }).withTags(WCAG).analyze();
  const blocking = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
  expect(blocking.map((v) => `${v.id}: ${v.help} ${v.nodes[0]?.html.slice(0, 120)}`)).toEqual([]);

  await page.locator('a[hreflang="en"]').click();
  await expect(page.locator('html')).toHaveAttribute('lang', 'en');
  await expect(page.locator('[data-draft-language]')).toHaveCount(0);
});
