import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { webLogin } from '../support';
import { cleanUpKids, kidLearner } from '../features-fixtures';

/** Kids mode on both websites (F-117, F-010): a child lands on the kids home and reads one ayah at a time. */

const siteTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8432') ? 'quran' : 'pro');

test('F-117 and F-010: a child gets the kids home and the kid reader; English and Arabic', async ({ page }) => {
  const kid = kidLearner(siteTrack());
  try {
    await webLogin(page, kid.email, 'e2e-pass-123');
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/kids$/);
    await expect(page.getByRole('heading', { name: `Hi ${kid.name.split(' ')[0]}!` })).toBeVisible();
    await expect(page.getByTestId('kids-adventure')).toContainText('Today’s adventure');
    await expect(page.getByText('Team up')).toBeVisible();
    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
    expect(results.violations.map((v) => `${v.id}: ${v.nodes.length}`)).toEqual([]);

    await page.getByTestId('kids-reader-tile').click();
    await expect(page.getByTestId('kids-ayah')).not.toBeEmpty();
    const first = await page.getByTestId('kids-ayah').textContent();
    await page.getByRole('button', { name: 'Next', exact: true }).click();
    await expect(page.getByTestId('kids-ayah')).not.toHaveText(first ?? '');
    await expect(page.getByTestId('kids-read-count')).toContainText('1 verse read');

    await page.goto('/kids?lang=ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByText('اقرأ معي')).toBeVisible();
    await page.goto('/kids?lang=en');
  } finally {
    cleanUpKids();
  }
});
