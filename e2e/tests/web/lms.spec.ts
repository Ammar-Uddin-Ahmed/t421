import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { tinker, uniqueEmail, webLogin } from '../support';
import { cleanUp, gradeAnswer, lmsLearner } from '../lms-fixtures';

/** Wave 2 LMS on both websites: assignments (F-070), timed exams and transcript (F-073), certificate (F-074), groups (F-076). */

const siteTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8432') ? 'quran' : 'pro');

async function noAxeViolations(page: Page): Promise<void> {
  const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
  expect(results.violations.map((v) => `${v.id}: ${v.nodes.length}`)).toEqual([]);
}

test('F-070: a learner hands in an assignment and sees the grade', async ({ page }) => {
  const f = lmsLearner(siteTrack());
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto(`/learn/${f.enrollment}`);
    await page.getByTestId('assignments-card').getByRole('link', { name: new RegExp(f.title) }).click();
    await expect(page.getByText('Write two sentences.')).toBeVisible();
    await noAxeViolations(page);

    await page.getByLabel('Your answer').fill('Marhaba. Ana min Lisan.');
    await page.getByRole('button', { name: 'Hand in' }).click();
    await expect(page.getByRole('status')).toContainText('Your answer has been handed in.');

    gradeAnswer(f.assignment, f.email, 18);
    await page.reload();
    await expect(page.getByTestId('assignment-grade')).toContainText('18 / 20');
    await expect(page.getByLabel('Your answer')).toHaveCount(0);
  } finally {
    cleanUp(f.lesson);
  }
});

test('F-073: a timed exam keeps its clock on reload, hides the answers and appears on the transcript', async ({ page }) => {
  const f = lmsLearner(siteTrack());
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto(`/learn/${f.enrollment}/lessons/${f.lesson}/quiz`);
    await expect(page.getByText('2 attempts left')).toBeVisible();
    await page.getByRole('button', { name: 'Start the exam' }).click();
    await expect(page.getByRole('timer')).toContainText('Time left');
    await page.reload();
    await expect(page.getByRole('timer')).toContainText(/0?9:\d\d|10:00/);

    for (const q of await page.getByRole('group').all()) await q.getByText('Option B').click();
    await noAxeViolations(page);
    await page.getByRole('button', { name: 'Hand in the exam' }).click();
    await expect(page.getByTestId('exam-result')).toContainText('You scored 100%');
    await expect(page.getByText('Correct', { exact: true })).toHaveCount(0);

    await page.goto('/transcript');
    await expect(page.getByTestId('transcript-course').filter({ hasText: 'E2E exam' })).toContainText('100%');
    await noAxeViolations(page);
  } finally {
    cleanUp(f.lesson);
  }
});

test('F-074: finishing every lesson and the exam issues a certificate; strangers see initials only', async ({ page, browser }) => {
  const f = lmsLearner(siteTrack());
  try {
    // Every lesson done through the app's own service, then the exam passed in the browser.
    tinker(
      `$e=App\\Models\\Enrollment::findOrFail(${f.enrollment});foreach($e->course->lessons as $l){$e->completedLessons()->syncWithoutDetaching([$l->id=>['completed_at'=>now()]]);}$e->recalculateProgress();`,
    );
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto(`/learn/${f.enrollment}/lessons/${f.lesson}/quiz`);
    await page.getByRole('button', { name: 'Start the exam' }).click();
    for (const q of await page.getByRole('group').all()) await q.getByText('Option B').click();
    await page.getByRole('button', { name: 'Hand in the exam' }).click();

    await page.goto(`/learn/${f.enrollment}`);
    await page.getByTestId('certificate-card').getByRole('link', { name: 'View certificate' }).click();
    await expect(page.getByTestId('certificate-name')).toHaveText('Lms Learner');
    await noAxeViolations(page);
    const url = page.url();

    const stranger = await browser.newPage();
    await stranger.goto(url);
    await expect(stranger.getByTestId('certificate-name')).toHaveText('LL');
    await stranger.close();
  } finally {
    cleanUp(f.lesson);
  }
});

test('F-073: the new pages read right to left in Arabic', async ({ page }) => {
  const f = lmsLearner(siteTrack());
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto('/transcript?lang=ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByRole('heading', { name: 'سجلي الدراسي' })).toBeVisible();
    await page.goto(`/learn/${f.enrollment}/assignments/${f.assignment}`);
    await expect(page.getByRole('button', { name: 'تسليم' })).toBeVisible();
    await noAxeViolations(page);
  } finally {
    cleanUp(f.lesson);
    await page.goto('/lang/en');
  }
});

test('F-076: a women-only group asks for the optional gender setting before enrolment', async ({ page }) => {
  const email = uniqueEmail('group');
  const cohort = tinker(
    `$u=App\\Models\\User::create(['name'=>'Group Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${siteTrack()}'))->where('status','open')->first();` +
      `$n=$c->replicate();$n->name='Women only E2E';$n->audience='women';$n->save();echo $n->id;`,
  ).split(/\s+/).pop();
  try {
    await webLogin(page, email, 'e2e-pass-123');
    const enrol = () => page.evaluate(async (id) => {
      const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')!.content;
      const res = await fetch(`/enroll/${id}`, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } });
      return res.status;
    }, cohort);

    await page.goto('/account');
    expect(await enrol()).toBe(422);

    await page.getByLabel('Gender (optional)').selectOption('female');
    await page.getByRole('button', { name: /Save/ }).first().click();
    await expect(page.getByText('Profile updated.')).toBeVisible();
    expect(await enrol()).toBe(200);
  } finally {
    tinker(`App\\Models\\Order::where('cohort_id',${cohort})->delete();App\\Models\\Cohort::whereKey(${cohort})->forceDelete();`);
  }
});
