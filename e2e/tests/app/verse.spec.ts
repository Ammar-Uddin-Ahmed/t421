import { expect, test, type Page } from '@playwright/test';
import { E2E_AYAH, approvedVerse, cleanUpVerse, verifiedAdult } from '../features-fixtures';

/** Verse of the day on the Home screen of both apps (web builds). */

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByRole('textbox', { name: 'Password', exact: true }).fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('Verse of the day: Home shows the approved verse, and nothing without one', async ({ page }) => {
  test.setTimeout(120_000);
  const learner = verifiedAdult('verse-app');
  approvedVerse();
  try {
    await appLogin(page, learner.email);
    await expect(page.getByTestId('verse-text')).toHaveText(E2E_AYAH, { timeout: 20_000 });
    await expect(page.getByTestId('verse-of-the-day')).toContainText('Verse of the day');
  } finally {
    cleanUpVerse();
  }
  await page.reload();
  await expect(page.getByText('Your courses').first()).toBeVisible({ timeout: 20_000 });
  await expect(page.getByTestId('verse-of-the-day')).toHaveCount(0);
});
