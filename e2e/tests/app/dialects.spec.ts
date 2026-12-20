import { expect, test, type Page } from '@playwright/test';
import { adultLearner } from '../support';
import { removeVarietyCourses, seedVarietyCourses } from '../dialects-fixtures';

/** F-030, F-031, F-032 in both apps (web builds): variety and CEFR chips on Lisan Pro, none on Lisan Quran. */

const isQuranApp = () => (test.info().project.use.baseURL ?? '').includes(':8442');

async function appLogin(page: Page, email: string, password: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill(password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test.beforeAll(() => seedVarietyCourses());
test.afterAll(() => removeVarietyCourses());

test('Lisan Pro app: pick MSA and A1, see the DEMO course', async ({ page }) => {
  test.skip(isQuranApp(), 'Arabic variety courses belong to Lisan Pro.');
  const learner = await adultLearner();
  await appLogin(page, learner.email, learner.password);
  await page.goto('/courses');
  await page.getByTestId('variety-chips').getByText('Modern Standard Arabic', { exact: true }).click();
  await page.getByTestId('cefr-chips').getByText('A1', { exact: true }).click();
  await expect(page.getByText('DEMO · Modern Standard Arabic A1')).toBeVisible();
  await expect(page.getByText('DEMO · Gulf Arabic A1')).toHaveCount(0);
  await expect(page.getByTestId('demo-chip').first()).toBeVisible();
});

test('Lisan Quran app: no variety or CEFR chips', async ({ page }) => {
  test.skip(!isQuranApp(), 'Checked in the Lisan Quran app.');
  const learner = await adultLearner();
  await appLogin(page, learner.email, learner.password);
  await page.goto('/courses');
  await expect(page.getByTestId('variety-chips')).toHaveCount(0);
  await expect(page.getByText('Gulf Arabic A1')).toHaveCount(0);
});
