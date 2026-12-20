import { expect, test, type Page } from '@playwright/test';
import { GAME_MEANINGS, cleanUpEngage, cleanUpReview, completeLesson, engageLearner, familyParent, reviewLearner } from '../engage-fixtures';

/** Wave 2 engagement in both apps (web builds): badges (F-080), family challenge (F-082), competitions (F-083), word match (F-086). */

const appTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8442') ? 'quran' : 'pro');

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('F-080: badges screen shows the badge for the first lesson', async ({ page }) => {
  const f = engageLearner(appTrack());
  try {
    completeLesson(f.enrollment, f.lesson);
    await appLogin(page, f.email);
    await page.goto('/badges');
    await expect(page.getByText('1 of 8 earned')).toBeVisible();
    await expect(page.getByTestId('badge-first_lesson')).toContainText('Earned');
    await expect(page.getByTestId('badge-month_streak')).toContainText('Not yet');
  } finally {
    cleanUpEngage(f.competition);
  }
});

test('F-083 and F-086: the course screen shows the class competition and, in Pro only, the word-match game', async ({ page }) => {
  const track = appTrack();
  const f = engageLearner(track);
  try {
    await appLogin(page, f.email);
    await page.goto(`/enrollment/${f.enrollment}`);
    const card = page.getByTestId('competition-card').filter({ hasText: f.title });
    await expect(card).toBeVisible({ timeout: 30_000 });
    await expect(card).toContainText('your class');
    await expect(card).not.toContainText('Engage Learner');

    if (track === 'quran') {
      await expect(page.getByTestId('games-section')).toHaveCount(0);
      return;
    }

    await page.getByTestId('games-section').getByText('Play word match').first().click();
    await expect(page.getByText('Games are practice: they earn no points.')).toBeVisible();
    for (let n = 1; n <= GAME_MEANINGS.length; n++) {
      const phrase = page.locator('[data-testid^="game-phrase-"]').filter({ hasText: `عبارة ${n}` });
      await phrase.getByText(GAME_MEANINGS[n - 1], { exact: true }).click();
    }
    await page.getByTestId('game-check').click();
    await expect(page.getByTestId('game-result')).toContainText(/You matched [3-9] of \d+/);
  } finally {
    cleanUpEngage(f.competition);
  }
});

test('F-082: a parent sets the weekly family goal in the app', async ({ page }) => {
  const p = familyParent();
  await appLogin(page, p.email);
  await page.goto('/parent');
  const card = page.getByTestId('family-challenge');
  await card.getByTestId('goal-4').click();
  await expect(page.getByTestId('family-progress')).toHaveText('1 of 4 family learning days');
});

test('F-040: review a due phrase in the app (Pro); nothing to review in Quran', async ({ page }) => {
  const track = appTrack();
  const r = reviewLearner(track);
  try {
    await appLogin(page, r.email);
    await page.goto('/review');
    if (track === 'quran') {
      await expect(page.getByTestId('review-done')).toContainText('Nothing to review right now');
      return;
    }
    await expect(page.getByTestId('review-due')).toHaveText('1 phrase to review', { timeout: 20_000 });
    await page.getByTestId('review-show').click();
    await expect(page.getByTestId('review-meaning')).toHaveText('E2E Review meaning');
    await page.getByTestId('review-good').click();
    await expect(page.getByTestId('review-done')).toBeVisible({ timeout: 20_000 });
  } finally {
    cleanUpReview();
  }
});

test('F-044 and F-045: vowel marks can be turned off from the profile in the app', async ({ page }) => {
  test.skip(appTrack() === 'quran', 'Reading aids apply to Arabic phrases (Lisan Pro); never to Quran text.');
  const r = reviewLearner('pro');
  try {
    await appLogin(page, r.email);
    await page.goto('/review');
    await expect(page.getByTestId('review-card')).toContainText('مُرَاجَعَة', { timeout: 20_000 });

    await page.goto('/profile');
    const toggle = page.getByRole('switch', { name: 'Show vowel marks (tashkeel)' });
    await toggle.scrollIntoViewIfNeeded();
    const saved = page.waitForResponse((res) => res.url().includes('/me/settings') && res.request().method() === 'PATCH');
    await toggle.click();
    expect((await saved).status()).toBe(200);

    await page.goto('/review');
    await expect(page.getByTestId('review-card')).toContainText('مراجعة', { timeout: 20_000 });
    await expect(page.getByTestId('review-card')).not.toContainText('مُرَاجَعَة');
  } finally {
    cleanUpReview();
  }
});
