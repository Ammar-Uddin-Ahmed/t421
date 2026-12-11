import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { webLogin } from '../support';
import { GAME_MEANINGS, cleanUpEngage, cleanUpReview, completeLesson, engageLearner, familyParent, reviewLearner } from '../engage-fixtures';

/** Wave 2 engagement on both websites: badges (F-080), family challenge (F-082), class competitions (F-083), word match (F-086). */

const siteTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8432') ? 'quran' : 'pro');

async function noAxeViolations(page: Page): Promise<void> {
  const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
  expect(results.violations.map((v) => `${v.id}: ${v.nodes.length}`)).toEqual([]);
}

test('F-080: a badge is earned for the first lesson and shown in English and Arabic', async ({ page }) => {
  const f = engageLearner(siteTrack());
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto('/badges');
    await expect(page.getByRole('heading', { name: 'My badges' })).toBeVisible();
    await expect(page.getByTestId('badge-first_lesson')).toHaveAttribute('data-earned', 'false');
    await noAxeViolations(page);

    completeLesson(f.enrollment, f.lesson);
    await page.reload();
    await expect(page.getByTestId('badge-first_lesson')).toHaveAttribute('data-earned', 'true');
    await expect(page.getByText('1 of 8 earned')).toBeVisible();

    await page.goto('/badges?lang=ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByRole('heading', { name: 'أوسمتي' })).toBeVisible();
    await expect(page.getByTestId('badge-first_lesson')).toContainText('الخطوة الأولى');
    await noAxeViolations(page);
    await page.goto('/badges?lang=en');
  } finally {
    cleanUpEngage(f.competition);
  }
});

test('F-083: the course page shows the class competition by class, never by learner', async ({ page }) => {
  const f = engageLearner(siteTrack());
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto(`/learn/${f.enrollment}`);
    const card = page.getByTestId('competition-card').filter({ hasText: f.title });
    await expect(card).toBeVisible();
    await expect(card).toContainText('your class');
    await expect(card).toContainText('E2E rival class');
    await expect(card).not.toContainText('Engage Learner');
    await noAxeViolations(page);
  } finally {
    cleanUpEngage(f.competition);
  }
});

test('F-086: word match on reviewed phrases (Pro); never offered on the Quran site', async ({ page }) => {
  const track = siteTrack();
  const f = engageLearner(track);
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    if (track === 'quran') {
      await page.goto(`/learn/${f.enrollment}/lessons/${f.lesson}`);
      await expect(page.getByTestId('game-link')).toHaveCount(0);
      expect((await page.goto(`/learn/${f.enrollment}/lessons/${f.lesson}/game`))?.status()).toBe(404);
      return;
    }

    await page.goto(`/learn/${f.enrollment}/lessons/${f.lesson}`);
    await page.getByTestId('game-link').click();
    await expect(page.getByRole('heading', { name: 'Word match' })).toBeVisible();
    await expect(page.getByText('they earn no points')).toBeVisible();
    await noAxeViolations(page);

    const selects = page.locator('select[name^="answers"]');
    const count = await selects.count();
    for (let i = 0; i < count; i++) {
      const label = await selects.nth(i).evaluate((el) => document.querySelector(`label[for="${el.id}"]`)?.textContent ?? '');
      const n = Number(label.match(/عبارة (\d)/)?.[1] ?? 0);
      if (n >= 1) await selects.nth(i).selectOption(GAME_MEANINGS[n - 1]);
    }
    await page.getByRole('button', { name: 'Check my answers' }).click();
    await expect(page.getByTestId('game-result')).toContainText(/You matched [1-9]\d* of \d+/);
    await expect(page.getByText(/Your best: \d+ of \d+/)).toBeVisible();
  } finally {
    cleanUpEngage(f.competition);
  }
});

test('F-082: a parent sets the family goal and sees the family learning days', async ({ page }) => {
  const p = familyParent();
  await webLogin(page, p.email, 'e2e-pass-123');
  await page.goto('/parent');
  const card = page.getByTestId('family-challenge');
  await card.getByLabel('Learning days this week').selectOption('3');
  await card.getByRole('button', { name: 'Start the challenge' }).click();
  await expect(page.getByRole('status').first()).toContainText('Family goal saved for this week.');
  await expect(page.getByTestId('family-progress')).toHaveText('1 of 3 family learning days');
  await noAxeViolations(page);
});

test('F-040: a due phrase is reviewed and scheduled again; English and Arabic', async ({ page }) => {
  const track = siteTrack();
  const r = reviewLearner(track);
  try {
    await webLogin(page, r.email, 'e2e-pass-123');
    await page.goto('/review');
    await expect(page.getByRole('heading', { name: 'Review', exact: true })).toBeVisible();
    if (track === 'quran') {
      await expect(page.getByTestId('review-done')).toContainText('Nothing to review right now');
      await noAxeViolations(page);
      return;
    }
    await expect(page.getByTestId('review-due')).toHaveText('1 phrase to review');
    await page.getByText('Show the meaning').click();
    await expect(page.getByTestId('review-meaning')).toHaveText('E2E Review meaning');
    await noAxeViolations(page);
    await page.getByRole('button', { name: 'Good', exact: true }).click();
    await expect(page.getByTestId('review-done')).toBeVisible();

    await page.goto('/review?lang=ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByTestId('review-done')).toContainText('لا شيء للمراجعة الآن');
    await page.goto('/review?lang=en');
  } finally {
    cleanUpReview();
  }
});

test('F-044 and F-045: a learner hides vowel marks and transliteration from the account page', async ({ page }) => {
  test.skip(siteTrack() === 'quran', 'Reading aids apply to Arabic phrases (Lisan Pro); never to Quran text.');
  const r = reviewLearner('pro');
  try {
    await webLogin(page, r.email, 'e2e-pass-123');
    await page.goto('/review');
    await expect(page.getByTestId('review-card')).toContainText('مُرَاجَعَة');

    await page.goto('/account');
    await page.getByRole('switch', { name: 'Show vowel marks (tashkeel)' }).uncheck({ force: true });
    await page.getByRole('switch', { name: 'Show transliteration' }).uncheck({ force: true });
    await noAxeViolations(page);
    await page.getByRole('button', { name: 'Save changes' }).click();

    await page.goto('/review');
    await expect(page.getByTestId('review-card')).toContainText('مراجعة');
    await expect(page.getByTestId('review-card')).not.toContainText('مُرَاجَعَة');
  } finally {
    cleanUpReview();
  }
});
