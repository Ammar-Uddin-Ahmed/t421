import { expect, test, type Page } from '@playwright/test';
import { cleanUpPlatform, platformLearner } from '../platform-fixtures';

/** F-111 ratings, F-113 objectives, F-114 missions and F-115 progress in both apps (web builds). */

const appTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8442') ? 'quran' : 'pro');

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('F-115 and F-114: progress and missions screens', async ({ page }) => {
  const f = platformLearner(appTrack());
  try {
    await appLogin(page, f.email);
    await page.goto('/progress');
    await expect(page.getByTestId('learner-analytics')).toBeVisible();
    await page.goto('/missions');
    await expect(page.getByText(f.mission)).toBeVisible();
    await expect(page.getByText('Falcons: 0 (your team)')).toBeVisible();
    await expect(page.getByText('Hidden Mate')).toHaveCount(0);
  } finally {
    cleanUpPlatform(f);
  }
});

test('F-111: rate a graded assignment from the app', async ({ page }) => {
  const f = platformLearner(appTrack());
  try {
    await appLogin(page, f.email);
    await page.goto('/ratings');
    const card = page.getByTestId(`rate-assignment-${f.assignment}`);
    await card.getByTestId('star-5').click();
    await card.getByTestId('send-rating').click();
    await expect(page.getByTestId('rating-message')).toBeVisible();
  } finally {
    cleanUpPlatform(f);
  }
});

test('F-113: lesson objectives on the lesson screen', async ({ page }) => {
  const f = platformLearner(appTrack());
  try {
    await appLogin(page, f.email);
    await page.goto(`/enrollment/${f.enrollment}/lesson/${f.lesson}`);
    await expect(page.getByTestId('lesson-objectives')).toContainText('Greet a colleague');
  } finally {
    cleanUpPlatform(f);
  }
});
