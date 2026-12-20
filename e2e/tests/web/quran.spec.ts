import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { webLogin } from '../support';
import { cleanUpQuranStudy, quranAdult, quranStudyOn } from '../quran-fixtures';

/**
 * Quran website reader and study tools (F-001 to F-021). Only the Lisan Quran site has them; with no approved source
 * every data layer shows "No approved source yet" (owner decision 6). English and Arabic.
 */

const isQuranSite = () => (test.info().project.use.baseURL ?? '').includes(':8432');

test('Quran study tools: reader with honest empty states, bookmarks and memorisation (F-001, F-005, F-012, F-019, F-021)', async ({ page }) => {
  test.setTimeout(120_000);
  quranStudyOn();
  const learner = quranAdult();
  try {
    await webLogin(page, learner.email, 'e2e-pass-123');
    if (!isQuranSite()) {
      const res = await page.goto('/quran');
      expect(res?.status()).toBe(404);
      return;
    }

    await page.goto('/quran?lang=en');
    await expect(page.getByRole('heading', { name: 'Quran', level: 1 })).toBeVisible();
    await page.getByTestId('quran-surahs').getByRole('link').first().click();
    await expect(page.getByTestId('ayah-1').getByTestId('ayah-text')).not.toBeEmpty();
    await expect(page.getByTestId('translation-empty')).toContainText('No approved source yet');
    await expect(page.getByTestId('audio-empty')).toBeVisible();
    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
    expect(results.violations.map((v) => `${v.id}: ${v.nodes.length}`)).toEqual([]);

    await page.getByTestId('ayah-1').getByRole('button', { name: /Bookmark/ }).click();
    await expect(page.getByTestId('ayah-1').getByRole('button', { name: /Bookmarked/ })).toBeVisible();
    await page.goto('/quran/bookmarks');
    await expect(page.getByTestId('bookmarks')).toContainText('1:1');

    await page.goto('/quran/surah/1/tafsir/1');
    await expect(page.getByTestId('tafsir-empty')).toBeVisible();
    await page.goto('/quran/sources');
    await expect(page.getByTestId('text-source')).toContainText('Tanzil');

    await page.goto('/quran/hifz');
    await page.getByLabel('Memorised up to ayah').fill('2');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(page.getByTestId('hifz-surah-1')).toContainText('100% strong');
    await page.getByRole('link', { name: 'Hidden verse test' }).click();
    await page.getByText('Show the answer').click();
    await page.getByRole('button', { name: 'Good' }).click();
    await expect(page.getByRole('status')).toContainText('strong');

    await page.goto('/quran/qaida');
    await expect(page.getByTestId('qaida-shadda')).toBeVisible();
    await page.goto('/quran/makharij');
    await expect(page.getByTestId('makharij-diagram').locator('svg')).toBeVisible();

    await page.goto('/quran?lang=ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByRole('heading', { name: 'القرآن', level: 1 })).toBeVisible();
    await page.goto('/quran?lang=en');
  } finally {
    cleanUpQuranStudy();
  }
});

test('Quran study pages are hidden while the reader flag is off', async ({ page }) => {
  const learner = quranAdult();
  await webLogin(page, learner.email, 'e2e-pass-123');
  const res = await page.goto('/quran');
  expect(res?.status()).toBe(404);
});
