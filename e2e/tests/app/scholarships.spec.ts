import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { adultLearner, setFlag, tinker } from '../support';

/**
 * F-098 in both apps (web builds): the scholarship link appears on a paid course only while the flag is on; an adult
 * sends a request, sees it waiting, then sees the award an administrator makes.
 */
test.setTimeout(120_000);
test.afterEach(() => setFlag('scholarships', false));

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const base = Number(process.env.E2E_PORT_BASE ?? 8431);
const appTrack = () => ((test.info().project.use.baseURL ?? '').includes(`:${base + 11}`) ? 'quran' : 'pro');

function paidCourseSlug(): string {
  return tinker(
    `echo App\\Models\\Course::where('is_published',true)->where('price','>',0)->whereHas('track',fn($t)=>$t->where('code','${appTrack()}'))->whereHas('cohorts')->value('slug');`,
  ).split(/\s+/).pop()!;
}

async function signIn(page: Page): Promise<string> {
  const learner = await adultLearner('App Scholarship');
  await page.goto('/login');
  await page.locator('input[type="email"]').fill(learner.email);
  await page.locator('input[type="password"]').fill(learner.password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
  return learner.email;
}

test('F-098: no scholarship link while the flag is off', async ({ page }) => {
  setFlag('scholarships', false);
  const slug = paidCourseSlug();
  await signIn(page);
  await page.goto(`/course/${slug}`);
  await expect(page.getByRole('button', { name: 'Enroll' })).toBeVisible({ timeout: 20_000 });
  await page.waitForLoadState('networkidle');
  await expect(page.getByTestId('scholarship-link')).toHaveCount(0);
});

test('F-098: an adult asks for a scholarship in the app and sees the award', async ({ page }) => {
  setFlag('scholarships', true);
  const slug = paidCourseSlug();
  const email = await signIn(page);
  await page.goto(`/course/${slug}`);
  await page.getByTestId('scholarship-link').click({ timeout: 20_000 });

  await expect(page.getByRole('heading', { name: 'Ask for a scholarship' })).toBeVisible();
  await page.getByLabel('Anything you want us to know (optional)').fill('E2E TEST app request');
  await page.getByRole('button', { name: 'Send the request' }).click();
  await expect(page.getByTestId('scholarship-pending')).toBeVisible({ timeout: 20_000 });

  await page.waitForLoadState('networkidle');
  const results = await new AxeBuilder({ page }).withTags(WCAG).analyze();
  expect(results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical').map((v) => `${v.id} ${v.nodes[0]?.html.slice(0, 100)}`)).toEqual([]);

  tinker(
    `$s=App\\Models\\Scholarship::whereHas('user',fn($q)=>$q->where('email','${email}'))->firstOrFail();` +
      `app(App\\Services\\ScholarshipService::class)->award($s, App\\Models\\User::where('role','admin')->firstOrFail(), 30);`,
  );
  await page.reload();
  await expect(page.getByTestId('scholarship-awarded')).toContainText('30% scholarship awarded', { timeout: 20_000 });
});
