import { expect, test } from '@playwright/test';
import { webLogin } from '../support';
import { cleanUpHandover, parentWithChild } from '../features-fixtures';

/** Kids hand-over on both websites: the parent opens kids mode for their child and comes back with their password. */

test('A parent opens kids mode for their child and gets back only with their password', async ({ page }) => {
  const family = parentWithChild();
  try {
    await webLogin(page, family.email, 'e2e-pass-123');
    await page.goto(`/parent/children/${family.childId}`);
    await page.getByTestId('open-kids-mode').click();

    await expect(page).toHaveURL(/\/kids$/);
    await expect(page.getByRole('heading', { name: `Hi ${family.nickname}!` })).toBeVisible();

    // Locked in: only the kids header, and the rest of the site sends the child back to the kids home.
    await expect(page.getByTestId('kids-header')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Leaderboard' })).toHaveCount(0);
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/kids$/);

    await page.getByTestId('kids-grown-ups').click();

    await page.getByLabel('Parent password').fill('not-the-password');
    await page.getByTestId('kids-exit').click();
    await expect(page.getByText('That password is not right.')).toBeVisible();

    await page.getByLabel('Parent password').fill('e2e-pass-123');
    await page.getByTestId('kids-exit').click();
    await expect(page).toHaveURL(new RegExp(`/parent/children/${family.childId}$`));
    await expect(page.getByTestId('open-kids-mode')).toBeVisible();
  } finally {
    cleanUpHandover();
  }
});
