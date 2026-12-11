import { expect, test, type Page } from '@playwright/test';
import { cleanUpQuranStudy, quranAdult, quranStudyOn } from '../quran-fixtures';

/**
 * Quran study tools in both apps (web builds, which are built with the reader's build switch on). The server flags are
 * on for the run; with no approved source every data layer says so. The memorisation tracker saves and revises.
 */

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('Quran study: reader empty states, sources and the memorisation tracker (F-001, F-005, F-021)', async ({ page }) => {
  test.setTimeout(150_000);
  quranStudyOn();
  const learner = quranAdult();
  try {
    await appLogin(page, learner.email);
    await page.goto('/quran/1');
    await expect(page.getByTestId('ayah-1')).toBeVisible({ timeout: 20_000 });
    await expect(page.getByTestId('translation-empty')).toContainText('No approved source yet');
    await expect(page.getByTestId('audio-empty')).toBeVisible();

    await page.goto('/quran/sources');
    await expect(page.getByTestId('text-source')).toContainText('Tanzil', { timeout: 20_000 });

    await page.goto('/quran/hifz');
    await page.getByLabel(/Choose a surah/).fill('1');
    await page.getByLabel('Memorised up to ayah').fill('2');
    await page.getByTestId('hifz-save').click();
    await expect(page.getByTestId('hifz-surah-1')).toContainText('100% strong', { timeout: 20_000 });
    await page.getByTestId('hifz-surah-1').getByTestId('grade-good').click();
    await expect(page.getByTestId('hifz-message')).toContainText('strong');

    await page.goto('/quran/makharij');
    await expect(page.getByTestId('makharij-diagram')).toBeVisible({ timeout: 20_000 });
  } finally {
    cleanUpQuranStudy();
  }
});
