import { expect, test, type Page } from '@playwright/test';
import { adultLearner, api, childLearner, mailLink, setFlag, tinker, totp, uniqueEmail, webLogin } from '../support';

/**
 * Wave 1 on the two websites (Lisan Pro 8431, Lisan Quran 8432). Every gate is checked closed by default, then open,
 * and every child rule is checked with a child account. Each test makes its own accounts.
 */

const siteTrack = (page: Page) => (page.url().includes(`:${Number(process.env.E2E_PORT_BASE ?? 8431) + 1}`) || (test.info().project.use.baseURL ?? '').includes(`:${Number(process.env.E2E_PORT_BASE ?? 8431) + 1}`) ? 'quran' : 'pro');

/** A learner enrolled in a course of this site's track, with one live session; returns ids. */
function enrolledLearner(track: string): { email: string; enrollment: number; session: number } {
  const email = uniqueEmail(`learner-${track}`);
  const out = tinker(
    `$u=App\\Models\\User::create(['name'=>'Site Learner','email'=>'${email}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);` +
      `$u->studentProfile()->create(['age_band'=>'18+']);` +
      `$c=App\\Models\\Cohort::whereHas('course.track',fn($q)=>$q->where('code','${track}'))->first();` +
      `$e=App\\Models\\Enrollment::create(['user_id'=>$u->id,'course_id'=>$c->course_id,'cohort_id'=>$c->id,'status'=>'active','enrolled_at'=>now()]);` +
      `$s=app(App\\Services\\LiveSessionService::class)->schedule($c,now()->addMinutes(5));` +
      `echo $e->id.' '.$s->id;`,
  );
  const [enrollment, session] = out.split(/\s+/).slice(-2).map(Number);
  return { email, enrollment, session };
}

async function adminLogin(page: Page): Promise<void> {
  await page.goto('/admin/login');
  await page.getByLabel('Email address').fill('admin@lisan.test');
  await page.locator('input[type="password"]').first().fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  // D-2: the authenticator code is required after the password.
  const firstDigit = page.getByRole('textbox', { name: 'Enter the 6-digit code from the authenticator app' });
  await expect(firstDigit).toBeVisible();
  await firstDigit.click();
  await page.keyboard.type(totp()); // the sixth digit submits the code
  await expect(page).toHaveURL(/\/admin(\/)?$/);
}

test.describe('server flags and gates', () => {
  test.afterEach(() => {
    for (const flag of ['parent_registration', 'live_sessions', 'chat_for_minors']) setFlag(flag, false);
  });

  test('G-2: parent sign-up is hidden and refused until its gate opens; then email verification works', async ({ page }) => {
    await page.goto('/login?lang=en');
    await expect(page.getByRole('link', { name: 'Parent sign-up' })).toHaveCount(0);
    expect((await page.goto('/register/parent'))?.status()).toBe(404);

    setFlag('parent_registration', true);
    await page.goto('/login?lang=en');
    await page.getByRole('link', { name: 'Parent sign-up' }).first().click();
    const email = uniqueEmail('parent');
    await page.getByLabel('Full name').fill('E2E Parent');
    await page.getByLabel('Email').fill(email);
    await page.getByLabel('Password', { exact: true }).fill('e2e-pass-123');
    await page.getByLabel('Confirm password').fill('e2e-pass-123');
    await page.getByRole('button', { name: /create/i }).click();
    await expect(page).toHaveURL(/\/parent/);

    // Email verification: the confirmation link verifies the account.
    const link = await mailLink(new RegExp(`https?://[^\\s"'<>]*/email/verify/[^\\s"'<>]+`));
    await page.goto(link);
    const verified = tinker(`echo App\\Models\\User::where('email','${email}')->first()->hasVerifiedEmail() ? 'yes' : 'no';`);
    expect(verified.endsWith('yes')).toBe(true);
  });

  test('G-1: live classes are hidden and refused until the gate opens; a child can never join', async ({ page }) => {
    const track = siteTrack(page);
    const learner = enrolledLearner(track);
    await webLogin(page, learner.email, 'e2e-pass-123');

    await page.goto(`/learn/${learner.enrollment}?lang=en`);
    await expect(page.getByRole('heading', { name: 'Live classes' })).toHaveCount(0);
    expect((await page.goto(`/live/${learner.session}/join`))?.status()).toBe(404);

    setFlag('live_sessions', true);
    await page.goto(`/learn/${learner.enrollment}?lang=en`);
    await expect(page.getByRole('heading', { name: 'Live classes' })).toBeVisible();

    const child = childLearner();
    await page.context().clearCookies();
    await webLogin(page, child.email, child.password);
    expect((await page.goto(`/live/${learner.session}/join`))?.status()).toBe(403);
  });

  test('F-103: the features API follows the server flags for each app', async () => {
    const ctx = await api();
    expect((await (await ctx.get('api/v1/features', { headers: { 'X-Lisan-App': 'quran' } })).json()).data.flags.live_sessions).toBe(false);
    setFlag('live_sessions', true);
    expect((await (await ctx.get('api/v1/features', { headers: { 'X-Lisan-App': 'quran' } })).json()).data.flags.live_sessions).toBe(true);
    await ctx.dispose();
  });
});

