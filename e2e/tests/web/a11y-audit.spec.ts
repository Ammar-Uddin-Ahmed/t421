import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { tinker, uniqueEmail, webLogin } from '../support';

/**
 * F-095 audit on both websites: every main public and learner page, in English and Arabic (right to left), checked
 * with axe against WCAG 2.2 A and AA. Serious and critical findings fail. Also checks the skip link with a keyboard.
 */
test.setTimeout(300_000);

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const base = Number(process.env.E2E_PORT_BASE ?? 8431);
const siteTrack = () => ((test.info().project.use.baseURL ?? '').includes(`:${base + 1}`) ? 'quran' : 'pro');

async function audit(page: Page, path: string, lang: string): Promise<string[]> {
  const sep = path.includes('?') ? '&' : '?';
  const response = await page.goto(`${path}${sep}lang=${lang}`);
  expect(response?.status(), path).toBeLessThan(400);
  await page.waitForLoadState('networkidle');
  const results = await new AxeBuilder({ page }).withTags(WCAG).analyze();
  return results.violations
    .filter((v) => v.impact === 'serious' || v.impact === 'critical')
    .map((v) => `${lang} ${path} ${v.id}: ${v.help} (${v.nodes.length}) ${v.nodes[0]?.target.join(' ')}`);
}

function enrolled(track: string): { email: string; enrollment: number; lesson: number; course: string } {
  const email = uniqueEmail(`audit-${track}`);
  const out = tinker(
    `$u=App\\Models\\User::create(['name'=>'Audit Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->whereNotNull('tutor_id')->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `echo $e->id.' '.$c->course->lessons()->first()->id.' '.$c->course->slug;`,
  );
  const [enrollment, lesson, course] = out.split(/\s+/).slice(-3);
  return { email, enrollment: Number(enrollment), lesson: Number(lesson), course };
}

test('F-095: the skip link is the first stop for a keyboard and moves focus to the main content', async ({ page }) => {
  await page.goto('/?lang=en');
  await page.keyboard.press('Tab');
  const skip = page.locator('[data-skip-link]');
  await expect(skip).toBeFocused();
  await expect(skip).toBeVisible();
  await page.keyboard.press('Enter');
  await expect(page.locator('main#main')).toBeFocused();
});

test('F-095: public pages pass the WCAG 2.2 AA audit in English and Arabic', async ({ page }) => {
  const track = siteTrack();
  const course = tinker(`echo App\\Models\\Course::whereHas('track',fn($q)=>$q->where('code','${track}'))->where('is_published',true)->value('slug');`).split(/\s+/).pop();
  const paths = ['/', `/tracks/${track === 'quran' ? 'quran' : 'professionals'}`, `/courses/${course}`, '/login', '/register', '/forgot-password', '/credits', '/third-parties', '/accessibility'];
  const found: string[] = [];
  for (const lang of ['en', 'ar']) {
    for (const path of paths) found.push(...(await audit(page, path, lang)));
  }
  expect(found).toEqual([]);
});

test('F-095: learner pages pass the WCAG 2.2 AA audit in English and Arabic', async ({ page }) => {
  const l = enrolled(siteTrack());
  await webLogin(page, l.email, 'e2e-pass-123');
  const paths = ['/dashboard', `/learn/${l.enrollment}`, `/learn/${l.enrollment}/lessons/${l.lesson}`, `/learn/${l.enrollment}/lessons/${l.lesson}/quiz`, '/account', '/leaderboard', '/chat'];
  const found: string[] = [];
  for (const lang of ['en', 'ar']) {
    for (const path of paths) {
      // A lesson without a quiz answers 404; skip it rather than fail the audit.
      if (path.endsWith('/quiz') && (await page.request.get(path)).status() === 404) continue;
      found.push(...(await audit(page, path, lang)));
    }
  }
  expect(found).toEqual([]);
});
