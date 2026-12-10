import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { tinker, totp, uniqueEmail, webLogin } from '../support';

/** F-062 on both websites: an admin checks a teacher's credential and verifies them; learners see it and rate. */

const base = Number(process.env.E2E_PORT_BASE ?? 8431);
const siteTrack = () => ((test.info().project.use.baseURL ?? '').includes(`:${base + 1}`) ? 'quran' : 'pro');

async function adminLogin(page: Page): Promise<void> {
  await page.goto('/admin/login');
  await page.locator('input[type="email"]').fill('admin@lisan.test');
  await page.locator('input[type="password"]').first().fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.getByRole('textbox', { name: 'Enter the 6-digit code from the authenticator app' }).click();
  await page.keyboard.type(totp());
  await expect(page).toHaveURL(/\/admin\/?$/);
}

/** An adult learner in a group of this site's track, taught by a verified teacher. */
function learnerInGroup(track: string): { email: string; enrollment: number; tutor: number } {
  const email = uniqueEmail(`rater-${track}`);
  const out = tinker(
    `$u=App\\Models\\User::create(['name'=>'Rating Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->whereNotNull('tutor_id')->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `echo $e->id.' '.$c->tutor_id;`,
  );
  const [enrollment, tutor] = out.split(/\s+/).slice(-2).map(Number);
  return { email, enrollment, tutor };
}

test('F-062: an admin checks a credential and verifies a teacher; an unverified teacher cannot be given a group', async ({ page }) => {
  const email = uniqueEmail('teacher');
  const profile = tinker(
    `$u=App\\Models\\User::create(['name'=>'E2E Teacher','email'=>'${email}','password'=>'e2e-pass-123','role'=>'tutor','email_verified_at'=>now()]);` +
      `echo $u->tutorProfile()->create([])->id;`,
  ).split(/\s+/).pop();

  const refused = tinker(
    `try{App\\Models\\Cohort::query()->first()->update(['tutor_id'=>App\\Models\\User::where('email','${email}')->value('id')]);echo 'saved';}catch(Illuminate\\Validation\\ValidationException $e){echo 'refused';}`,
  );
  expect(refused.endsWith('refused')).toBe(true);

  await adminLogin(page);
  await page.goto(`/admin/teachers/${profile}/edit?lang=en`);
  await page.getByRole('button', { name: 'Add a credential' }).click();
  await page.getByLabel('Kind').selectOption({ label: 'Ijazah' }).catch(async () => {
    await page.getByLabel('Kind').click();
    await page.getByRole('option', { name: 'Ijazah' }).click();
  });
  await page.getByLabel('Title').fill('TEST teaching ijazah');
  await page.getByLabel('Expires on (leave empty if it does not expire)').fill('2030-01-31');
  await page.getByRole('button', { name: 'Submit' }).click();
  const row = page.getByRole('row').filter({ hasText: 'TEST teaching ijazah' });
  await row.getByRole('button', { name: 'Mark checked' }).click();
  await page.getByLabel('Where the checked document is kept').fill('E2E: HR file 12');
  await page.getByRole('button', { name: 'Submit' }).click();
  await expect(row.getByText('E2E: HR file 12')).toBeVisible();
  await expect(row).toContainText('2030');

  await page.getByRole('button', { name: 'Verify' }).first().click();
  await page.getByRole('button', { name: 'Submit' }).click();
  await expect
    .poll(() => tinker(`echo App\\Models\\TutorProfile::find(${profile})->verification_status;`).split(/\s+/).pop())
    .toBe('verified');
});

test('F-062: learners see a verified teacher, rate with stars, and the page is accessible in both languages', async ({ page }) => {
  const l = learnerInGroup(siteTrack());
  await webLogin(page, l.email, 'e2e-pass-123');
  await page.goto(`/learn/${l.enrollment}?lang=en`);
  const trust = page.locator('[data-teacher-trust]');
  await expect(trust.locator('[data-teacher-verified]')).toContainText('Verified teacher');

  await trust.getByRole('radio', { name: '4 stars' }).check({ force: true });
  await trust.getByRole('button', { name: 'Save rating' }).click();
  await expect(page.getByText('Thank you. Your rating is saved.')).toBeVisible();
  const stars = tinker(`echo App\\Models\\TutorRating::where('tutor_id',${l.tutor})->where('learner_id',App\\Models\\User::where('email','${l.email}')->value('id'))->value('stars');`);
  expect(stars.endsWith('4')).toBe(true);

  for (const lang of ['en', 'ar']) {
    await page.goto(`/learn/${l.enrollment}?lang=${lang}`);
    if (lang === 'ar') await expect(trust).toContainText('معلّم موثَّق');
    const results = await new AxeBuilder({ page }).include('[data-teacher-trust]').withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
    expect(results.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target).join(', ')}`)).toEqual([]);
  }
});

test('F-062: a child account sees no rating form and the server refuses a child rating', async ({ page }) => {
  const email = uniqueEmail('child-rater');
  const out = tinker(
    `$u=App\\Models\\User::create(['name'=>'Child Rater','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'9-12']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${siteTrack()}'))->whereNotNull('tutor_id')->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);echo $e->id.' '.$c->tutor_id;`,
  );
  const [enrollment, tutor] = out.split(/\s+/).slice(-2).map(Number);
  await webLogin(page, email, 'e2e-pass-123');
  await page.goto(`/learn/${enrollment}?lang=en`);
  await expect(page.locator('[data-teacher-verified]')).toBeVisible();
  await expect(page.locator('[data-teacher-rate]')).toHaveCount(0);

  const status = await page.evaluate(async (url) => {
    const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')!.content;
    const r = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ stars: 5 }) });
    return r.status;
  }, `/teachers/${tutor}/rating`);
  expect(status).toBe(422);
});
