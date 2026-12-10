import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { adultLearner, childLearner } from '../support';

/**
 * Definition of done for the apps (web builds): Arabic right-to-left and accessibility checks on the Wave 1 screens.
 * axe-core, WCAG 2.0/2.1/2.2 A and AA; serious and critical findings fail.
 */
test.setTimeout(180_000);

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

async function expectAccessible(page: Page): Promise<void> {
  await page.waitForLoadState('networkidle');
  const results = await new AxeBuilder({ page }).withTags(WCAG).analyze();
  const blocking = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
  expect(blocking.map((v) => `${v.id}: ${v.help} (${v.nodes.length}) ${v.nodes[0]?.html.slice(0, 120)}`)).toEqual([]);
}

async function chooseArabic(page: Page): Promise<void> {
  await page.goto('/welcome');
  await page.getByText('العربية').first().click();
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expect(page.locator('html')).toHaveAttribute('lang', 'ar');
}

async function signIn(page: Page, email: string, password: string, signInLabel: string): Promise<void> {
  await page.goto('/login');
  await page.locator('input[type="email"]').fill(email);
  await page.locator('input[type="password"]').fill(password);
  await page.getByRole('button', { name: signInLabel }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('Wave 1 screens are accessible in English', async ({ page }) => {
  for (const route of ['/welcome', '/login', '/forgot-password', '/register', '/ask-a-parent']) {
    await page.goto(route);
    await expectAccessible(page);
  }
  const learner = await adultLearner();
  await signIn(page, learner.email, learner.password, 'Sign in');
  for (const route of ['/', '/ranks', '/profile']) {
    await page.goto(route);
    await expectAccessible(page);
  }
});

test('Wave 1 screens are right to left, in Arabic and accessible', async ({ page }) => {
  await chooseArabic(page);
  const expectations: Array<[string, string]> = [
    ['/login', 'أهلًا بعودتك'],
    ['/forgot-password', 'نسيت كلمة المرور؟'],
    ['/register', 'كم عمرك؟'],
    ['/ask-a-parent', 'اطلب من أحد والديك إعداد لسان'],
  ];
  for (const [route, text] of expectations) {
    await page.goto(route);
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByText(text).first()).toBeVisible();
    await expectAccessible(page);
  }

  const learner = await adultLearner();
  await signIn(page, learner.email, learner.password, 'تسجيل الدخول');
  await page.goto('/ranks');
  // The test server answers one request at a time, so the screen's requests queue up on a busy machine.
  await expect(page.getByText('أنت غير مُدرَج. لا يظهر إلا المتعلمون الذين يختارون الظهور.')).toBeVisible({ timeout: 20_000 });
  await expectAccessible(page);

  const child = childLearner();
  await page.evaluate(() => {
    const prefs = localStorage.getItem('lisan.prefs');
    localStorage.clear();
    if (prefs) localStorage.setItem('lisan.prefs', prefs);
  });
  await signIn(page, child.email, child.password, 'تسجيل الدخول');
  await page.goto('/ranks');
  await expect(page.getByText('للمتعلمين البالغين', { exact: true })).toBeVisible({ timeout: 20_000 });
});
