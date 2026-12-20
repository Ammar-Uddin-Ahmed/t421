import { expect, test, type Page } from '@playwright/test';
import { cleanUpHandover, parentWithChild } from '../features-fixtures';

/** Kids hand-over in both apps (web builds): the parent's device switches to the child and back with the password. */

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByRole('textbox', { name: 'Password', exact: true }).fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('A parent hands the phone to their child in kids mode and takes it back with their password', async ({ page }) => {
  test.setTimeout(150_000);
  const family = parentWithChild();
  try {
    await appLogin(page, family.email);
    await page.goto(`/parent/${family.childId}`);
    await page.getByTestId('open-kids-mode').click();

    // The single-process test server answers the parent screen's refetches first, so the kids home can take a while.
    await expect(page.getByText(`Hi ${family.nickname}!`)).toBeVisible({ timeout: 60_000 });
    await page.getByRole('button', { name: 'Parent' }).click();

    await page.getByTestId('kids-parent-password').fill('not-the-password');
    await page.getByTestId('kids-exit').click();
    await expect(page.getByTestId('kids-exit-error')).toHaveText('That password is not right.', { timeout: 20_000 });

    await page.getByTestId('kids-parent-password').fill('e2e-pass-123');
    await page.getByTestId('kids-exit').click();
    await page.waitForURL(/\/parent/, { timeout: 20_000 });
    await page.goto(`/parent/${family.childId}`);
    await expect(page.getByTestId('open-kids-mode')).toBeVisible({ timeout: 20_000 });
  } finally {
    cleanUpHandover();
  }
});
