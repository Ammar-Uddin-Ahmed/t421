import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { tinker, uniqueEmail } from '../support';

/**
 * F-095 audit in both apps (web builds): the main learner screens in English and Arabic (right to left), checked with
 * axe against WCAG 2.2 A and AA. Serious and critical findings fail. Native screen readers need people (a recorded gap).
 */
test.setTimeout(300_000);

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const base = Number(process.env.E2E_PORT_BASE ?? 8431);
const appTrack = () => ((test.info().project.use.baseURL ?? '').includes(`:${base + 11}`) ? 'quran' : 'pro');

function enrolled(track: string): { email: string; enrollment: number; lesson: number; course: string } {
  const email = uniqueEmail(`app-audit-${track}`);
  const out = tinker(
    `$u=App\\Models\\User::create(['name'=>'App Audit Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->whereNotNull('tutor_id')->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `echo $e->id.' '.$c->course->lessons()->first()->id.' '.$c->course->slug;`,
  );
  const [enrollment, lesson, course] = out.split(/\s+/).slice(-3);
  return { email, enrollment: Number(enrollment), lesson: Number(lesson), course };
}

async function audit(page: Page, route: string, lang: string): Promise<string[]> {
  await page.goto(route);
  await page.waitForLoadState('networkidle');
  const results = await new AxeBuilder({ page }).withTags(WCAG).analyze();
  return results.violations
    .filter((v) => v.impact === 'serious' || v.impact === 'critical')
    .map((v) => `${lang} ${route} ${v.id}: ${v.help} (${v.nodes.length}) ${v.nodes[0]?.html.slice(0, 120)}`);
}

async function signIn(page: Page, email: string, label: string): Promise<void> {
  await page.goto('/login');
  await page.locator('input[type="email"]').fill(email);
  await page.locator('input[type="password"]').fill('e2e-pass-123');
  await page.getByRole('button', { name: label }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

for (const lang of ['en', 'ar'] as const) {
  test(`F-095: the main learner screens pass the WCAG 2.2 AA audit (${lang})`, async ({ page }) => {
    const l = enrolled(appTrack());
    if (lang === 'ar') {
      await page.goto('/welcome');
      await page.getByText('العربية').first().click();
      await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    }
    await signIn(page, l.email, lang === 'ar' ? 'تسجيل الدخول' : 'Sign in');
    const routes = ['/', '/courses', `/course/${l.course}`, `/enrollment/${l.enrollment}`, `/enrollment/${l.enrollment}/lesson/${l.lesson}`, '/profile', '/ranks'];
    const found: string[] = [];
    for (const route of routes) found.push(...(await audit(page, route, lang)));
    expect(found).toEqual([]);
  });
}
