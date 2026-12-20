import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { removeVarietyCourses, seedVarietyCourses } from '../dialects-fixtures';

/** F-030, F-031, F-032 on both websites: MSA beside the dialects, CEFR levels, DEMO marking; Lisan Pro only. */

const isQuranSite = () => (test.info().project.use.baseURL ?? '').includes(':8432');

test.beforeAll(() => seedVarietyCourses());
test.afterAll(() => removeVarietyCourses());

test('the Pro catalogue filters by Arabic variety and CEFR level and marks DEMO courses', async ({ page }) => {
  test.skip(isQuranSite(), 'Arabic variety courses belong to Lisan Pro.');
  for (const lang of ['en', 'ar'] as const) {
    await page.goto(`/tracks/professionals?lang=${lang}`);
    await expect(page.locator('html')).toHaveAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
    await expect(page.getByTestId('variety-filter')).toBeVisible();
    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
    expect(results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical').map((v) => v.id)).toEqual([]);
  }

  await page.goto('/tracks/professionals?lang=en');
  await page.getByTestId('variety-filter').selectOption('msa');
  await page.getByTestId('cefr-filter').selectOption('A1');
  await expect(page.getByText('DEMO · Modern Standard Arabic A1')).toBeVisible();
  await expect(page.getByText('DEMO · Gulf Arabic A1')).toHaveCount(0);
  await expect(page.getByTestId('demo-chip').first()).toBeVisible();
});

test('the Quran site never shows the Arabic variety courses', async ({ page }) => {
  test.skip(!isQuranSite(), 'Checked on the Lisan Quran website.');
  await page.goto('/tracks/quran?lang=en');
  await expect(page.getByTestId('variety-filter')).toHaveCount(0);
  await expect(page.getByText('Gulf Arabic A1')).toHaveCount(0);
});
