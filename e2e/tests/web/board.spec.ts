import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { ADMIN_MFA_SECRET, adultLearner, childLearner, setFlag, tinker, totp, uniqueEmail, webLogin } from '../support';

/**
 * Board tooling on both websites (F-094, F-063, F-039, F-066, F-061, F-109). All content is clearly fake TEST text:
 * the software and its tests never write religious text (ground rule 3).
 */

/** A scholar account with an authenticator secret; verified unless asked otherwise. Returns its email. */
function scholar(verified = true, madhhab = 'hanafi'): string {
  const email = uniqueEmail('scholar');
  tinker(
    `$admin=App\\Models\\User::where('email','admin@lisan.test')->first();` +
      `$u=App\\Models\\User::create(['name'=>'E2E Scholar','email'=>'${email}','password'=>'e2e-pass-123','email_verified_at'=>now()]);` +
      `$u->saveAppAuthenticationSecret('${ADMIN_MFA_SECRET}');` +
      `$p=app(App\\Services\\ScholarService::class)->register($u,['display_name'=>'E2E Scholar ${email.split('.')[1]}','madhhab'=>'${madhhab}','specialisations'=>['aqidah','fiqh'],'qualifications'=>'TEST','board_role'=>'member'],$admin);` +
      (verified ? `app(App\\Services\\ScholarService::class)->verify($p,$admin,'TEST evidence');` : '') +
      `echo $p->id;`,
  );
  return email;
}

/** A TEST item already in review. Returns its id. */
function itemInReview(title: string): string {
  return tinker(
    `$admin=App\\Models\\User::where('email','admin@lisan.test')->first();$s=app(App\\Services\\ContentReviewService::class);` +
      `$i=$s->create(['area'=>'akhlaq','title_en'=>'${title}','body'=>['en'=>'TEST BODY, not religious text'],'is_demo'=>true],$admin);$s->submit($i,$admin);echo $i->id;`,
  ).split(/\s+/).pop()!;
}

