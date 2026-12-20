import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { webLogin } from '../support';
import { playerLearner } from '../lesson-player-fixtures';

/** F-105 lesson player on both websites: captions track, chapters that seek, collapsible transcript, playlist, resume. */

const siteTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8432') ? 'quran' : 'pro');

async function noAxeViolations(page: Page): Promise<void> {
  const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
  expect(results.violations.map((v) => `${v.id}: ${v.nodes.length}`)).toEqual([]);
}

for (const lang of ['en', 'ar'] as const) {
  test(`F-105: the lesson player shows captions, chapters, transcript and playlist (${lang})`, async ({ page }) => {
    const f = playerLearner(siteTrack());
    try {
      await webLogin(page, f.email, 'e2e-pass-123');
      await page.goto(`/learn/${f.enrollment}/lessons/${f.lesson}?lang=${lang}`);

      await expect(page.locator('video track[kind="captions"][srclang="en"]')).toHaveCount(1);
      const chapters = page.getByTestId('lesson-chapters');
      await expect(chapters).toContainText(lang === 'ar' ? 'تدريب تجريبي' : 'DEMO practice');
      await expect(chapters.locator('[data-seek="75"]')).toBeVisible();
      await expect(page.getByTestId('lesson-transcript')).toBeVisible();
      const playlist = page.getByTestId('lesson-playlist');
      await expect(playlist.locator('[aria-current="page"]')).toHaveCount(1);
      await noAxeViolations(page);

      await playlist.locator(`a[href$="/lessons/${f.nextLesson}"]`).click();
      await expect(page).toHaveURL(new RegExp(`/lessons/${f.nextLesson}`));
    } finally {
      f.restore();
    }
  });
}

test('F-105: the web player remembers where the learner stopped', async ({ page }) => {
  const f = playerLearner(siteTrack());
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto(`/learn/${f.enrollment}/lessons/${f.lesson}`);
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    const saved = await page.request.post(`/learn/${f.enrollment}/lessons/${f.lesson}/position`, {
      headers: { 'X-CSRF-TOKEN': token ?? '', Accept: 'application/json' },
      data: { position_seconds: 64 },
    });
    expect(saved.status()).toBe(204);
    await page.reload();
    await expect(page.getByTestId('lesson-player')).toHaveAttribute('x-data', /resume: 64/);
  } finally {
    f.restore();
  }
});
