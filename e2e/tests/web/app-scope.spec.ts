import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { cleanUpScope, scopedCourses } from '../app-scope-fixtures';

/** F-104 per-app content scope and the F-097 course search page, on both websites. */

const site = () => ((test.info().project.use.baseURL ?? '').includes(':8432') ? 'quran' : 'pro');

test('F-104: each website lists its own courses and courses for both apps, never the other app\'s', async ({ page }) => {
  const f = scopedCourses();
  try {
    const own = site() === 'quran' ? 'Quran Only' : 'Pro Only';
    const other = site() === 'quran' ? 'Pro Only' : 'Quran Only';

    await page.goto(`/courses?q=${f.word}&lang=en`);
    await expect(page.getByRole('heading', { name: `${f.word} ${own}` })).toBeVisible();
    await expect(page.getByRole('heading', { name: `${f.word} Both Apps` })).toBeVisible();
    await expect(page.getByText(`${f.word} ${other}`)).toHaveCount(0);
    await expect(page.getByTestId('course-count')).toContainText('2 courses');

    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
    expect(results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical').map((v) => v.id)).toEqual([]);

    // A course for both apps opens here; a course of the other app only is not on this site.
    const response = await page.goto(`/courses/${f.both}?lang=en`);
    expect(response?.status()).toBe(200);
    await page.goto(`/courses/${site() === 'quran' ? f.pro : f.quran}`);
    expect(new URL(page.url()).port).toBe(site() === 'quran' ? '8431' : '8432');
  } finally {
    cleanUpScope(f.word);
  }
});

test('F-097: the course search page works in Arabic, right to left', async ({ page }) => {
  await page.goto('/courses?lang=ar');
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expect(page.getByRole('searchbox', { name: 'ابحث في الدورات' })).toBeVisible();
});
