import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { tinker, uniqueEmail } from '../support';

/** F-062 in both apps (web builds): the group page shows a verified teacher; adults rate with stars, children cannot. */

const base = Number(process.env.E2E_PORT_BASE ?? 8431);
const appTrack = () => ((test.info().project.use.baseURL ?? '').includes(`:${base + 11}`) ? 'quran' : 'pro');

function learnerInGroup(track: string, band = '18+'): { email: string; enrollment: number; tutor: number } {
  const email = uniqueEmail(`app-rater-${track}`);
  const out = tinker(
    `$u=App\\Models\\User::create(['name'=>'App Rater','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'${band}']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->whereNotNull('tutor_id')->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `echo $e->id.' '.$c->tutor_id;`,
  );
  const [enrollment, tutor] = out.split(/\s+/).slice(-2).map(Number);
  return { email, enrollment, tutor };
}

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('F-062: an adult sees a verified teacher and rates with stars', async ({ page }) => {
  const l = learnerInGroup(appTrack());
  await appLogin(page, l.email);
  await page.goto(`/enrollment/${l.enrollment}`);
  const trust = page.getByTestId('teacher-trust');
  await expect(trust).toContainText('Verified teacher', { timeout: 20_000 });

  await trust.getByRole('radio', { name: '5 stars' }).click();
  await trust.getByRole('button', { name: 'Save rating' }).click();
  await expect(trust).toContainText('Thank you. Your rating is saved.');
  const stars = tinker(`echo App\\Models\\TutorRating::where('tutor_id',${l.tutor})->where('learner_id',App\\Models\\User::where('email','${l.email}')->value('id'))->value('stars');`);
  expect(stars.endsWith('5')).toBe(true);

  const results = await new AxeBuilder({ page }).include('[data-testid="teacher-trust"]').withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
  expect(results.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target).join(', ')}`)).toEqual([]);
});

test('F-062: a child sees the badge but no rating stars', async ({ page }) => {
  const l = learnerInGroup(appTrack(), '9-12');
  await appLogin(page, l.email);
  await page.goto(`/enrollment/${l.enrollment}`);
  const trust = page.getByTestId('teacher-trust');
  await expect(trust).toContainText('Verified teacher', { timeout: 20_000 });
  await expect(trust.getByRole('radio')).toHaveCount(0);
});
