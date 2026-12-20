import { expect, test, type Page } from '@playwright/test';
import { cleanUp, gradeAnswer, lmsLearner } from '../lms-fixtures';

/** Wave 2 LMS in both apps (web builds): assignments (F-070), timed exams and transcript (F-073). */

const appTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8442') ? 'quran' : 'pro');

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('F-070: hand in an assignment from the course screen and see the grade', async ({ page }) => {
  const f = lmsLearner(appTrack());
  try {
    await appLogin(page, f.email);
    await page.goto(`/enrollment/${f.enrollment}`);
    await page.getByTestId('assignments-section').getByText(f.title, { exact: true }).click();
    await expect(page.getByText('Write two sentences.')).toBeVisible();
    await page.getByTestId('assignment-body').fill('Marhaba from the app.');
    await page.getByTestId('assignment-submit').click();
    await expect(page.getByText('Your answer has been handed in.')).toBeVisible();

    gradeAnswer(f.assignment, f.email, 17);
    await page.reload();
    await expect(page.getByTestId('assignment-grade')).toContainText('17 / 20');
  } finally {
    cleanUp(f.lesson);
  }
});

test('F-073: a timed exam shows the server clock, never the answers, and lands on the transcript', async ({ page }) => {
  const f = lmsLearner(appTrack());
  try {
    await appLogin(page, f.email);
    await page.goto(`/quiz/${f.lesson}`);
    await expect(page.getByText('2 attempts left')).toBeVisible();
    await page.getByTestId('exam-start').click();
    await expect(page.getByText(/Time left \d\d:\d\d/)).toBeVisible();

    for (const option of await page.getByText('Option B', { exact: true }).all()) await option.click();
    await page.getByTestId('exam-hand-in').click();
    await expect(page.getByTestId('exam-result')).toContainText('You scored 100%');
    await expect(page.getByText('Correct', { exact: true })).toHaveCount(0);

    await page.goto('/transcript');
    await expect(page.getByTestId('transcript-course').filter({ hasText: 'E2E exam' }).first()).toContainText('100%');
  } finally {
    cleanUp(f.lesson);
  }
});
