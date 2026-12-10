import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { API, tinker, uniqueEmail } from '../support';

/**
 * F-105 lesson player in both apps (web builds): chapters, DRAFT transcript, vocabulary, DEMO label, reviewer and
 * the saved position, from the same server payload as the websites. TEST data only, no religious text.
 */

const base = Number(process.env.E2E_PORT_BASE ?? 8431);
const appTrack = () => ((test.info().project.use.baseURL ?? '').includes(`:${base + 11}`) ? 'quran' : 'pro');

function learnerWithPlayer(track: string, resumeAt = 0): { email: string; enrollment: number; lesson: number } {
  const email = uniqueEmail(`app-player-${track}`);
  const vtt = 'WEBVTT\\n\\n00:00:01.000 --> 00:00:03.000\\nTEST line one.\\n\\n00:00:04.000 --> 00:00:06.000\\nمرحبا\\n';
  const out = tinker(
    `$u=App\\Models\\User::create(['name'=>'App Player Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `$l=$c->course->lessons()->first();$l->forceFill(['video_url'=>'/demo-media/e2e.mp4','is_demo'=>true,'reviewed_by'=>null,'reviewed_at'=>null])->saveQuietly();` +
      `$l->chapters()->delete();$l->captions()->delete();$l->vocabulary()->delete();` +
      `$l->chapters()->createMany([['starts_at'=>0,'title_en'=>'TEST opening','title_ar'=>'افتتاح','sort'=>0],['starts_at'=>65,'title_en'=>'TEST second part','title_ar'=>'الجزء الثاني','sort'=>1]]);` +
      `$l->captions()->create(['locale'=>'en','vtt'=>"${vtt}",'is_draft'=>true]);` +
      `$l->vocabulary()->create(['term_ar'=>'مرحبا','transliteration'=>'marhaba','meaning_en'=>'hello','meaning_ar'=>'تحية','sort'=>0]);` +
      (resumeAt > 0 ? `App\\Models\\LessonPosition::create(['user_id'=>$u->id,'lesson_id'=>$l->id,'seconds'=>${resumeAt}]);` : '') +
      `echo $e->id.' '.$l->id;`,
  );
  const [enrollment, lesson] = out.split(/\s+/).slice(-2).map(Number);
  return { email, enrollment, lesson };
}

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

async function openLesson(page: Page, l: { enrollment: number; lesson: number }): Promise<void> {
  await page.goto(`/enrollment/${l.enrollment}/lesson/${l.lesson}`);
  await expect(page.getByTestId('lesson-player')).toBeVisible({ timeout: 20_000 });
}

test('F-105: the app lesson shows chapters, DRAFT transcript, vocabulary, DEMO label and reviewer', async ({ page }) => {
  const l = learnerWithPlayer(appTrack(), 42);
  await appLogin(page, l.email);
  await openLesson(page, l);

  await expect(page.getByTestId('lesson-demo')).toContainText('DEMO');
  await expect(page.getByTestId('lesson-resume')).toContainText('0:42');
  await expect(page.getByTestId('lesson-chapters')).toContainText('TEST second part');
  await expect(page.getByTestId('lesson-chapters')).toContainText('1:05');
  await expect(page.getByTestId('lesson-transcript')).toContainText('DRAFT');
  await page.getByRole('button', { name: 'Show transcript' }).click();
  await expect(page.getByTestId('lesson-transcript')).toContainText('TEST line one.');
  await expect(page.getByTestId('lesson-vocabulary')).toContainText('marhaba');
  await expect(page.getByTestId('lesson-review')).toContainText('has not been reviewed by a teacher yet');

  const results = await new AxeBuilder({ page }).include('[data-testid="lesson-player"]').withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
  expect(results.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target).join(', ')}`)).toEqual([]);
});

test('F-105: the app API saves the position; the end of the video starts over; strangers get 404', async ({ request }) => {
  const l = learnerWithPlayer(appTrack());
  const login = await request.post(`${API}/auth/login`, { data: { email: l.email, password: 'e2e-pass-123', device_name: 'e2e' } });
  const token = (await login.json()).token as string;
  const headers = { Authorization: `Bearer ${token}`, Accept: 'application/json' };
  const url = `${API}/enrollments/${l.enrollment}/lessons/${l.lesson}`;

  expect((await request.put(`${url}/position`, { headers, data: { seconds: 90, duration: 300 } })).status()).toBe(200);
  expect((await (await request.get(`${url}/player`, { headers })).json()).data.resume_at).toBe(90);
  expect((await (await request.put(`${url}/position`, { headers, data: { seconds: 298, duration: 300 } })).json()).resume_at).toBe(0);

  const other = learnerWithPlayer(appTrack());
  const otherLogin = await request.post(`${API}/auth/login`, { data: { email: other.email, password: 'e2e-pass-123', device_name: 'e2e' } });
  const otherHeaders = { Authorization: `Bearer ${(await otherLogin.json()).token}`, Accept: 'application/json' };
  expect((await request.get(`${url}/player`, { headers: otherHeaders })).status()).toBe(404);
});

test('F-105: the app lesson player in Arabic (RTL) is accessible', async ({ page }) => {
  const l = learnerWithPlayer(appTrack());
  await page.goto('/welcome');
  await page.getByText('العربية').first().click();
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await page.goto('/login');
  await page.locator('input[type="email"]').fill(l.email);
  await page.locator('input[type="password"]').fill('e2e-pass-123');
  await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
  await openLesson(page, l);

  await expect(page.getByTestId('lesson-chapters')).toContainText('الفصول');
  await expect(page.getByTestId('lesson-chapters')).toContainText('الجزء الثاني');
  await expect(page.getByTestId('lesson-vocabulary')).toContainText('تحية');
  await expect(page.getByTestId('lesson-transcript')).toContainText('مسودة');
  const results = await new AxeBuilder({ page }).include('[data-testid="lesson-player"]').withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
  expect(results.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target).join(', ')}`)).toEqual([]);
});
