import { expect, test, type Page } from '@playwright/test';
import { cleanUpKids, kidLearner } from '../features-fixtures';

/** Kids mode in both apps (web builds): the Home tab is the kids home for a child, and the kid reader moves on. */

const appTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8442') ? 'quran' : 'pro');

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByRole('textbox', { name: 'Password', exact: true }).fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('F-117 and F-010: a child sees the kids home and reads one verse at a time', async ({ page }) => {
  test.setTimeout(150_000);
  const kid = kidLearner(appTrack());
  try {
    await appLogin(page, kid.email);
    await expect(page.getByText(`Hi ${kid.name.split(' ')[0]}!`)).toBeVisible({ timeout: 20_000 });
    await expect(page.getByText('Today’s adventure')).toBeVisible();

    await page.getByRole('button', { name: /Read with me/ }).click();
    await expect(page.getByTestId('kids-ayah')).not.toBeEmpty({ timeout: 20_000 });
    await page.getByTestId('kids-next').click();
    await expect(page.getByTestId('kids-read-count')).toHaveText('1 verse read', { timeout: 20_000 });
  } finally {
    cleanUpKids();
  }
});
