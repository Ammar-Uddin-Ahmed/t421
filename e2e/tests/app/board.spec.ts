import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { adultLearner, childLearner, setFlag, tinker } from '../support';

/** Board tooling in both apps (F-061, F-039, F-066). TEST text only; no religious text. */

async function appLogin(page: Page, email: string, password: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill(password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

async function open(page: Page, route: string): Promise<void> {
  await page.goto(route);
  await page.waitForLoadState('networkidle');
}

/** A published TEST item approved by two test scholars. Returns its id. */
function publishedItem(title: string): string {
  return tinker(
    `$admin=App\\Models\\User::where('email','admin@lisan.test')->first();$svc=app(App\\Services\\ScholarService::class);$r=app(App\\Services\\ContentReviewService::class);` +
      `$i=$r->create(['area'=>'akhlaq','title_en'=>'${title}','body'=>['en'=>'TEST BODY, not religious text'],'is_demo'=>true],$admin);$r->submit($i,$admin);` +
      `foreach([1,2] as $n){$u=App\\Models\\User::create(['name'=>'App Test Scholar','email'=>'app-scholar-'.uniqid().'@e2e.test','password'=>'x']);` +
      `$p=$svc->register($u,['display_name'=>'App Test Scholar '.$n,'specialisations'=>['aqidah'],'qualifications'=>'TEST'],$admin);$svc->verify($p,$admin,'TEST evidence');$r->review($i->fresh(),$u->fresh(),'approve');}` +
      `$r->publish($i->fresh(),$admin);echo $i->id;`,
  ).split(/\s+/).pop()!;
}

test.afterEach(() => {
  setFlag('religious_content', false);
  setFlag('scholar_questions', false);
});

test('F-061: an adult asks a scholar from Me; children never see it', async ({ page }) => {
  const learner = await adultLearner();
  await appLogin(page, learner.email, learner.password);
  await page.getByRole('tab', { name: 'Me', exact: true }).click();
  await expect(page.getByText('Ask a scholar')).toHaveCount(0);

  setFlag('scholar_questions', true);
  await open(page, '/profile');
  await page.getByText('Ask a scholar').first().click();
  await page.getByLabel('Your question').fill(`APP TEST question ${Date.now()}`);
  await page.getByRole('button', { name: 'Send the question' }).click();
  await expect(page.getByText('Your question was sent.', { exact: false })).toBeVisible();
  await expect(page.getByText('Waiting for a scholar').first()).toBeVisible();

  const child = childLearner();
  await page.evaluate(() => localStorage.clear());
  await appLogin(page, child.email, child.password);
  await open(page, '/ask-a-scholar');
  await expect(page).not.toHaveURL(/ask-a-scholar/);
});

test('F-039 and F-066: published content shows its reviewers and can be reported', async ({ page }) => {
  const title = `APP TEST ITEM ${Date.now()}`;
  const id = publishedItem(title);
  const learner = await adultLearner();
  await appLogin(page, learner.email, learner.password);

  await open(page, `/content/${id}`);
  await expect(page).not.toHaveURL(new RegExp(`/content/${id}`));

  setFlag('religious_content', true);
  await open(page, `/content/${id}`);
  await expect(page.getByRole('heading', { name: title })).toBeVisible();
  await expect(page.getByText('DEMO content for testing, not for learning')).toBeVisible();
  await expect(page.getByText('Reviewed by')).toBeVisible();
  await expect(page.getByText(/App Test Scholar 1/)).toBeVisible();
  const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
  const blocking = r.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
  expect(blocking.map((v) => `${v.id}: ${(v.nodes[0]?.failureSummary ?? '').split('\n')[1] ?? ''} at ${v.nodes[0]?.target.join(' ')}`)).toEqual([]);

  await page.getByRole('button', { name: 'Source or reference' }).click();
  await page.getByLabel('What is wrong?').fill('APP TEST: the reference looks wrong');
  await page.getByRole('button', { name: 'Send the report' }).click();
  await expect(page.getByText('Thank you. Scholars will review your report.')).toBeVisible();
  expect(tinker(`echo App\\Models\\ContentReport::where('content_item_id',${id})->count();`).trim().split(/\s+/).pop()).toBe('1');
});
