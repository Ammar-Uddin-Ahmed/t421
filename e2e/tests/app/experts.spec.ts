import { expect, test, type Page } from '@playwright/test';
import { cleanUpExperts, confirmRequest, expertWithTime, verifiedAdult } from '../features-fixtures';

/** F-110 expert booking in both apps (web builds): request a time, see it confirmed, cancel it. */

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByRole('textbox', { name: 'Password', exact: true }).fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('F-110: book an expert time in the app, see it confirmed and cancel it', async ({ page }) => {
  test.setTimeout(150_000);
  const e = expertWithTime();
  const learner = verifiedAdult('experts-app');
  try {
    await appLogin(page, learner.email);
    await page.goto('/experts');
    await expect(page.getByTestId('no-bookings')).toBeVisible({ timeout: 20_000 });

    await page.getByTestId(`expert-${e.expertId}`).getByRole('button', { name: 'See times' }).click();
    await page.getByTestId(`slot-${e.slotId}`).click();
    await page.getByTestId('booking-topic').fill('Practise a short meeting introduction');
    page.once('dialog', (d) => void d.accept());
    await page.getByTestId('booking-send').click();

    await expect(page.getByText('Waiting', { exact: true }).filter({ visible: true })).toBeVisible({ timeout: 20_000 });
    confirmRequest(e.slotId);
    await page.reload();
    await expect(page.getByText('Confirmed', { exact: true }).filter({ visible: true })).toBeVisible({ timeout: 20_000 });

    await page.getByRole('button', { name: 'Cancel' }).click();
    await expect(page.getByText('Cancelled', { exact: true }).filter({ visible: true })).toBeVisible({ timeout: 20_000 });
  } finally {
    cleanUpExperts();
  }
});