async function panelLogin(page: Page, panel: 'admin' | 'scholar', email: string): Promise<void> {
  await page.goto(`/${panel}/login`);
  await page.locator('input[type="email"]').fill(email);
  await page.locator('input[type="password"]').first().fill(email === 'admin@lisan.test' ? 'password' : 'e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  const firstDigit = page.getByRole('textbox', { name: 'Enter the 6-digit code from the authenticator app' });
  await firstDigit.click();
  await page.keyboard.type(totp());
  await expect(page).toHaveURL(new RegExp(`/${panel}/?$`));
}

test.afterEach(() => {
  setFlag('religious_content', false);
  setFlag('scholar_questions', false);
});

test('F-094: an admin verifies a scholar; only then can the scholar enter the portal', async ({ page }) => {
  const email = scholar(false);
  await panelLogin(page, 'admin', 'admin@lisan.test');
  await page.goto('/admin/scholar-profiles?lang=en');
  const row = page.getByRole('row').filter({ hasText: email });
  await row.getByRole('button', { name: 'Verify' }).click();
  await page.getByLabel('Where the checked identity and qualification documents are kept').fill('E2E: identity and ijazah checked, HR file 12');
  await page.getByRole('button', { name: 'Submit' }).click();
  await expect(row.getByText('verified')).toBeVisible();

  await page.context().clearCookies();
  await panelLogin(page, 'scholar', email);
  await expect(page.getByRole('link', { name: 'Review queue' }).first()).toBeVisible();
});

test('F-063 and F-039: scholars approve in the portal, the admin publishes, learners see who reviewed it', async ({ page }) => {
  test.setTimeout(120_000); // several people sign in one after another on a one-request-at-a-time test server
  const title = `TEST ITEM ${Date.now()}`;
  const id = itemInReview(title);
  const first = scholar();
  const second = scholar();

  for (const email of [first, second]) {
    await page.context().clearCookies();
    await panelLogin(page, 'scholar', email);
    await page.goto('/scholar/review-queue?lang=en');
    const row = page.getByRole('row').filter({ hasText: title });
    await row.getByRole('button', { name: 'Approve' }).click(); // no dialog outside fiqh and worship
    await expect.poll(() => tinker(`echo App\\Models\\ContentApproval::where('content_item_id',${id})->whereHas('scholar.user',fn($q)=>$q->where('email','${email}'))->count();`).trim().split(/\s+/).pop()).toBe('1');
  }

  await page.context().clearCookies();
  await panelLogin(page, 'admin', 'admin@lisan.test');
  await page.goto('/admin/content-items?lang=en');
  const row = page.getByRole('row').filter({ hasText: title });
  await row.getByRole('button', { name: 'Publish' }).click();
  await page.getByRole('button', { name: 'Confirm' }).click();
  await expect(row.getByText('Published')).toBeVisible();

  const learner = await adultLearner();
  await page.context().clearCookies();
  await webLogin(page, learner.email, learner.password);
  expect((await page.goto(`/content/${id}`))?.status()).toBe(404);

  setFlag('religious_content', true);
  await page.goto(`/content/${id}?lang=en`);
  await expect(page.getByRole('heading', { name: title })).toBeVisible();
  await expect(page.getByText('DEMO content for testing, not for learning')).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Reviewed by' })).toBeVisible();
  await expect(page.getByText(/E2E Scholar/).first()).toBeVisible();
});

test('F-066: a learner reports an error; a scholar accepts it and the item is withdrawn', async ({ page }) => {
  test.setTimeout(120_000); // several people sign in one after another on a one-request-at-a-time test server
  const title = `TEST REPORTED ${Date.now()}`;
  const id = itemInReview(title);
  const a = scholar();
  const b = scholar();
  tinker(
    `$s=app(App\\Services\\ContentReviewService::class);$i=App\\Models\\ContentItem::find(${id});` +
      `$s->review($i,App\\Models\\User::where('email','${a}')->first(),'approve');$s->review($i->fresh(),App\\Models\\User::where('email','${b}')->first(),'approve');` +
      `$s->publish($i->fresh(),App\\Models\\User::where('email','admin@lisan.test')->first());echo 1;`,
  );
  setFlag('religious_content', true);

  const learner = await adultLearner();
  await webLogin(page, learner.email, learner.password);
  await page.goto(`/content/${id}?lang=en`);
  await page.getByLabel('What kind of error?').selectOption('wording');
  const note = `E2E: a word looks wrong ${Date.now()}`;
  await page.getByLabel('What is wrong?').fill(note);
  await page.getByRole('button', { name: 'Send the report' }).click();
  await expect(page.getByText('Thank you. Scholars will review your report.').first()).toBeVisible();

  await page.context().clearCookies();
  await panelLogin(page, 'scholar', a);
  await page.goto('/scholar/content-reports?lang=en');
  const row = page.getByRole('row').filter({ hasText: note });
  await row.getByRole('button', { name: 'Accept and withdraw' }).click();
  await page.getByLabel('What is wrong').fill('E2E: confirmed');
  await page.getByRole('button', { name: 'Submit' }).click();
  await expect(page.getByRole('row').filter({ hasText: note })).toHaveCount(0); // leaves the open list

  await page.context().clearCookies();
  await webLogin(page, learner.email, learner.password);
  expect((await page.goto(`/content/${id}`))?.status()).toBe(404);
});

test('F-061: an adult asks a scholar, a scholar answers in the portal; children cannot ask', async ({ page }) => {
  setFlag('scholar_questions', true);
  const learner = await adultLearner();
  await webLogin(page, learner.email, learner.password);
  await page.goto('/ask-a-scholar?lang=en');
  const question = `E2E TEST question ${Date.now()}`;
  await page.getByLabel('Your question').fill(question);
  await page.getByRole('button', { name: 'Send the question' }).click();
  await expect(page.getByText('Your question was sent.', { exact: false }).first()).toBeVisible();
  await expect(page.getByText('Waiting for a scholar')).toBeVisible();

  await page.context().clearCookies();
  await panelLogin(page, 'scholar', scholar());
  await page.goto('/scholar/questions?lang=en');
  const row = page.getByRole('row').filter({ hasText: question });
  await row.getByRole('button', { name: 'Answer' }).click();
  await page.getByLabel('Your answer').fill('E2E TEST answer from a scholar');
  await page.getByRole('button', { name: 'Submit' }).click();
  await expect(page.getByRole('row').filter({ hasText: question })).toHaveCount(0); // leaves the open list

  await page.context().clearCookies();
  await webLogin(page, learner.email, learner.password);
  await page.goto('/ask-a-scholar?lang=en');
  await expect(page.getByText('E2E TEST answer from a scholar')).toBeVisible();

  const child = childLearner();
  await page.context().clearCookies();
  await webLogin(page, child.email, child.password);
  expect((await page.goto('/ask-a-scholar'))?.status()).toBe(403);
});

test('board pages are accessible in Arabic and English', async ({ page }) => {
  setFlag('scholar_questions', true);
  const learner = await adultLearner();
  await webLogin(page, learner.email, learner.password);
  for (const lang of ['en', 'ar']) {
    await page.goto(`/ask-a-scholar?lang=${lang}`);
    await expect(page.locator('html')).toHaveAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
    await expect(page.getByRole('heading', { name: lang === 'ar' ? 'اسأل عالِمًا' : 'Ask a scholar' })).toBeVisible();
    const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
    expect(r.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical').map((v) => v.id)).toEqual([]);
  }
});
