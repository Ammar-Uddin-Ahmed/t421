import { expect, test, type Page } from '@playwright/test';
import { cleanUpOffline, offlineEventResult, offlineLearner } from '../features-fixtures';

/**
 * Offline packs (F-096) in both apps (web builds; the phone store is AsyncStorage, which is localStorage here).
 * Download a course, go offline, open a lesson and mark it done (queued), come back online and see it sent.
 */

// Both app test builds call the Lisan Pro test site (scripts/build-apps.mjs), and the server picks the app from the host
// before the X-Lisan-App hint, so only Pro-track courses show there. The course data is Pro in both projects.
const appTrack = () => 'pro';

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('F-096: a course downloaded for offline opens with no network and its progress syncs later', async ({ page }) => {
  test.setTimeout(180_000);
  const learner = offlineLearner(appTrack());
  try {
    await appLogin(page, learner.email);
    await page.goto('/offline');
    await page.getByTestId(`download-pack-${learner.enrollmentId}`).click();
    await expect(page.getByTestId(`saved-pack-${learner.enrollmentId}`)).toBeVisible({ timeout: 20_000 });

    // No server from here on. (Not context.setOffline: the web build loads each screen's code from the network, which a phone does not.)
    await page.route('**/api/v1/**', (route) => route.abort('internetdisconnected'));
    await page.getByTestId(`open-pack-${learner.enrollmentId}`).click();
    await page.getByTestId(`offline-lesson-${learner.lessonId}`).click();
    await expect(page.getByTestId('offline-lesson-content')).not.toBeEmpty();
    await page.getByTestId('offline-mark-done').click();
    await expect(page.getByTestId('offline-lesson-done')).toBeVisible({ timeout: 20_000 });

    await page.unroute('**/api/v1/**');
    await page.goto('/offline');
    await expect(page.getByTestId(`saved-pack-${learner.enrollmentId}`)).toBeVisible({ timeout: 20_000 });
    await expect(page.getByTestId('offline-pending')).toHaveCount(0, { timeout: 30_000 });
    await expect.poll(() => offlineEventResult(learner.email), { timeout: 30_000 }).toBe('applied');
  } finally {
    cleanUpOffline();
  }
});
