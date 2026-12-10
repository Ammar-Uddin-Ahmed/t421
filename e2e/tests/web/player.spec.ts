import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { tinker, uniqueEmail, webLogin } from '../support';

/**
 * F-105 lesson player on both websites: chapters, DRAFT captions and transcript, vocabulary, materials, reviewer,
 * DEMO label and resume. TEST data only (everyday words, no religious text). On the Quran site the same structure
 * runs with TEST data; real Quran-track content waits for the board.
 */

const base = Number(process.env.E2E_PORT_BASE ?? 8431);
const siteTrack = () => ((test.info().project.use.baseURL ?? '').includes(`:${base + 1}`) ? 'quran' : 'pro');

/** A learner enrolled in this site's track, and the first lesson of the course filled with TEST player data. */
function learnerWithPlayer(track: string, resumeAt = 0): { email: string; enrollment: number; lesson: number } {
  const email = uniqueEmail(`player-${track}`);
  const vtt = 'WEBVTT\\n\\n00:00:01.000 --> 00:00:03.000\\nTEST line one.\\n\\n00:00:04.000 --> 00:00:06.000\\nمرحبا\\n';
  const out = tinker(
    `$u=App\\Models\\User::create(['name'=>'Player Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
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

async function openLesson(page: Page, l: { email: string; enrollment: number; lesson: number }, lang = 'en'): Promise<void> {
  await webLogin(page, l.email, 'e2e-pass-123');
  await page.goto(`/learn/${l.enrollment}/lessons/${l.lesson}?lang=${lang}`);
}

test('F-105: the lesson player shows chapters, DRAFT captions, transcript, vocabulary, DEMO label and reviewer', async ({ page }) => {
  const l = learnerWithPlayer(siteTrack());
  await openLesson(page, l);

  await expect(page.locator('[data-demo-lesson]')).toContainText('DEMO');
  await expect(page.locator('video[preload="none"] track[kind="captions"][srclang="en"]')).toHaveCount(1);
  await expect(page.locator('[data-captions-draft]')).toContainText('not yet checked by a person');

  const chapters = page.getByRole('region', { name: 'Chapters' }).or(page.locator('[data-chapters]'));
  await expect(chapters.getByRole('button', { name: /1:05\s+TEST second part/ })).toBeVisible();

  await page.locator('[data-transcript] summary').click();
  await expect(page.locator('[data-transcript]').getByRole('button', { name: /TEST line one\./ })).toBeVisible();
  await expect(page.locator('[data-transcript] [lang="ar"]').first()).toHaveText('مرحبا');

  await expect(page.locator('[data-vocabulary]')).toContainText('marhaba');
  await expect(page.locator('[data-lesson-review]')).toContainText('has not been reviewed by a teacher yet');

  // The caption file is served to the enrolled learner only.
  const vtt = await page.request.get(`/learn/${l.enrollment}/lessons/${l.lesson}/captions/en.vtt`);
  expect(vtt.status()).toBe(200);
  expect(await vtt.text()).toContain('WEBVTT');

  // Marking the lesson reviewed names the reviewer to learners; editing the lesson clears it again.
  tinker(`App\\Models\\Lesson::find(${l.lesson})->markReviewedBy(App\\Models\\User::where('email','admin@lisan.test')->first());`);
  await page.reload();
  await expect(page.locator('[data-lesson-review]')).toContainText('Reviewed by');
});

test('F-105: the player saves the position and offers to resume or start over', async ({ page }) => {
  const l = learnerWithPlayer(siteTrack(), 42);
  await openLesson(page, l);
  await expect(page.locator('[data-resume]')).toContainText('Press play to continue from 0:42.');
  await expect(page.locator('[data-resume]').getByRole('button', { name: 'Start over' })).toBeVisible();

  // The page saves through the same endpoint the player script uses (CSRF and session cookie).
  const status = await page.evaluate(async (url) => {
    const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')!.content;
    const r = await fetch(url, { method: 'PUT', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ seconds: 90, duration: 300 }) });
    return r.status;
  }, `/learn/${l.enrollment}/lessons/${l.lesson}/position`);
  expect(status).toBe(200);
  await page.reload();
  await expect(page.locator('[data-resume]')).toContainText('1:30');
});

test('F-105: a stranger gets nothing from another learner\'s lesson', async ({ page }) => {
  const owner = learnerWithPlayer(siteTrack());
  const stranger = learnerWithPlayer(siteTrack());
  await webLogin(page, stranger.email, 'e2e-pass-123');
  expect((await page.request.get(`/learn/${owner.enrollment}/lessons/${owner.lesson}`)).status()).toBe(404);
  expect((await page.request.get(`/learn/${owner.enrollment}/lessons/${owner.lesson}/captions/en.vtt`)).status()).toBe(404);
});

test('F-105: the lesson player is accessible in English and in Arabic (RTL)', async ({ page }) => {
  const l = learnerWithPlayer(siteTrack());
  for (const lang of ['en', 'ar']) {
    await openLesson(page, l, lang);
    if (lang === 'ar') {
      await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
      await expect(page.locator('[data-chapters]')).toContainText('الجزء الثاني');
      await expect(page.locator('[data-vocabulary]')).toContainText('تحية');
    }
    await page.locator('[data-transcript] summary').click();
    const results = await new AxeBuilder({ page }).include('[data-lesson-player]').withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
    expect(results.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target).join(', ')}`)).toEqual([]);
    await page.context().clearCookies();
  }
});
