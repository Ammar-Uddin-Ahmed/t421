import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { adultLearner, childLearner, webLogin } from '../support';

/**
 * Definition of done: Arabic right-to-left and accessibility checks for every Wave 1 page on both websites.
 * Accessibility: axe-core against WCAG 2.0, 2.1 and 2.2 A and AA rules; serious and critical findings fail the test.
 */

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

async function expectAccessible(page: Page): Promise<void> {
  const results = await new AxeBuilder({ page }).withTags(WCAG).analyze();
  const blocking = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
  expect(blocking.map((v) => `${v.id}: ${v.help} (${v.nodes.length}) ${v.nodes.slice(0, 2).map((n) => n.target.join(' ')).join(' | ')}`)).toEqual([]);
}

const publicPages = ['/login', '/forgot-password', '/register', '/register/ask-a-parent', '/third-parties'];

for (const lang of ['en', 'ar'] as const) {
  test(`public Wave 1 pages are accessible in ${lang === 'ar' ? 'Arabic (right to left)' : 'English'}`, async ({ page }) => {
    for (const path of publicPages) {
      await page.goto(`${path}?lang=${lang}`);
      await expect(page.locator('html')).toHaveAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
      await expect(page.locator('html')).toHaveAttribute('lang', lang);
      await expectAccessible(page);
    }
  });

  test(`signed-in Wave 1 pages are accessible in ${lang === 'ar' ? 'Arabic (right to left)' : 'English'}`, async ({ page }) => {
    const learner = await adultLearner();
    await webLogin(page, learner.email, learner.password);
    for (const path of ['/leaderboard', '/account', '/dashboard']) {
      await page.goto(`${path}?lang=${lang}`);
      await expect(page.locator('html')).toHaveAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
      await expectAccessible(page);
    }
  });
}

test('Arabic text appears on the Wave 1 pages', async ({ page }) => {
  const expectations: Array<[string, string]> = [
    ['/forgot-password', 'نسيت كلمة المرور؟'],
    ['/register/ask-a-parent', 'اطلب من أحد والديك إعداد لسان'],
    ['/third-parties', 'خدمات الأطراف الخارجية'],
    ['/register', 'كم عمرك؟'],
  ];
  for (const [path, text] of expectations) {
    await page.goto(`${path}?lang=ar`);
    await expect(page.getByText(text).first()).toBeAttached();
  }

  const child = childLearner();
  await webLogin(page, child.email, child.password);
  await page.goto('/leaderboard?lang=ar');
  await expect(page.getByText('لوحة المتصدرين للمتعلمين البالغين').first()).toBeVisible();
});
