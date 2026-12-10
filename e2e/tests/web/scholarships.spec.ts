import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { setFlag, tinker, totp, uniqueEmail, webLogin } from '../support';

/**
 * F-098 on both websites: scholarships behind their flag (off by default), an admin awards one in the admin screen,
 * the discount comes off before VAT at checkout, and a free course enrols without paying.
 */
test.setTimeout(120_000);
test.afterEach(() => setFlag('scholarships', false));

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const base = Number(process.env.E2E_PORT_BASE ?? 8431);
const siteTrack = () => ((test.info().project.use.baseURL ?? '').includes(`:${base + 1}`) ? 'quran' : 'pro');

function adult(): string {
  const email = uniqueEmail('scholar-applicant');
  tinker(`$u=App\\Models\\User::create(['name'=>'Scholarship Applicant','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);$u->studentProfile()->create(['age_band'=>'18+']);`);
  return email;
}

/** A paid course of this site's track with an open group: [slug, cohort id, price]. */
function paidCourse(): [string, number, string] {
  const out = tinker(
    `$c=App\\Models\\Cohort::whereHas('course',fn($q)=>$q->where('is_published',true)->where('price','>',0)->whereHas('track',fn($t)=>$t->where('code','${siteTrack()}')))->get()->first(fn($x)=>$x->isEnrollable());` +
      `echo $c->course->slug.' '.$c->id.' '.$c->course->price;`,
  ).split(/\s+/);
  const [slug, id, price] = out.slice(-3);
  return [slug, Number(id), price];
}

async function adminLogin(page: Page): Promise<void> {
  await page.goto('/admin/login');
  await page.locator('input[type="email"]').fill('admin@lisan.test');
  await page.locator('input[type="password"]').first().fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.getByRole('textbox', { name: 'Enter the 6-digit code from the authenticator app' }).click();
  await page.keyboard.type(totp());
  await expect(page).toHaveURL(/\/admin\/?$/);
}

test('F-098: scholarships are hidden and closed while the flag is off', async ({ page }) => {
  setFlag('scholarships', false);
  const [slug] = paidCourse();
  await webLogin(page, adult(), 'e2e-pass-123');
  await page.goto(`/courses/${slug}?lang=en`);
  await expect(page.locator('[data-scholarship-link]')).toHaveCount(0);
  expect((await page.request.get(`/courses/${slug}/scholarship`)).status()).toBe(404);
});

test('F-098: an adult applies, an admin awards 50%, and checkout takes it off before VAT', async ({ page, browser }) => {
  setFlag('scholarships', true);
  const [slug, , price] = paidCourse();
  const email = adult();
  const reason = `E2E TEST: between jobs ${Date.now()}`;

  await webLogin(page, email, 'e2e-pass-123');
  await page.goto(`/courses/${slug}?lang=en`);
  await page.getByRole('link', { name: 'Is the fee hard for you? Ask for a scholarship' }).click();
  await expect(page.getByRole('heading', { name: 'Ask for a scholarship' })).toBeVisible();
  const results = await new AxeBuilder({ page }).withTags(WCAG).analyze();
  expect(results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical').map((v) => v.id)).toEqual([]);
  await page.getByLabel('Anything you want us to know (optional)').fill(reason);
  await page.getByRole('button', { name: 'Send the request' }).click();
  await expect(page.locator('[data-scholarship-status="pending"]')).toBeVisible();

  const admin = await browser.newPage({ baseURL: test.info().project.use.baseURL });
  await adminLogin(admin);
  await admin.goto('/admin/scholarships');
  const row = admin.getByRole('row').filter({ hasText: reason });
  await row.getByRole('button', { name: 'Award' }).click();
  await admin.getByLabel('Percent off the course fee').fill('50');
  await admin.getByRole('button', { name: 'Submit' }).click();
  await expect(row.getByText('awarded')).toBeVisible();
  await admin.close();

  await page.reload();
  await expect(page.locator('[data-scholarship-status="awarded"]')).toContainText('50% scholarship awarded');
  await page.goto(`/courses/${slug}?lang=en`);
  await page.getByRole('button', { name: 'Enroll now' }).click();
  await expect(page.locator('[data-scholarship-discount]')).toBeVisible();
  const half = (Number(price) / 2).toFixed(2);
  await expect(page.locator('[data-scholarship-discount]')).toContainText(Number(half).toLocaleString('en-US', { minimumFractionDigits: 2 }));
});

test('F-098: a free course enrols at once, with no payment and no invoice', async ({ page }) => {
  const slug = `e2e-free-${Date.now()}`;
  tinker(
    `$src=App\\Models\\Cohort::whereHas('course',fn($q)=>$q->where('is_published',true)->whereHas('track',fn($t)=>$t->where('code','${siteTrack()}')))->get()->first(fn($x)=>$x->isEnrollable());` +
      `$c=$src->course->replicate();$c->slug='${slug}';$c->price=0;$c->title_en='E2E TEST free course';$c->save();` +
      `$k=$src->replicate();$k->course_id=$c->id;$k->starts_on=now()->addWeek();$k->status='open';$k->save();`,
  );
  const email = adult();
  await webLogin(page, email, 'e2e-pass-123');
  await page.goto(`/courses/${slug}?lang=en`);
  await expect(page.locator('#enroll').getByText('Free', { exact: true })).toBeVisible();
  await page.getByRole('button', { name: 'Enroll now' }).click();
  await expect(page).toHaveURL(/\/learn\//);
  const counts = tinker(
    `$o=App\\Models\\Order::whereHas('user',fn($q)=>$q->where('email','${email}'))->firstOrFail();` +
      `echo $o->status->value.' '.$o->payments()->count().' '.App\\Models\\Invoice::where('order_id',$o->id)->count();`,
  ).split(/\s+/).slice(-3);
  expect(counts).toEqual(['paid', '0', '0']);
});
