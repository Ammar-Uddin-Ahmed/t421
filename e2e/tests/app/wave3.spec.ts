import { expect, test, type Page } from '@playwright/test';
import {
  cleanUpCredentials,
  cleanUpInstitutions,
  cleanUpPlacement,
  cleanUpStudy,
  institutionStaff,
  placementQuestions,
  studyLearner,
  verifiedTutor,
} from '../wave3-fixtures';

/** Wave 3 in both apps (web builds): focus areas (F-064), listen mode (F-041), alphabet and placement (F-033/F-034),
 *  checked tutor credentials (F-062) and the institution portal (F-072). */

const appTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8442') ? 'quran' : 'pro');

async function appLogin(page: Page, email: string, signIn = 'Sign in'): Promise<void> {
  await page.goto('/login');
  await page.locator('input[type="email"]').fill(email);
  await page.locator('input[type="password"]').fill('e2e-pass-123');
  await page.getByRole('button', { name: signIn }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('F-064: the focus screen lists the lesson with wrong quiz answers', async ({ page }) => {
  const track = appTrack();
  const f = studyLearner(track);
  try {
    await appLogin(page, f.email);
    await page.goto('/focus');
    const spot = page.getByTestId('focus-spot').first();
    await expect(spot).toBeVisible({ timeout: 30_000 });
    await expect(spot.getByTestId('focus-quiz')).toContainText(/Quiz: \d+ of \d+ answers were wrong/);
    if (track === 'pro') await expect(spot.getByTestId('focus-phrases')).toContainText('E2E Focus phrase');
    await expect(spot.getByText('Try the quiz again')).toBeVisible();
  } finally {
    cleanUpStudy();
  }
});

test('F-041: listen mode paces the phrases hands-free (Pro); no listen button without phrases', async ({ page }) => {
  const track = appTrack();
  const f = studyLearner(track);
  try {
    await appLogin(page, f.email);
    const loaded = page.waitForResponse((r) => r.url().includes(`/enrollments/${f.enrollment}`) && r.ok(), { timeout: 30_000 });
    await page.goto(`/enrollment/${f.enrollment}/lesson/${f.lesson}`);
    await loaded;
    if (track === 'quran') {
      await page.waitForTimeout(1000);
      await expect(page.getByTestId('listen-link')).toHaveCount(0);
      return;
    }
    await page.getByTestId('listen-link').click({ timeout: 30_000 });
    await expect(page.getByTestId('listen-list')).toContainText('E2E Focus phrase', { timeout: 30_000 });
    await expect(page.getByTestId('listen-audio-note')).toContainText('Recordings play on the website');
    await page.getByTestId('listen-toggle').click();
    await expect(page.getByTestId('listen-meaning')).toBeVisible({ timeout: 10_000 });
    await expect(page.getByTestId('listen-toggle')).toContainText('Pause');
  } finally {
    cleanUpStudy();
  }
});

test('F-033 and F-034: alphabet letters and a placement result', async ({ page }) => {
  const f = studyLearner(appTrack());
  placementQuestions();
  try {
    await appLogin(page, f.email);
    await page.goto('/alphabet');
    await expect(page.getByTestId('letter-1')).toBeVisible({ timeout: 30_000 });
    await expect(page.getByTestId('letter-28')).toBeAttached();

    await page.goto('/placement');
    const right = page.getByText('E2E right', { exact: true });
    await expect(right.first()).toBeVisible({ timeout: 30_000 });
    for (let i = 0; i < 3; i++) await right.nth(i).click();
    await page.getByTestId('placement-submit').click();
    await expect(page.getByTestId('placement-result')).toBeVisible({ timeout: 30_000 });
  } finally {
    cleanUpPlacement();
    cleanUpStudy();
  }
});

test('F-062: the course screen marks a tutor with checked credentials', async ({ page }) => {
  const { slug } = verifiedTutor(appTrack());
  const f = studyLearner(appTrack());
  try {
    await appLogin(page, f.email);
    await page.goto(`/course/${slug}`);
    await expect(page.getByTestId('verified-tutor').first()).toHaveText('Credentials checked', { timeout: 30_000 });
  } finally {
    cleanUpCredentials();
    cleanUpStudy();
  }
});

test('F-072: institution staff open the portal from the profile, in Arabic', async ({ page }) => {
  const s = institutionStaff(appTrack());
  try {
    await page.goto('/welcome');
    await page.getByText('العربية').first().click();
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await appLogin(page, s.email, 'تسجيل الدخول');
    await page.goto('/profile');
    await page.getByText('بوابة المؤسسة').first().click({ timeout: 30_000 });
    await expect(page.getByTestId('institution-name')).toHaveText('أكاديمية الاختبار', { timeout: 30_000 });
    await expect(page.getByText('E2E institution class')).toBeVisible();
    await expect(page.getByText('0 من 1 أكملوا')).toBeVisible();
  } finally {
    cleanUpInstitutions();
    await page.evaluate(() => localStorage.clear());
  }
});
