import { expect, test, type Page } from '@playwright/test';
import { adultLearner, childLearner, mailLink, setFlag, tinker, uniqueEmail } from '../support';

/**
 * Wave 1 in the two apps (Lisan Pro app 8441, Lisan Quran app 8442), on their web builds. Native Android runs the
 * same journeys with Maestro (../e2e-native). Each test makes its own accounts.
 */

const appTrack = () => ((test.info().project.use.baseURL ?? '').includes(`:${Number(process.env.E2E_PORT_BASE ?? 8431) + 11}`) ? 'quran' : 'pro');

async function appLogin(page: Page, email: string, password: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill(password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

/** Opens an app route by address and waits for the session to be restored. */
async function open(page: Page, route: string): Promise<void> {
  await page.goto(route);
  await page.waitForLoadState('networkidle');
}

function enrolledLearner(track: string): string {
  const email = uniqueEmail(`app-learner-${track}`);
  tinker(
    `$u=App\\Models\\User::create(['name'=>'App Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->first();` +
      `App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `app(App\\Services\\LiveSessionService::class)->schedule($c,now()->addDay());`,
  );
  return email;
}

test.afterEach(() => {
  for (const flag of ['live_sessions', 'parent_registration', 'quran_reader', 'ai_tutor', 'chat_for_minors']) setFlag(flag, false);
});

test('G-1: the Live tab exists only while live classes are switched on', async ({ page }) => {
  await appLogin(page, enrolledLearner(appTrack()), 'e2e-pass-123');
  await expect(page.getByRole('tab', { name: 'Home' })).toBeVisible();
  await expect(page.getByRole('tab', { name: 'Live' })).toHaveCount(0);

  setFlag('live_sessions', true);
  await open(page, '/');
  await expect(page.getByRole('tab', { name: 'Live' })).toBeVisible();
});

test('G-2: parent sign-up is hidden in the app until its gate opens', async ({ page }) => {
  await open(page, '/login');
  await expect(page.getByRole('button', { name: 'Sign in' })).toBeVisible();
  await expect(page.getByText('Parent? Create a parent account')).toHaveCount(0);
  await open(page, '/register-parent');
  await expect(page).toHaveURL(/\/login/);

  setFlag('parent_registration', true);
  await open(page, '/login');
  await expect(page.getByText('Parent? Create a parent account').first()).toBeVisible();
});

test('G-3: the reader screen follows the server reader flag', async ({ page }) => {
  const email = uniqueEmail('app-parent');
  const child = tinker(
    `$p=App\\Models\\User::create(['name'=>'App Parent','email'=>'${email}','password'=>'e2e-pass-123','role'=>'parent','email_verified_at'=>now()]);` +
      `$c=$p->children()->create(['nickname'=>'Kid','age_band'=>'6-8']);App\\Models\\GuardianConsent::factory()->create(['child_profile_id'=>$c->id]);echo $c->id;`,
  ).split(/\s+/).pop();
  await appLogin(page, email, 'e2e-pass-123');

  await open(page, `/parent/reader/${child}`);
  await expect(page).toHaveURL(/\/parent$/);

  setFlag('quran_reader', true);
  await open(page, `/parent/reader/${child}`);
  await expect(page).toHaveURL(new RegExp(`/parent/reader/${child}`));
});

test('F-100: forgot password sends a single reset link and never reveals accounts', async ({ page }) => {
  const learner = await adultLearner();
  await open(page, '/login');
  await page.getByRole('link', { name: 'Forgot your password?' }).click();
  await expect(page.getByRole('heading', { name: 'Forgot your password?' })).toBeVisible();
  await page.getByLabel('Email').last().fill(learner.email);
  await page.getByRole('button', { name: 'Send the reset link' }).click();
  await expect(page.getByText(/If that email has an account, we have sent a link/)).toBeVisible();
  const link = await mailLink(new RegExp(`https?://[^\\s"'<>]*/reset-password/[A-Za-z0-9]+\\?email=${encodeURIComponent(learner.email).replace(/[.]/g, '\\.')}`));
  expect(link).toContain('/reset-password/');
});

test('F-100: email verification for a parent who signs up in the app', async ({ page }) => {
  setFlag('parent_registration', true);
  const email = uniqueEmail('app-new-parent');
  await open(page, '/register-parent');
  await page.getByLabel(/name/i).first().fill('App New Parent');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password', { exact: true }).fill('e2e-pass-123');
  await page.getByLabel(/confirm/i).fill('e2e-pass-123');
  await page.getByRole('button', { name: /create/i }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/register-parent'), { timeout: 20_000 });

  const link = await mailLink(new RegExp(`https?://[^\\s"'<>]*/email/verify/[^\\s"'<>]+`));
  await page.goto(link);
  expect(tinker(`echo App\\Models\\User::where('email','${email}')->first()->hasVerifiedEmail() ? 'yes' : 'no';`).endsWith('yes')).toBe(true);
});

test('F-081: adults are unlisted until they opt in; children get no leaderboard', async ({ page }) => {
  const learner = await adultLearner('App Opt Inner');
  await appLogin(page, learner.email, learner.password);
  await page.getByRole('tab', { name: 'Ranks', exact: true }).click();
  // The test server answers one request at a time, so the screen's requests queue up on a busy machine.
  await expect(page.getByText('You are not listed. Only learners who choose to appear are shown.')).toBeVisible({ timeout: 20_000 });

  await page.getByRole('tab', { name: 'Me', exact: true }).click();
  await page.getByRole('switch', { name: 'Show me on the leaderboard' }).click();
  await expect(page.getByRole('switch', { name: 'Show me on the leaderboard' })).toHaveAttribute('aria-checked', 'true', { timeout: 20_000 });
  await open(page, '/ranks');
  await expect(page.getByText('You are not listed. Only learners who choose to appear are shown.')).toHaveCount(0);

  const child = childLearner();
  await page.evaluate(() => localStorage.clear());
  await appLogin(page, child.email, child.password);
  await open(page, '/ranks');
  await expect(page.getByText('For adult learners', { exact: true })).toBeVisible({ timeout: 20_000 });
});

test('F-101: report and block a message in the app; chat is closed to children', async ({ page }) => {
  test.setTimeout(120_000); // several people sign in one after another on a one-request-at-a-time test server
  const reporter = uniqueEmail('app-reporter');
  const id = tinker(
    `$a=App\\Models\\User::create(['name'=>'App Reporter','email'=>'${reporter}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);$a->studentProfile()->create(['age_band'=>'18+']);` +
      `$b=App\\Models\\User::create(['name'=>'App Sender','email'=>'${uniqueEmail('app-sender')}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);$b->studentProfile()->create(['age_band'=>'18+']);` +
      `$c=App\\Models\\Conversation::create(['type'=>'direct']);$chat=app(App\\Services\\ChatService::class);$chat->addParticipant($c,$a,'student');$chat->addParticipant($c,$b,'student');` +
      `$chat->send($c,$b,'meet me after class at the park');echo $c->id;`,
  ).split(/\s+/).pop();

  await appLogin(page, reporter, 'e2e-pass-123');
  await open(page, `/conversation/${id}`);
  const message = page.getByText('meet me after class at the park');
  await expect(message).toBeVisible();
  await message.click({ delay: 900 }); // long-press
  await expect(page.getByText('Report this message')).toBeVisible();
  await page.getByRole('button', { name: 'Asks for contact details or to meet' }).click();
  await expect(page.getByText('Thank you. A moderator will review this message.')).toBeVisible();
  await page.getByRole('button', { name: 'Close' }).last().click();
  await expect(page.getByText('Thank you. A moderator will review this message.')).toHaveCount(0);
  await page.waitForTimeout(800); // the sheet's fade-out

  await message.click({ delay: 900 });
  await expect(page.getByText('Report this message')).toBeVisible();
  await page.getByRole('button', { name: /^Block / }).click();
  await expect(page.getByText(/Blocked\./)).toBeVisible();
  await page.getByRole('button', { name: 'Close' }).last().click();
  await expect(page.getByText('meet me after class at the park')).toHaveCount(0);
  expect(tinker(`echo App\\Models\\MessageReport::whereHas('reporter',fn($q)=>$q->where('email','${reporter}'))->count();`).endsWith('1')).toBe(true);

  const child = childLearner();
  await page.evaluate(() => localStorage.clear());
  await appLogin(page, child.email, child.password);
  const conversations = page.waitForResponse((r) => r.url().includes('/api/v1/conversations'));
  await open(page, '/chat');
  expect((await conversations).status()).toBe(403);
});

test('F-093: the AI tutor screen follows its flag and is never shown to a child', async ({ page }) => {
  test.setTimeout(120_000); // several people sign in one after another on a one-request-at-a-time test server
  const learner = await adultLearner();
  await appLogin(page, learner.email, learner.password);
  await open(page, '/ai-tutor');
  await expect(page).not.toHaveURL(/ai-tutor/);

  setFlag('ai_tutor', true);
  await open(page, '/ai-tutor');
  await expect(page).toHaveURL(/ai-tutor/);

  const child = childLearner();
  await page.evaluate(() => localStorage.clear());
  await appLogin(page, child.email, child.password);
  await open(page, '/ai-tutor');
  await expect(page).not.toHaveURL(/ai-tutor/);
});

test('D-5: a neutral age question in the app; under the cut-off goes to the parent route and stays locked', async ({ page }) => {
  await open(page, '/register');
  await page.getByLabel(/full name/i).fill('Young App User');
  await page.getByLabel('Email').fill(uniqueEmail('young-app'));
  await page.getByLabel('How old are you?').fill('12');
  await page.getByLabel('Password', { exact: true }).fill('e2e-pass-123');
  await page.getByLabel(/confirm/i).fill('e2e-pass-123');
  await page.getByRole('button', { name: /create/i }).click();
  await expect(page.getByRole('heading', { name: 'Ask a parent to set up Lisan' })).toBeVisible();

  await open(page, '/register');
  await expect(page).toHaveURL(/ask-a-parent/);
});