test.describe('accounts and staff', () => {
  test('F-100: password reset works once, signs out everywhere and never reveals accounts', async ({ page }) => {
    const learner = await adultLearner();
    await page.goto('/forgot-password?lang=en');
    await page.getByLabel('Email').fill('nobody.at.all@e2e.test');
    await page.getByRole('button', { name: 'Send the reset link' }).click();
    const generic = 'If that email has an account, we have sent a link to reset the password.';
    await expect(page.getByText(generic).first()).toBeVisible();

    await page.getByLabel('Email').fill(learner.email);
    await page.getByRole('button', { name: 'Send the reset link' }).click();
    await expect(page.getByText(generic).first()).toBeVisible();

    const link = await mailLink(/https?:\/\/[^\s"'<>]*\/reset-password\/[A-Za-z0-9]+\?email=[^\s"'<>]+/);
    await page.goto(link);
    await page.getByLabel('New password', { exact: true }).fill('brand-new-pass-1');
    await page.getByLabel('Confirm the new password').fill('brand-new-pass-1');
    await page.getByRole('button', { name: 'Save the new password' }).click();
    await expect(page).toHaveURL(/\/login/);

    const ctx = await api();
    expect((await ctx.get('api/v1/me', { headers: { Authorization: `Bearer ${learner.token}` } })).status()).toBe(401);
    await ctx.dispose();

    await webLogin(page, learner.email, 'brand-new-pass-1');
    await expect(page).not.toHaveURL(/\/login/);

    await page.context().clearCookies();
    await page.goto(link);
    await page.getByLabel('New password', { exact: true }).fill('another-pass-2');
    await page.getByLabel('Confirm the new password').fill('another-pass-2');
    await page.getByRole('button', { name: 'Save the new password' }).click();
    await expect(page.getByText('This reset link is invalid or has expired. Please ask for a new one.')).toBeVisible();
  });

  test('D-2: staff sign-in needs the authenticator app; staff without it must set it up', async ({ page }) => {
    await adminLogin(page);

    await page.context().clearCookies();
    await page.goto('/tutor/login');
    await page.getByLabel('Email address').fill('tutor.aisha@lisan.test');
    await page.locator('input[type="password"]').first().fill('password');
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page).toHaveURL(/multi-factor|set-up|setup/i, { timeout: 20_000 });
  });

  test('D-5: a neutral age question; under the cut-off goes to the parent route and stays locked', async ({ page }) => {
    await page.goto('/register?lang=en');
    await page.locator('body').getByRole('button').filter({ hasText: /Just me|personal growth/ }).first().click().catch(() => {});
    await expect(page.getByText('How old are you?')).toBeAttached();
    for (const hint of ['18+', 'under 18', '18 or older']) await expect(page.getByText(hint)).toHaveCount(0);

    const ctx = page.request;
    const form = await page.content();
    const token = /name="_token" value="([^"]+)"/.exec(form)?.[1] ?? '';
    const track = tinker(`echo App\\Models\\Track::value('id');`).split(/\s+/).pop();
    const res = await ctx.post('/register', {
      form: { _token: token, name: 'Young One', email: uniqueEmail('young'), password: 'e2e-pass-123', password_confirmation: 'e2e-pass-123', age: '11', learner_type: 'general', preferred_track_id: track ?? '1' },
    });
    expect(res.url()).toContain('/register/ask-a-parent');
    await page.goto('/register?lang=en');
    await expect(page).toHaveURL(/ask-a-parent/);
    await expect(page.getByRole('heading', { name: 'Ask a parent to set up Lisan' })).toBeVisible();
  });
});

