import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { adultLearner, setFlag } from '../support';

/**
 * F-043 in both apps (web builds): Urdu appears in the language picker only while the server's urdu flag is on, is
 * labelled DRAFT, lays the app out right to left, and is taken away again when the flag goes off.
 */
test.setTimeout(120_000);
test.afterEach(() => setFlag('urdu', false));

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

async function signIn(page: Page): Promise<void> {
  const learner = await adultLearner('Urdu Learner');
  await page.goto('/login');
  await page.locator('input[type="email"]').fill(learner.email);
  await page.locator('input[type="password"]').fill(learner.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('F-043: the welcome screen offers Urdu only while its flag is on', async ({ page }) => {
  setFlag('urdu', false);
  await page.goto('/welcome');
  await expect(page.getByText('English', { exact: true }).first()).toBeVisible();
  await page.waitForLoadState('networkidle');
  await expect(page.getByText(/اردو/)).toHaveCount(0);

  setFlag('urdu', true);
  await page.reload();
  await expect(page.getByText('اردو · DRAFT')).toBeVisible({ timeout: 20_000 });
});

test('F-043: a learner switches to Urdu (DRAFT, right to left, accessible); it goes away when the flag is off', async ({ page }) => {
  setFlag('urdu', true);
  await signIn(page);
  await page.getByRole('tab', { name: 'Me', exact: true }).click();
  await page.getByText('اردو · DRAFT').click();

  await expect(page.locator('html')).toHaveAttribute('lang', 'ur');
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expect(page.getByTestId('language-draft-note')).toBeVisible();
  await expect(page.getByRole('tab', { name: 'میں', exact: true })).toBeVisible();

  await page.waitForLoadState('networkidle');
  const results = await new AxeBuilder({ page }).withTags(WCAG).analyze();
  const blocking = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
  expect(blocking.map((v) => `${v.id}: ${v.help} ${v.nodes[0]?.html.slice(0, 120)}`)).toEqual([]);

  setFlag('urdu', false);
  await page.reload();
  await expect(page.locator('html')).toHaveAttribute('lang', 'en', { timeout: 20_000 });
});
