import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { webLogin } from '../support';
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

/** Wave 3 on both websites: focus areas (F-064), listen mode (F-041), alphabet and placement (F-033/F-034),
 *  checked tutor credentials (F-062) and the institution portal with its OneRoster export (F-072/F-075). */

const siteTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8432') ? 'quran' : 'pro');

async function noAxeViolations(page: Page): Promise<void> {
  const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
  expect(results.violations.map((v) => `${v.id}: ${v.nodes.length}`)).toEqual([]);
}

test('F-064: focus areas show the lesson with wrong quiz answers, in English and Arabic', async ({ page }) => {
  const track = siteTrack();
  const f = studyLearner(track);
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto('/focus');
    await expect(page.getByRole('heading', { name: 'Focus areas', level: 1 })).toBeVisible();
    const spot = page.getByTestId('focus-spot').first();
    await expect(spot.getByTestId('focus-quiz')).toContainText(/Quiz: \d+ of \d+ answers were wrong/);
    await expect(spot.getByRole('link', { name: 'Try the quiz again' })).toHaveAttribute('href', new RegExp(`/learn/${f.enrollment}/lessons/${f.lesson}/quiz$`));
    if (track === 'pro') await expect(spot.getByTestId('focus-phrases')).toContainText('E2E Focus phrase');
    await noAxeViolations(page);

    await page.goto('/focus?lang=ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByRole('heading', { name: 'مواضع التركيز', level: 1 })).toBeVisible();
    await expect(page.getByTestId('focus-quiz').first()).toContainText('إجابات خاطئة');
    await noAxeViolations(page);
    await page.goto('/focus?lang=en');
  } finally {
    cleanUpStudy();
  }
});

test('F-041: listen mode plays the lesson phrases hands-free (Pro); no phrases means no listen link', async ({ page }) => {
  const track = siteTrack();
  const f = studyLearner(track);
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto(`/learn/${f.enrollment}/lessons/${f.lesson}`);
    if (track === 'quran') {
      await expect(page.getByTestId('listen-link')).toHaveCount(0);
      return;
    }
    await page.getByTestId('listen-link').click();
    await expect(page.getByRole('heading', { name: 'Listen mode' })).toBeVisible();
    await expect(page.getByTestId('listen-list')).toContainText('E2E Focus phrase');
    const toggle = page.getByTestId('listen-toggle');
    await expect(toggle).toHaveAttribute('aria-pressed', 'false');
    await toggle.click();
    await expect(toggle).toHaveAttribute('aria-pressed', 'true');
    await expect(page.getByTestId('listen-meaning')).toBeVisible({ timeout: 15_000 });
    await toggle.click();
    await expect(toggle).toHaveAttribute('aria-pressed', 'false');
    await noAxeViolations(page);

    await page.goto(`/learn/${f.enrollment}/lessons/${f.lesson}/listen?lang=ar`);
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByRole('heading', { name: 'وضع الاستماع' })).toBeVisible();
    await noAxeViolations(page);
    await page.goto('/focus?lang=en');
  } finally {
    cleanUpStudy();
  }
});

test('F-033 and F-034: the alphabet and a placement test that suggests a CEFR level', async ({ page }) => {
  const f = studyLearner(siteTrack());
  placementQuestions();
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto('/alphabet');
    await expect(page.getByTestId('letter-1')).toBeVisible();
    await expect(page.getByTestId('letter-28')).toBeVisible();
    await noAxeViolations(page);

    await page.goto('/placement');
    for (const n of [1, 2, 3]) {
      await page.locator('fieldset', { hasText: `E2E placement ${n}` }).getByLabel('E2E right').check();
    }
    await page.getByRole('button', { name: 'See my level' }).click();
    await expect(page.getByTestId('placement-result')).toContainText(/Your level: (A1|A2|B1|B2|C1|C2)/);
    await noAxeViolations(page);

    await page.goto('/placement?lang=ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByTestId('placement-result')).toBeVisible();
    await noAxeViolations(page);
    await page.goto('/placement?lang=en');
  } finally {
    cleanUpPlacement();
    cleanUpStudy();
  }
});

test('F-062: a tutor with checked credentials is marked on the course page', async ({ page }) => {
  const { slug } = verifiedTutor(siteTrack());
  try {
    await page.goto(`/courses/${slug}?lang=en`);
    await expect(page.getByTestId('verified-tutor').first()).toContainText('Credentials checked');
    await page.goto(`/courses/${slug}?lang=ar`);
    await expect(page.getByTestId('verified-tutor').first()).toContainText('تم التحقق من المؤهلات');
    await noAxeViolations(page);
    await page.goto(`/courses/${slug}?lang=en`);
  } finally {
    cleanUpCredentials();
  }
});

test('F-072 and F-075: institution staff see their cohorts and download the OneRoster export', async ({ page }) => {
  const s = institutionStaff(siteTrack());
  try {
    await webLogin(page, s.email, 'e2e-pass-123');
    await page.goto('/dashboard');
    await page.getByTestId('institution-link').click();
    await expect(page.getByTestId('institution-name')).toHaveText(s.name);
    await expect(page.getByTestId('institution-cohorts')).toContainText('E2E institution class');
    await expect(page.getByTestId('institution-cohorts')).toContainText('0 of 1 completed');
    await expect(page.getByTestId('institution-cohorts')).not.toContainText('Institution Learner');
    await noAxeViolations(page);

    const [download] = await Promise.all([page.waitForEvent('download'), page.getByTestId('oneroster-export').click()]);
    expect(download.suggestedFilename()).toMatch(/^oneroster-e2e-academy-.*\.zip$/);

    await page.goto('/institution?lang=ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByRole('link', { name: 'تصدير OneRoster ‏(CSV)' })).toBeVisible();
    await noAxeViolations(page);
    await page.goto('/institution?lang=en');
  } finally {
    cleanUpInstitutions();
  }
});