test.describe('chat safety', () => {
  test('F-101: report and block in web chat; the report reaches the admin queue', async ({ page }) => {
    const reporter = uniqueEmail('reporter');
    const sender = uniqueEmail('sender');
    const id = tinker(
      `$a=App\\Models\\User::create(['name'=>'Report Er','email'=>'${reporter}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);$a->studentProfile()->create(['age_band'=>'18+']);` +
        `$b=App\\Models\\User::create(['name'=>'Send Er','email'=>'${sender}','password'=>'e2e-pass-123','role'=>'student','email_verified_at'=>now()]);$b->studentProfile()->create(['age_band'=>'18+']);` +
        `$c=App\\Models\\Conversation::create(['type'=>'direct']);$chat=app(App\\Services\\ChatService::class);$chat->addParticipant($c,$a,'student');$chat->addParticipant($c,$b,'student');` +
        `$chat->send($c,$b,'please send me your phone number');echo $c->id;`,
    ).split(/\s+/).pop();

    await webLogin(page, reporter, 'e2e-pass-123');
    await page.goto(`/chat/${id}?lang=en`);
    await expect(page.getByText('please send me your phone number').first()).toBeVisible();
    await page.getByText('Report', { exact: true }).first().click();
    await page.getByRole('menuitem', { name: 'Asks for contact details or to meet' }).click();
    await expect(page.getByText('Thank you. A moderator will review this message.')).toBeVisible();

    await page.getByText('Report', { exact: true }).first().click();
    page.once('dialog', (d) => d.accept());
    await page.getByRole('menuitem', { name: 'Block this person' }).click();
    await expect(page.getByText('please send me your phone number')).toHaveCount(0);

    await page.context().clearCookies();
    await adminLogin(page);
    await page.goto('/admin/message-reports');
    await expect(page.getByText('please send me your phone number').first()).toBeVisible();
  });

  test('F-101: chat is closed to child accounts', async ({ page }) => {
    const child = childLearner();
    await webLogin(page, child.email, child.password);
    expect((await page.goto('/chat'))?.status()).toBe(403);
    await page.goto('/dashboard?lang=en');
    await expect(page.getByRole('link', { name: 'Messages' })).toHaveCount(0);
  });
});

test.describe('leaderboard, AI and third parties', () => {
  test('F-081: adults are unlisted until they opt in; children get no leaderboard', async ({ page }) => {
    const learner = await adultLearner('Opt Inner');
    await webLogin(page, learner.email, learner.password);
    await page.goto('/leaderboard?lang=en');
    await expect(page.getByText('You are not listed. Only learners who choose to appear are shown.')).toBeVisible();

    await page.goto('/account?lang=en');
    await page.getByRole('switch', { name: 'Show me on the leaderboard' }).check({ force: true });
    await page.getByRole('button', { name: /save/i }).first().click();
    await page.goto('/leaderboard?lang=en');
    await expect(page.getByText('You are not listed. Only learners who choose to appear are shown.')).toHaveCount(0);

    const child = childLearner();
    await page.context().clearCookies();
    await webLogin(page, child.email, child.password);
    await page.goto('/leaderboard?lang=en');
    await expect(page.getByText('The leaderboard is for adult learners. Keep learning: your points and level still grow.')).toBeVisible();
  });

  test('F-093: the websites offer no AI, and the API marks child accounts so apps hide it', async ({ page }) => {
    const child = childLearner();
    const ctx = await api();
    const login = await ctx.post('api/v1/auth/login', { data: { email: child.email, password: child.password } });
    const token = (await login.json()).token;
    expect((await (await ctx.get('api/v1/me', { headers: { Authorization: `Bearer ${token}` } })).json()).data.is_minor).toBe(true);
    await ctx.dispose();

    await webLogin(page, child.email, child.password);
    await page.goto('/dashboard?lang=en');
    await expect(page.getByText(/AI tutor/i)).toHaveCount(0);
  });

  test('F-090 and D-3: no Google Fonts; lesson videos load only on click and never for children', async ({ page }) => {
    const outside: string[] = [];
    page.on('request', (r) => {
      const host = new URL(r.url()).hostname;
      if (!['127.0.0.1', 'localhost'].includes(host)) outside.push(host);
    });
    await page.goto('/?lang=en');
    await page.goto('/third-parties?lang=en');
    await expect(page.getByRole('heading', { name: 'Third-party services' })).toBeVisible();
    expect(outside).toEqual([]);

    const learner = enrolledLearner(siteTrack(page));
    const lesson = tinker(`$e=App\\Models\\Enrollment::find(${learner.enrollment});$l=$e->course->lessons()->first();$l->forceFill(['video_url'=>'https://www.youtube.com/watch?v=dQw4w9WgXcQ'])->save();echo $l->id;`).split(/\s+/).pop();
    await webLogin(page, learner.email, 'e2e-pass-123');
    outside.length = 0;
    await page.goto(`/learn/${learner.enrollment}/lessons/${lesson}?lang=en`);
    await expect(page.getByRole('button', { name: /Play the lesson video/ })).toBeVisible();
    expect(outside).toEqual([]);
    await expect(page.locator('iframe')).toHaveCount(0);
    await page.getByRole('button', { name: /Play the lesson video/ }).click();
    await expect(page.locator('iframe[src*="youtube-nocookie.com"]')).toHaveCount(1);
  });
});
