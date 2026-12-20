import { expect, test } from '@playwright/test';
import { API } from '../support';
import { cleanUpScope, scopedCourses } from '../app-scope-fixtures';

/** F-104 per-app content scope in both apps (web builds): the Courses screen shows only what this app lists. */

const app = () => ((test.info().project.use.baseURL ?? '').includes(':8442') ? 'quran' : 'pro');

test('F-104: the Courses screen lists this app\'s courses and courses for both apps', async ({ page }) => {
  const f = scopedCourses();
  try {
    const own = app() === 'quran' ? 'Quran Only' : 'Pro Only';
    const other = app() === 'quran' ? 'Pro Only' : 'Quran Only';

    await page.goto('/courses');
    await page.getByLabel('Search courses').first().fill(f.word);
    await expect(page.getByText(`${f.word} ${own}`)).toBeVisible({ timeout: 20_000 });
    await expect(page.getByText(`${f.word} Both Apps`)).toBeVisible();
    await expect(page.getByText(`${f.word} ${other}`)).toHaveCount(0);

    // The API enforces it too: the other app's course does not exist for this app.
    const response = await page.request.get(`${API}/courses/${app() === 'quran' ? f.pro : f.quran}`, { headers: { Accept: 'application/json', 'X-Lisan-App': app() } });
    expect(response.status()).toBe(404);
  } finally {
    cleanUpScope(f.word);
  }
});
