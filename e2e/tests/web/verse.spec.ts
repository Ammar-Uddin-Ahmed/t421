import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { webLogin } from '../support';
import { E2E_AYAH, approvedVerse, cleanUpVerse, verifiedAdult } from '../features-fixtures';

/** Verse of the day on both websites: only a board-approved verse, text from the import, English and Arabic. */

test('Verse of the day: hidden with no approved verse; an approved verse shows in English and Arabic', async ({ page }) => {
  const learner = verifiedAdult('verse-web');
  await webLogin(page, learner.email, 'e2e-pass-123');
  await page.goto('/dashboard');
  await expect(page.getByTestId('verse-of-the-day')).toHaveCount(0);

  approvedVerse();
  try {
    await page.reload();
    await expect(page.getByTestId('verse-text')).toHaveText(E2E_AYAH);
    await expect(page.getByTestId('verse-of-the-day')).toContainText('Verse of the day');
    const results = await new AxeBuilder({ page }).include('[data-testid="verse-of-the-day"]').withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
    expect(results.violations.map((v) => v.id)).toEqual([]);

    await page.goto('/dashboard?lang=ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByTestId('verse-of-the-day')).toContainText('آية اليوم');
    await page.goto('/dashboard?lang=en');
  } finally {
    cleanUpVerse();
  }
});
